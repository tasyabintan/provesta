<?php
use App\Http\Controllers\ProvestaExcelController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->get('app/laporan/export/{kind}', [ProvestaExcelController::class,'export'])
    ->whereIn('kind',['penjualan','penerimaan','cicilan','rab','realisasi','penyimpangan'])
    ->name('provesta.reports.export');
