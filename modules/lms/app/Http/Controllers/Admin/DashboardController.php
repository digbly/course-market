<?php

namespace Modules\Lms\Http\Controllers\Admin;

use Digbly\Core\Admin\Http\Controllers\Admin\Concerns\AuthorizesAdmin;
use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Services\Admin\DashboardMetrics;

class DashboardController extends Controller
{
    use AuthorizesAdmin;

    public function index(Request $request, DashboardMetrics $metrics): View
    {
        abort_unless($this->allows($request, Permission::DashboardView->value), 403);

        $period = $metrics->resolvePeriod($request->query('period'));
        $summary = $metrics->summary($period);

        return view('lms::admin.dashboard.index', [
            'title' => __('lms_admin.dashboard.title'),
            'period' => $period['key'],
            'from' => $summary['from'],
            'to' => $summary['to'],
            'summary' => $summary,
            'metrics' => $summary['metrics'],
        ]);
    }
}
