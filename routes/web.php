<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

// Auth Routes
Route::get('/login', [AuthController::class, 'index'])->name('login');
Route::get('/register', [RegisterController::class, 'index'])->name('auth.register');
Route::post('/register', [RegisterController::class, 'register'])->name('auth.register.post');
Route::post('/login', [AuthController::class, 'login'])->name('auth.login');
Route::post('/logout', [AuthController::class, 'logout'])->name('auth.logout');

// Dashboard route

// Routes accessible by owner AND karyawan (cashier + sales)
Route::middleware(['role:admin,karyawan'])->group(function () {
    // dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    // Cashier
    Route::get('/kasir/search-products', [TransactionController::class, 'searchProducts'])->name('kasir.search');
    Route::get('/kasir', [TransactionController::class, 'index'])->name('kasir.index');
    Route::post('/kasir', [TransactionController::class, 'store'])->name('kasir.store');

    // Sales / Transactions
    Route::get('/transactions', [TransactionController::class, 'list'])->name('transactions.list');
    Route::get('/transactions/download', [TransactionController::class, 'download'])->name('transactions.download');
    Route::get('/transaksi/{transaction}', [TransactionController::class, 'show'])->name('kasir.detail');
    Route::get('/transaksi/{transaction}/struk', [TransactionController::class, 'receipt'])->name('transaction.receipt');
    Route::get('/transaksi/{transaction}/struk/download', [TransactionController::class, 'downloadReceipt'])->name('transaction.receipt.download');
    Route::delete('/transactions/{transaction}', [TransactionController::class, 'destroy'])->name('kasir.delete');
});

// Owner-only routes (master data / admin)
Route::middleware(['role:admin'])->group(function () {

    // Products
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
    Route::get('/products/supplier-items/{supplierId}', [ProductController::class, 'getSupplierItems']);
    Route::get('/products/available-supplier-items/{supplierId}', [ProductController::class, 'getAvailableSupplierItems']);
    Route::get('/products/check-existence', [ProductController::class, 'checkExistence']);

    // Categories
    Route::post('/categories', [CategoryController::class, 'store'])->name('category.store');
    Route::get('/categories', [CategoryController::class, 'index'])->name('category.index');
    Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('category.update');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('category.destroy');

    // Units
    Route::post('/units', [UnitController::class, 'tambah'])->name('unit.tambah');
    Route::get('/units', [UnitController::class, 'index'])->name('unit.index');
    Route::put('/units/{unit}', [UnitController::class, 'update'])->name('unit.update');
    Route::delete('/units/{unit}', [UnitController::class, 'destroy'])->name('unit.destroy');

    // User management
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

    // Suppliers
    Route::get('/supplier', [SupplierController::class, 'index'])->name('supplier.supplier');
    Route::post('/supplier', [SupplierController::class, 'store'])->name('suppliers.store');
    Route::put('/supplier/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
    Route::delete('/supplier/{supplier}', [SupplierController::class, 'destroy'])->name('suppliers.destroy');

    // Purchases
    Route::get('/purchases', [App\Http\Controllers\PurchaseController::class, 'index'])->name('purchase.purchase');
    Route::get('/purchases/download', [App\Http\Controllers\PurchaseController::class, 'download'])->name('purchases.download');
    Route::get('/purchases/create', [App\Http\Controllers\PurchaseController::class, 'create'])->name('pembelian.create');
    Route::get('/purchases/supplier-items/{supplier}', [App\Http\Controllers\PurchaseController::class, 'getSupplierItems'])->name('pembelian.supplier-items');
    Route::delete('/purchases/supplier-items/{supplierItem}', [App\Http\Controllers\PurchaseController::class, 'destroySupplierItem'])->name('pembelian.supplier-item.destroy');
    Route::post('/purchases', [App\Http\Controllers\PurchaseController::class, 'store'])->name('pembelian.store');
    Route::delete('/purchases/{purchase}', [App\Http\Controllers\PurchaseController::class, 'destroy'])->name('pembelian.destroy');
});
