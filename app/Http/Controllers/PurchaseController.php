<?php

namespace App\Http\Controllers;

use App\Contracts\PurchaseServiceInterface;
use App\Models\Category;
use App\Models\Supplier;
use App\Models\SupplierItem;
use App\Models\Unit;
use App\Models\Purchase;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PurchaseController extends Controller
{
    protected PurchaseServiceInterface $purchaseService;

    public function __construct(PurchaseServiceInterface $purchaseService)
    {
        $this->purchaseService = $purchaseService;
    }

    protected function getService()
    {
        return $this->purchaseService;
    }

    public function index(Request $request)
    {
        $filters = $request->query();
        $purchases = $this->purchaseService->getAll($filters);

        return view('purchase.purchase', compact('purchases'));
    }

    public function download(Request $request)
    {
        $filters = $request->validate([
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date' => 'nullable|date_format:Y-m-d|after_or_equal:start_date',
        ]);

        $purchases = Purchase::with('supplier')->orderBy('purchase_date')->orderBy('id');
        if (! empty($filters['start_date'])) {
            $purchases->whereDate('purchase_date', '>=', $filters['start_date']);
        }
        if (! empty($filters['end_date'])) {
            $purchases->whereDate('purchase_date', '<=', $filters['end_date']);
        }

        return response()->streamDownload(function () use ($purchases) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['ID', 'Supplier', 'Tanggal Pembelian', 'Total Pembelian'], ';');
            foreach ($purchases->lazy(200) as $purchase) {
                $supplier = $purchase->supplier?->name ?? '-';
                fputcsv($output, [
                    $purchase->id,
                    preg_match('/^\s*[=+@\-\t\r]/u', $supplier) ? "'".$supplier : $supplier,
                    $purchase->purchase_date,
                    $purchase->total_amount,
                ], ';');
            }
            fclose($output);
        }, 'pembelian-'.Carbon::now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function create()
    {
        $allSuppliers = $this->purchaseService->getSuppliers();
        $units = Unit::all();
        $categories = Category::all();

        return view('purchase.create', compact('allSuppliers', 'units', 'categories'));
    }

    public function getSupplierItems(Supplier $supplier)
    {
        $supplierItems = $supplier->supplierItems()->with(['unit', 'category'])->get();
        $units = Unit::all();
        $categories = Category::all();

        $html = view('purchase.partials.supplier-items', compact('supplierItems', 'units', 'categories', 'supplier'))->render();

        return response()->json(['html' => $html]);
    }

    public function destroySupplierItem(SupplierItem $supplierItem)
    {
        try {
            $supplierItem->delete();
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'supplier_id' => 'required|exists:suppliers,id',
                'purchase_date' => 'required|date',
            ]);

            $this->purchaseService->create($validated + [
                'items' => $request->items ?? [],
                'new_items' => $request->new_items ?? [],
            ]);

            return redirect()->route('purchase.purchase')->with('success', 'Pembelian berhasil disimpan!');
        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    public function destroy($id)
    {
        try {
            $this->purchaseService->delete($id);

            return redirect()->route('purchase.purchase')->with('success', 'Pembelian berhasil dihapus.');
        } catch (\Exception $e) {
            return redirect()->route('purchase.purchase')->with('error', $e->getMessage());
        }
    }
}
