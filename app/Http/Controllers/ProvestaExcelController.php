<?php
namespace App\Http\Controllers;

use App\Http\Requests\ReportFilterRequest;
use App\Models\Booking;
use App\Models\Budget;
use App\Models\CostRealization;
use App\Models\CostRealizationDetail;
use App\Models\InstallmentSchedule;
use App\Models\PaymentAllocation;
use App\Support\ProvestaXlsx;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class ProvestaExcelController extends Controller
{
    public function export(ReportFilterRequest $request, string $kind): BinaryFileResponse
    {
        abort_unless(in_array($kind, ['penjualan','penerimaan','cicilan','rab','realisasi','penyimpangan'], true),404);
        $f=$request->validated();
        $headers=[]; $rows=[]; $sheet='Laporan';
        switch ($kind) {
            case 'penjualan':
                $sheet='Penjualan'; $headers=['No Pemesanan','Tanggal Pemesanan','Unit','Pembeli','Harga Disepakati (Rp)','Status'];
                $q=Booking::query()->with(['unit','buyer']);
                $this->dates($q,'booking_date',$f); $this->unit($q,$f);
                $rows=(function () use ($q) { foreach ($q->orderBy('id')->lazy(250) as $r) {
                    yield [$r->booking_number,$r->booking_date?->format('Y-m-d'),$r->unit?->code,$r->buyer?->name,$this->money($r->agreed_price),$r->status];
                }})();
                break;
            case 'penerimaan':
                $sheet='Penerimaan'; $headers=['No Pembayaran','Tanggal Pembayaran','No Pemesanan','Pembeli','Unit','Termin','Jenis','Alokasi (Rp)'];
                $q=PaymentAllocation::query()->with(['payment','booking.unit','booking.buyer','installmentSchedule'])
                    ->whereHas('payment',function (Builder $q) use ($f) { $q->where('status','verified'); $this->dates($q,'payment_date',$f); });
                if (isset($f['unit_id'])) $q->whereHas('booking',fn (Builder $b)=>$b->where('unit_id',$f['unit_id']));
                $rows=(function () use ($q) { foreach ($q->orderBy('id')->lazy(250) as $r) {
                    yield [$r->payment?->payment_number,$r->payment?->payment_date?->format('Y-m-d'),$r->booking?->booking_number,$r->booking?->buyer?->name,$r->booking?->unit?->code,$r->installmentSchedule?->installment_number,strtoupper($r->payment?->payment_type ?? ''),$this->money($r->allocated_amount)];
                }})();
                break;
            case 'cicilan':
                $sheet='Jadwal Cicilan'; $headers=['No Pemesanan','Pembeli','Unit','Termin','Jatuh Tempo','Tagihan (Rp)','Status'];
                $q=InstallmentSchedule::query()->with(['booking.unit','booking.buyer']);
                $this->dates($q,'due_date',$f);
                if (isset($f['unit_id'])) $q->whereHas('booking',fn (Builder $b)=>$b->where('unit_id',$f['unit_id']));
                $rows=(function () use ($q) { foreach ($q->orderBy('due_date')->orderBy('id')->lazy(250) as $r) {
                    yield [$r->booking?->booking_number,$r->booking?->buyer?->name,$r->booking?->unit?->code,$r->installment_number,$r->due_date?->format('Y-m-d'),$this->money($r->amount),$r->status];
                }})();
                break;
            case 'rab':
                $sheet='RAB'; $headers=['Nomor RAB','Unit','Revisi','Tanggal Dibuat','Anggaran (Rp)','Status'];
                $q=Budget::query()->with('unit'); $this->dates($q,'created_at',$f); $this->unit($q,$f);
                $rows=(function () use ($q) { foreach ($q->orderBy('id')->lazy(250) as $r) {
                    yield [$r->budget_number,$r->unit?->code,$r->revision_number,$r->created_at?->format('Y-m-d'),$this->money($r->total_amount),$r->status];
                }})();
                break;
            case 'realisasi':
                $sheet='Rekap Realisasi';
                $headers=['Nomor RAB','Unit','Jumlah Pencatatan','Anggaran RAB (Rp)','Realisasi Periode (Rp)','Selisih (Rp)','Penggunaan (%)','Kondisi'];
                $q=CostRealization::query()->with(['unit','budget']);
                $this->dates($q,'realization_date',$f); $this->unit($q,$f);
                $groups=[];
                foreach ($q->orderBy('budget_id')->orderBy('id')->lazy(250) as $r) {
                    $key=$r->budget_id ?? 'tanpa-rab-'.$r->unit_id;
                    if (!isset($groups[$key])) {
                        $limit=$r->budget ? (int)round(((float)$r->budget->total_amount)*100) : 0;
                        $groups[$key]=['rab'=>$r->budget?->budget_number ?? 'Tanpa RAB',
                            'unit'=>$r->unit?->code ?? '-', 'budget'=>$limit, 'actual'=>0, 'count'=>0];
                    }
                    $groups[$key]['actual']+=(int)round(((float)$r->total_amount)*100);
                    $groups[$key]['count']++;
                }
                $rows=(function () use ($groups) { foreach ($groups as $g) {
                    $variance=$g['budget']-$g['actual'];
                    $usage=$g['budget']>0 ? round($g['actual']/$g['budget']*100,2) : null;
                    yield [$g['rab'],$g['unit'],$g['count'],$g['budget']/100,$g['actual']/100,$variance/100,
                        $usage,$g['budget']<=0?'Tanpa anggaran':($variance<0?'Melebihi anggaran':'Dalam anggaran')];
                }})();
                break;
            case 'penyimpangan':
                $sheet='Exception'; $headers=['Nomor RAB','Unit','Komponen','Material','Anggaran (Rp)','Realisasi (Rp)','Sisa (Rp)','Kondisi'];
                $budgets=Budget::query()->with(['unit','details.material'])->where('status','approved')
                    ->when(isset($f['unit_id']), fn ($q)=>$q->where('unit_id',$f['unit_id']))->orderBy('id')->get();
                $budgetIds=$budgets->pluck('id')->all();
                $totals=[];
                if ($budgetIds) {
                    $detailQuery=CostRealizationDetail::query()->whereNotNull('budget_detail_id')
                        ->whereHas('costRealization', function (Builder $q) use ($budgetIds,$f) {
                            $q->whereIn('budget_id',$budgetIds); $this->dates($q,'realization_date',$f);
                        });
                    // Group by original RAB detail, not by unit: approved revisions remain separate.
                    foreach ($detailQuery->get(['budget_detail_id','total_amount']) as $line) {
                        $id=$line->budget_detail_id;
                        $totals[$id]=($totals[$id] ?? 0) + (int)round(((float)$line->total_amount)*100);
                    }
                }
                $rows=(function () use ($budgets,$totals) { foreach ($budgets as $b) foreach ($b->details as $d) {
                    $limit=(int)round(((float)$d->total_amount)*100); $actual=$totals[$d->id] ?? 0;
                    yield [$b->budget_number,$b->unit?->code,$d->work_component,$d->material?->name,$limit/100,$actual/100,($limit-$actual)/100,$actual>$limit?'Overbudget':'Dalam anggaran'];
                }})();
                break;
        }
        $filename='PROVESTA_'.$kind.'_'.now()->format('Ymd_His').'.xlsx';
        return ProvestaXlsx::download($filename,$sheet,$headers,$rows);
    }
    private function dates(Builder $query,string $column,array $filters): void
    {
        if (isset($filters['from'])) $query->whereDate($column,'>=',$filters['from']);
        if (isset($filters['to'])) $query->whereDate($column,'<=',$filters['to']);
    }
    private function unit(Builder $query,array $filters): void
    {
        if (isset($filters['unit_id'])) $query->where('unit_id',$filters['unit_id']);
    }
    private function money(mixed $value): float
    {
        return round((float)$value,2);
    }
}
