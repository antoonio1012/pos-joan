<?php

namespace App\Http\Controllers;

use App\Contracts\TransactionServiceInterface;
use App\Models\Category;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\Unit;
use App\Support\ReceiptPdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;

class TransactionController extends Controller
{
    protected TransactionServiceInterface $transactionService;

    public function __construct(TransactionServiceInterface $transactionService)
    {
        $this->transactionService = $transactionService;
    }

    protected function getService()
    {
        return $this->transactionService;
    }

    public function index(Request $request)
    {
        $units = Unit::all();
        $categories = Category::all();

        $query = Product::with(['unit', 'category'])->orderBy('id');
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->get('category_id'));
        }

        if ($request->ajax() || $request->has('all')) {
            $products = $query->paginate(5);

            return view('kasir.create', compact('products', 'units', 'categories'))->render();
        }

        $products = $query->paginate(5);

        return view('kasir.create', compact('products', 'units', 'categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'paid_amount' => 'nullable|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'payment_method' => 'required|in:tunai,qris',
        ], [
            'items.required' => 'Minimal harus ada satu produk dalam transaksi',
            'items.*.product_id.required' => 'Produk harus dipilih',
            'items.*.product_id.exists' => 'Produk yang dipilih tidak valid',
            'items.*.quantity.required' => 'Jumlah produk harus diisi',
            'items.*.quantity.min' => 'Jumlah produk minimal 1',
            'paid_amount.required' => 'Jumlah bayar harus diisi',
            'payment_method.required' => 'Pilih metode pembayaran',
        ]);

        try {
            $transaction = $this->transactionService->createFromRequest(
                $validated['items'],
                $validated['paid_amount'] ?? null,
                $validated['payment_method'],
                (float) ($validated['discount'] ?? 0),
            );

            $transactionData = [
                'id' => $transaction->id,
                'total_price' => $transaction->total_price,
                'discount' => $transaction->discount,
                'paid_amount' => $transaction->paid_amount,
                'change_amount' => $transaction->change_amount,
                'payment_method' => $transaction->payment_method,
                'created_at' => $transaction->created_at,
                'details' => $transaction->details->map(fn ($detail) => [
                    'product_name' => $detail->product->name,
                    'quantity' => $detail->quantity,
                    'price' => $detail->product->price,
                    'subtotal' => $detail->subtotal,
                ]),
            ];

            $updatedProducts = collect($validated['items'])->map(function ($item) {
                $product = Product::find($item['product_id']);

                return [
                    'id' => $product->id,
                    'stock' => $product->stock,
                ];
            });

            return response()->json([
                'success' => true,
                'html' => view('kasir.modal.modalDetail', ['transaction' => (object) $transactionData])->render(),
                'updated_products' => $updatedProducts,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function searchProducts(Request $request)
    {
        $query = trim($request->get('q', ''));

        if (strlen($query) < 2) {
            return response()->json(['html' => '']);
        }

        $products = $this->transactionService->searchProducts($query, 100, $request->get('category_id'));
        $html = view('partials.table-produk', compact('products'))->render();

        return response()->json(['html' => $html]);
    }

    public function show(Transaction $transaction)
    {
        $transaction->load('details.product');

        return view('kasir.detail', compact('transaction'));
    }

    public function list(Request $request)
    {
        $filters = $request->query();
        $transactions = $this->transactionService->getAll($filters);

        return view('transaction.transaction', compact('transactions'));
    }

    public function download(Request $request)
    {
        $filters = $request->validate([
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date' => 'nullable|date_format:Y-m-d|after_or_equal:start_date',
        ]);

        $transactions = Transaction::with('user')->orderBy('created_at')->orderBy('id');
        if (! empty($filters['start_date'])) {
            $transactions->where('created_at', '>=', $filters['start_date'].' 00:00:00');
        }
        if (! empty($filters['end_date'])) {
            $transactions->where('created_at', '<=', $filters['end_date'].' 23:59:59');
        }

        return response()->streamDownload(function () use ($transactions) {
            $output = fopen('php://output', 'w');
            fwrite($output, "sep=;\n");
            fputcsv($output, ['ID', 'Tanggal', 'Kasir', 'Metode Pembayaran', 'Subtotal', 'Diskon', 'Total Bayar', 'Dibayar', 'Kembalian'], ';');
            foreach ($transactions->lazy(200) as $transaction) {
                $subtotal = (float) $transaction->total_price;
                $discount = (float) $transaction->discount;
                fputcsv($output, [
                    $transaction->id,
                    $transaction->created_at->format('Y-m-d H:i:s'),
                    $this->safeCsvText($transaction->user?->name ?? '-'),
                    $this->safeCsvText($transaction->payment_method ?? '-'),
                    $subtotal,
                    $discount,
                    max(0, $subtotal - $discount),
                    (float) $transaction->paid_amount,
                    (float) $transaction->change_amount,
                ], ';');
            }
            fclose($output);
        }, 'penjualan-'.Carbon::now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function safeCsvText(string $value): string
    {
        if ($value === '-') return $value;   // ← TAMBAHKAN BARIS INI
        return preg_match('/^\s*[=+@\-\t\r]/u', $value) ? "'".$value : $value;
    }

    public function destroy(Transaction $transaction)
    {
        try {
            $this->transactionService->delete($transaction->id);

            return Redirect::back()->with('success', 'Transaksi berhasil dihapus.');
        } catch (\Exception $e) {
            return Redirect::back()->with('error', $e->getMessage());
        }
    }

    public function receipt(Transaction $transaction)
    {
        $transaction->load('details.product');

        return view('transaction.receipt', compact('transaction'));
    }

    public function downloadReceipt(Transaction $transaction, ReceiptPdf $receiptPdf)
    {
        $transaction->load('details.product', 'user');

        return response($receiptPdf->render($transaction))
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="struk-'.$transaction->id.'.pdf"');
    }
}
