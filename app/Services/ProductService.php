<?php

namespace App\Services;

use App\Contracts\ProductServiceInterface;
use App\Models\Product;
use App\Models\SupplierItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProductService implements ProductServiceInterface
{
    public function getAll(array $filters)
    {
        $query = Product::with(['supplier', 'unit', 'category']);

        if (! empty($filters['search'])) {
            $query->whereLike('name', "%{$filters['search']}%");
        }

        if (! empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        return $query->orderBy('id')->paginate(10);
    }

    public function create(array $data): Product
    {
        DB::beginTransaction();

        try {
            $supplierItem = SupplierItem::where('supplier_id', $data['supplier_id'])
                ->where('name', $data['item_name'])
                ->firstOrFail();

            $stock = (int) ($data['stock'] ?? 1);
            $margin = (float) ($data['margin'] ?? 0);

            if ($supplierItem->stok < $stock) {
                throw new \Exception("Stok tidak mencukupi. Tersedia: {$supplierItem->stok}");
            }

            $supplierItem->decrement('stok', $stock);

            $sellPrice = $supplierItem->price + $margin;

            $product = Product::where('supplier_id', $data['supplier_id'])
                ->where('name', $supplierItem->name)
                ->first();

            if ($product) {
                $product->increment('stock', $stock);
                if (! empty($margin)) {
                    $product->update([
                        'price' => $sellPrice,
                        'category_id' => $data['category_id'] ?? $product->category_id,
                        'detail' => $data['detail'] ?? $product->detail,
                    ]);
                }
            } else {
                Product::create([
                    'name' => $supplierItem->name,
                    'price' => $sellPrice,
                    'stock' => $stock,
                    'supplier_id' => $supplierItem->supplier_id,
                    'unit_id' => $supplierItem->unit_id,
                    'category_id' => $data['category_id'] ?? $supplierItem->category_id ?? null,
                    'detail' => $data['detail'] ?? '',
                ]);
            }

            DB::commit();

            return $product ?? Product::where('supplier_id', $data['supplier_id'])
                ->where('name', $supplierItem->name)->first();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Product creation failed: '.$e->getMessage());
            throw $e;
        }
    }

    public function update(int $id, array $data): Product
    {
        Log::info("Updating product ID {$id} with data: ".json_encode($data));
        $product = Product::findOrFail($id);

        $supplierItem = SupplierItem::where('supplier_id', $product->supplier_id)
            ->where('name', $product->name)
            ->first();

        $margin = (float) ($data['margin'] ?? 0);
        $purchasePrice = $supplierItem?->price ?? 0;
        $newPrice = $purchasePrice + $margin;

        $oldStock = $product->stock;
        $newStock = $data['stock'];
        $diff = $newStock - $oldStock;

        if ($diff === 0) {
            $product->update([
                'price' => $newPrice,
                'stock' => $newStock,
                'category_id' => $data['category_id'] ?? $product->category_id,
                'detail' => $data['detail'] ?? $product->detail,
            ]);

            return $product;
        }

        DB::beginTransaction();

        try {
            if ($diff > 0) {
                if (! $supplierItem || $supplierItem->stok < $diff) {
                    throw new \Exception('Stok di supplier tidak mencukupi.');
                }
                $supplierItem->decrement('stok', $diff);
            } elseif ($diff < 0) {
                if ($supplierItem) {
                    $supplierItem->increment('stok', abs($diff));
                }
            }

            $product->update([
                'price' => $newPrice,
                'stock' => $newStock,
                'category_id' => $data['category_id'] ?? $product->category_id,
                'detail' => $data['detail'] ?? $product->detail,
            ]);

            DB::commit();

            return $product;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function delete(int $id): void
    {
        $product = Product::findOrFail($id);

        DB::beginTransaction();

        try {
            $supplierItem = SupplierItem::where('supplier_id', $product->supplier_id)
                ->where('name', $product->name)
                ->first();

            if ($supplierItem) {
                $supplierItem->increment('stok', $product->stock);
            }

            $product->delete();
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    public function getSupplierItems(int $supplierId)
    {
        return SupplierItem::where('supplier_id', $supplierId)
            ->where('stok', '>', 0)
            ->with('unit')
            ->get()
            ->map(fn ($item) => [
                'name' => $item->name,
                'purchase_price' => $item->price,
                'stock' => $item->stok,
                'unit_id' => $item->unit_id,
                'unit_name' => $item->unit?->name,
            ]);
    }

    public function checkExistence(int $supplierId, string $itemName): bool
    {
        return Product::where('supplier_id', $supplierId)
            ->where('name', $itemName)
            ->exists();
    }

    public function getAvailableSupplierItems(int $supplierId)
    {
        return SupplierItem::where('supplier_id', $supplierId)
            ->where('stok', '>', 0)
            ->whereNotExists(function ($query) use ($supplierId) {
                $query->select(DB::raw(1))
                    ->from('products')
                    ->whereColumn('products.name', 'supplier_items.name')
                    ->where('products.supplier_id', $supplierId);
            })
            ->with('unit')
            ->get()
            ->map(fn ($item) => [
                'id' => $item->id,
                'name' => $item->name,
                'purchase_price' => $item->price,
                'stock' => $item->stok,
                'unit_id' => $item->unit_id,
                'unit_name' => $item->unit?->name,
            ]);
    }

    public function restock(int $productId, int $quantity): Product
    {
        DB::beginTransaction();

        try {
            $product = Product::findOrFail($productId);

            $supplierItem = SupplierItem::where('supplier_id', $product->supplier_id)
                ->where('name', $product->name)
                ->first();

            if (! $supplierItem || $supplierItem->stok < $quantity) {
                throw new \Exception('Stok di supplier tidak mencukupi untuk restock.');
            }

            $supplierItem->decrement('stok', $quantity);
            $product->increment('stock', $quantity);

            DB::commit();

            return $product;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
