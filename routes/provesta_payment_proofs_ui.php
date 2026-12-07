<?php

use App\Http\Controllers\BuyerPaymentProofController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function (): void {
    Route::get('/app/pembeli/pembayaran/kirim', [BuyerPaymentProofController::class, 'create'])
        ->name('provesta.buyer.payment-proof.create');
    Route::post('/app/pembeli/pembayaran/bukti', [BuyerPaymentProofController::class, 'submit'])
        ->name('provesta.buyer.payment-proof.submit');
    Route::get('/app/pembayaran/{payment}/lihat-bukti', [BuyerPaymentProofController::class, 'preview'])
        ->whereNumber('payment')->name('provesta.payments.proof.preview');
    Route::get('/app/pembayaran/{payment}/bukti', [BuyerPaymentProofController::class, 'download'])
        ->whereNumber('payment')->name('provesta.payments.proof.download');
});
