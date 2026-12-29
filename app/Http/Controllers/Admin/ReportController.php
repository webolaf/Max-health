<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ArrayExport;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Company;
use App\Models\Retailer;
use App\Services\PdfService;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function __construct(protected ReportService $reports) {}

    public function index(): View
    {
        return view('admin.reports.index', ['reports' => ReportService::REPORTS]);
    }

    public function show(Request $request, string $type, PdfService $pdf)
    {
        abort_unless($this->reports->exists($type), 404);
        $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'export' => ['nullable', 'in:excel,pdf'],
        ]);
        $filters = $this->reports->filters($request->only(['from', 'to', 'status', 'retailer', 'company', 'category']));
        $report = $this->reports->run($type, $filters);
        $fileBase = $type.'-report-'.now()->format('Ymd-His');

        if ($request->query('export') === 'excel') {
            $rows = $report['rows'];
            if (! empty($report['totals'])) {
                $rows[] = $report['totals'];
            }

            return Excel::download(new ArrayExport($report['columns'], $rows, $report['title']), $fileBase.'.xlsx');
        }
        if ($request->query('export') === 'pdf') {
            return $pdf->report($report, $filters)->download($fileBase.'.pdf');
        }

        return view('admin.reports.show', [
            'report' => $report,
            'filters' => $filters,
            'retailers' => in_array('retailer', $report['filters'], true) ? Retailer::withTrashed()->orderBy('store_name')->get(['id', 'store_name', 'retailer_code']) : collect(),
            'companies' => Company::ordered()->get(['id', 'name']),
            'categories' => Category::ordered()->get(['id', 'name']),
        ]);
    }
}
