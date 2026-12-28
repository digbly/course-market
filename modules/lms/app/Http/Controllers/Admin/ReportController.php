<?php

namespace Modules\Lms\Http\Controllers\Admin;

use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Models\Order;
use Modules\Lms\Services\Admin\ExportService;
use Modules\Lms\Services\Admin\ReportBuilder;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    use AuthorizesAdmin;

    public function index(Request $request, ReportBuilder $builder): View
    {
        abort_unless($this->allows($request, Permission::ReportsView->value), 403);

        $filters = $builder->filters($request->query());
        $report = $builder->build($filters);

        return view('lms::admin.reports.index', [
            'title' => __('lms_admin.reports.title'),
            'report' => $report,
            'filters' => $filters,
            'queryParams' => $builder->queryParams($filters),
            'instructorOptions' => $builder->instructorOptions(),
            'courseOptions' => $builder->courseOptions(),
            'statuses' => Order::STATUSES,
            'types' => ReportBuilder::TYPES,
        ]);
    }

    public function export(Request $request, ReportBuilder $builder, ExportService $exports): Response
    {
        abort_unless($this->allows($request, Permission::ReportsView->value), 403);

        $filters = $builder->filters($request->query());
        $report = $builder->build($filters);

        $format = strtolower(trim((string) $request->query('format', 'csv')));

        return match ($format) {
            'xls', 'excel' => $exports->excel($report),
            'pdf' => $exports->pdf($report),
            default => $exports->csv($report),
        };
    }
}
