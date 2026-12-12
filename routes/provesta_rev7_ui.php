<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BuyerDocumentController;
use App\Http\Controllers\ProvestaTransactionHubController;
use App\Http\Controllers\ProvestaSupplierPurchaseController;
use App\Http\Controllers\ProvestaRealizationDetailController;
Route::middleware('auth')->prefix('app')->group(function () {
 Route::get('pembeli/{buyer}/dokumen/{kind}',[BuyerDocumentController::class,'download'])->whereNumber('buyer')->name('provesta.rev7.buyer.document');
 Route::get('transaksi-pembayaran',[ProvestaTransactionHubController::class,'index'])->name('provesta.rev7.transactions');
 Route::get('supplier',[ProvestaSupplierPurchaseController::class,'suppliers'])->name('provesta.rev7.suppliers');
 Route::post('supplier',[ProvestaSupplierPurchaseController::class,'storeSupplier'])->name('provesta.rev7.suppliers.store');
 Route::get('pembelian-material',[ProvestaSupplierPurchaseController::class,'purchases'])->name('provesta.rev7.purchases');
 Route::post('pembelian-material',[ProvestaSupplierPurchaseController::class,'storePurchase'])->name('provesta.rev7.purchases.store');

 Route::post('pengeluaran/pembangunan',[\App\Http\Controllers\ProvestaExpenseController::class,'construction'])->name('provesta.expenses.construction');

 Route::post('pengeluaran/operasional',[\App\Http\Controllers\ProvestaExpenseController::class,'operating'])->name('provesta.expenses.operating');
 Route::get('pembelian-material/{purchase}',[ProvestaSupplierPurchaseController::class,'purchaseDetail'])->whereNumber('purchase')->name('provesta.rev7.purchases.show');
 Route::get('realisasi/{realization}/detail',[ProvestaRealizationDetailController::class,'show'])->whereNumber('realization')->name('provesta.rev7.realizations.show');
});
