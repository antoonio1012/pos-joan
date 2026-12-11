<?php

namespace App\Http\Controllers;

use App\Contracts\ProductServiceInterface;
use App\Models\Category;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ProductController extends Controller
{
    protected ProductServiceInterface $productService;

    public function __construct(ProductServiceInterface $productService)
    {
        $this->productService = $productService;
    }

    protected function getService()
    {
        return $this->productService;
    }

    public function index(Request $request)
    {
        $filters = $request->query();
        $products = $this->productService->getAll($filters);
        $suppliers = Supplier::all();
        $categories = Category::all();

        return view('product.product', compact('products', 'suppliers', 'categories'));
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'supplier_id' => 'required|exists:suppliers,id',
                'item_name' => 'required|string',
                'margin' => 'nullable|numeric|min:0',
                'stock' => 'required|integer|min:1',
                'category_id' => 'nullable|exists:categories,id',
                'detail' => 'nullable|string',
            ]);

            $this->productService->create($validated);

            return back()->with('success', 'Produk berhasil ditambahkan.');
        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    public function update(Request $request, int $id)
    {
        Log::info("Received update request for product ID {$id} with data: ".json_encode($request->all()));
        try {
            $validated = $request->validate([
                'margin' => 'nullable|numeric|min:0',
                'stock' => 'required|integer|min:0',
                'category_id' => 'nullable|exists:categories,id',
                'detail' => 'nullable|string',
            ]);

            $this->productService->update($id, $validated);

            return back()->with('success', 'Produk berhasil diperbarui.');
        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    public function destroy(int $id)
    {
        try {
            $this->productService->delete($id);

            return back()->with('success', 'Produk dihapus dan stok dikembalikan ke supplier.');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function getSupplierItems(int $supplierId)
    {
        $items = $this->productService->getSupplierItems($supplierId);

        return response()->json($items);
    }

    public function checkExistence(Request $request)
    {
        $exists = $this->productService->checkExistence(
            $request->supplier_id,
            $request->item_name
        );

        return response()->json(['exists' => $exists]);
    }

    public function getAvailableSupplierItems(int $supplierId)
    {
        $items = $this->productService->getAvailableSupplierItems($supplierId);

        return response()->json($items);
    }
}
