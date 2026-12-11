<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use Illuminate\Support\Facades\Validator;

use Illuminate\Http\Request;

class UnitController extends Controller
{
    public function index()
    {
        $units = Unit::orderBy('id')->paginate(5);
        return view('unit.unit', compact('units'));
    }

    public function tambah(Request $request)
    {
        $request->validate(['name' => 'required|string|max:50']);

        $unit = Unit::create([
            'name' => $request->name,
        ]);

        return redirect()->route('unit.index')->with('success', 'Unit berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $request->validate(['name' => 'required|string|max:50']);

        $unit = Unit::findOrFail($id);
        $unit->update(['name' => $request->name]);

        return redirect()->route('unit.index')->with('success', 'Unit berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $unit = Unit::findOrFail($id);

        $inUse = $unit->products()->exists()
            || $unit->supplierItems()->exists()
            || $unit->purchaseItems()->exists()
            || $unit->transactionDetails()->exists();

        if ($inUse) {
            return redirect()->route('unit.index')
                ->with('error', 'Unit "'.$unit->name.'" tidak bisa dihapus karena masih dipakai oleh data produk/transaksi.');
        }

        $unit->delete();

        return redirect()->route('unit.index')->with('success', 'Unit berhasil dihapus.');
    }
}
