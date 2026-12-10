<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProvestaMaterialUiController;
use App\Http\Controllers\ProvestaSupplierPurchaseController;
Route::middleware('auth')->prefix('app')->group(function () {
    Route::get('material/{material}/edit',[ProvestaMaterialUiController::class,'edit'])->whereNumber('material')->name('provesta.materials.edit');
    Route::get('supplier/{supplier}/edit',[ProvestaSupplierPurchaseController::class,'editSupplier'])->whereNumber('supplier')->name('provesta.rev7.suppliers.edit');
    Route::patch('supplier/{supplier}',[ProvestaSupplierPurchaseController::class,'updateSupplier'])->whereNumber('supplier')->name('provesta.rev7.suppliers.update');
    Route::get('pembelian-material/{purchase}/edit',[ProvestaSupplierPurchaseController::class,'editPurchase'])->whereNumber('purchase')->name('provesta.rev7.purchases.edit');
    Route::patch('pembelian-material/{purchase}',[ProvestaSupplierPurchaseController::class,'updatePurchase'])->whereNumber('purchase')->name('provesta.rev7.purchases.update');
});
