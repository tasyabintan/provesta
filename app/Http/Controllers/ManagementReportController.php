<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportFilterRequest;
use App\Services\ManagementReportService;
use Illuminate\Contracts\View\View;

final class ManagementReportController extends Controller
{
    public function __construct(private readonly ManagementReportService $reports) {}

    public function sales(ReportFilterRequest $request): View
    {
        $filters = $request->validated();
        return view('provesta.reports.sales', array_merge(
            $this->common($filters), $this->reports->sales($filters)
        ));
    }

    public function receipts(ReportFilterRequest $request): View
    {
        $filters = $request->validated();
        return view('provesta.reports.receipts', array_merge(
            $this->common($filters), $this->reports->receipts($filters)
        ));
    }

    public function installments(ReportFilterRequest $request): View
    {
        $filters = $request->validated();
        return view('provesta.reports.installments', array_merge(
            $this->common($filters), $this->reports->installments($filters)
        ));
    }

    private function common(array $filters): array
    {
        return ['filters' => $filters, 'units' => $this->reports->units()];
    }
}
