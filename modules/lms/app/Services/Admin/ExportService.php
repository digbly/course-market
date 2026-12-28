<?php

namespace Modules\Lms\Services\Admin;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Modules\Lms\Models\Order;
use Modules\Lms\Models\PayoutRequest;
use Modules\Lms\Support\Money;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Renders report exports in CSV, Excel (HTML table) and PDF formats.
 */
class ExportService
{
    public function filename(string $extension): string
    {
        return 'lms-report-'.now()->format('Ymd').'.'.$extension;
    }

    /**
     * @param  array<string, mixed>  $report
     */
    public function csv(array $report): StreamedResponse
    {
        $filename = $this->filename('csv');

        return response()->stream(function () use ($report): void {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                return;
            }

            fwrite($out, "\xEF\xBB\xBF");
            $this->writeCsv($out, $report);
            fclose($out);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /**
     * @param  array<string, mixed>  $report
     */
    public function excel(array $report): Response
    {
        $filename = $this->filename('xls');

        return response()
            ->view('lms::admin.reports.export-excel', [
                'report' => $report,
                'title' => __('lms_admin.reports.title'),
            ])
            ->header('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
            ->header('Content-Disposition', 'attachment; filename="'.$filename.'"')
            ->header('Cache-Control', 'no-store, no-cache');
    }

    /**
     * @param  array<string, mixed>  $report
     */
    public function pdf(array $report): Response
    {
        $filename = $this->filename('pdf');

        return Pdf::loadView('lms::admin.reports.pdf', [
            'report' => $report,
            'title' => __('lms_admin.reports.title'),
        ])->setPaper('a4', 'portrait')->download($filename);
    }

    /**
     * @param  resource  $out
     * @param  array<string, mixed>  $report
     */
    protected function writeCsv($out, array $report): void
    {
        $currency = (string) ($report['base_currency'] ?? 'USD');
        $filters = $report['filters'] ?? [];
        $money = fn (int $amount): string => Money::format($amount, $currency);

        fputcsv($out, [__('lms_admin.reports.title')]);
        fputcsv($out, [__('lms_admin.reports.from'), $filters['from_date'] ?? '']);
        fputcsv($out, [__('lms_admin.reports.to'), $filters['to_date'] ?? '']);
        fputcsv($out, [__('lms_admin.reports.base_currency'), $currency]);

        if (! empty($filters['instructor_name'])) {
            fputcsv($out, [__('lms_admin.reports.instructor'), $filters['instructor_name']]);
        }

        if (! empty($filters['course_name'])) {
            fputcsv($out, [__('lms_admin.reports.course'), $filters['course_name']]);
        }

        if (! empty($filters['status'])) {
            fputcsv($out, [__('lms_admin.reports.status'), $filters['status']]);
        }

        $summary = $report['summary'] ?? [];

        fputcsv($out, []);
        fputcsv($out, [__('lms_admin.reports.summary')]);
        fputcsv($out, [__('lms_admin.reports.metric'), __('lms_admin.reports.value')]);

        foreach ($this->summaryRows($summary, $money) as $label => $value) {
            fputcsv($out, [$label, $value]);
        }

        fputcsv($out, []);
        fputcsv($out, [__('lms_admin.reports.revenue_by_day')]);
        fputcsv($out, [__('lms_admin.reports.date'), __('lms_admin.reports.revenue')]);

        foreach (($report['revenue_by_day'] ?? []) as $day) {
            fputcsv($out, [$day['date'], $money((int) $day['total'])]);
        }

        fputcsv($out, []);
        fputcsv($out, [__('lms_admin.reports.orders_by_status')]);
        fputcsv($out, [__('lms_admin.reports.status'), __('lms_admin.reports.count')]);

        foreach (($report['orders_by_status'] ?? []) as $status => $count) {
            fputcsv($out, [$status, (int) $count]);
        }

        fputcsv($out, []);
        fputcsv($out, [__('lms_admin.reports.top_courses')]);
        fputcsv($out, [
            __('lms_admin.reports.course'),
            __('lms_admin.reports.instructor'),
            __('lms_admin.reports.enrollments'),
            __('lms_admin.reports.items_sold'),
            __('lms_admin.reports.rating'),
            __('lms_admin.reports.revenue'),
        ]);

        foreach (($report['top_courses'] ?? []) as $course) {
            fputcsv($out, [
                $course['name'],
                $course['instructor'],
                (int) $course['enrollment_count'],
                (int) ($course['items_sold'] ?? 0),
                number_format((float) $course['rating_avg'], 2),
                $money((int) $course['revenue']),
            ]);
        }

        fputcsv($out, []);
        fputcsv($out, [__('lms_admin.reports.instructor_earnings')]);
        fputcsv($out, [
            __('lms_admin.reports.instructor_name'),
            __('lms_admin.reports.items_sold'),
            __('lms_admin.reports.instructor_share'),
            __('lms_admin.reports.platform_share'),
            __('lms_admin.reports.payouts_pending'),
            __('lms_admin.reports.payouts_paid'),
        ]);

        foreach (($report['instructor_earnings'] ?? []) as $row) {
            fputcsv($out, [
                $row['name'],
                (int) $row['items_sold'],
                $money((int) $row['instructor_earnings']),
                $money((int) $row['platform_earnings']),
                $money((int) ($row['payout_pending'] ?? 0)),
                $money((int) ($row['payout_paid'] ?? 0)),
            ]);
        }

        fputcsv($out, []);
        fputcsv($out, [__('lms_admin.reports.refunds_summary')]);
        fputcsv($out, [__('lms_admin.reports.refunds_status'), __('lms_admin.reports.count')]);

        foreach (($report['refunds']['by_status'] ?? []) as $status => $count) {
            fputcsv($out, [$status, (int) $count]);
        }

        fputcsv($out, [__('lms_admin.reports.refunds_completed_amount'), $money((int) ($report['refunds']['completed_amount'] ?? 0))]);
        fputcsv($out, [__('lms_admin.reports.refunds_pending'), $money((int) ($report['refunds']['pending_amount'] ?? 0))]);

        fputcsv($out, []);
        fputcsv($out, [__('lms_admin.reports.payouts_list')]);

        foreach (($report['payouts_list'] ?? []) as $payout) {
            /** @var PayoutRequest $payout */
            fputcsv($out, [
                $payout->reference(),
                $payout->user?->name ?? $payout->user_id,
                (string) $payout->status,
                $money((int) $payout->amount),
                optional($payout->created_at)->format('Y-m-d H:i'),
            ]);
        }

        fputcsv($out, []);
        fputcsv($out, [__('lms_admin.reports.courses_table')]);
        fputcsv($out, [
            __('lms_admin.reports.course'),
            __('lms_admin.reports.instructor'),
            __('lms_admin.reports.course_status'),
            __('lms_admin.reports.rating'),
            __('lms_admin.reports.enrollments'),
            __('lms_admin.reports.revenue'),
        ]);

        foreach (($report['courses_table'] ?? []) as $course) {
            fputcsv($out, [
                $course['name'],
                $course['instructor'],
                $course['status'],
                number_format((float) $course['rating_avg'], 2),
                (int) $course['enrollment_count'],
                $money((int) $course['revenue']),
            ]);
        }

        fputcsv($out, []);
        fputcsv($out, [__('lms_admin.reports.orders')]);
        fputcsv($out, [
            __('lms_admin.reports.order_number'),
            __('lms_admin.reports.status'),
            __('lms_admin.reports.student'),
            __('lms_admin.reports.amount'),
            __('lms_admin.reports.date'),
        ]);

        foreach (($report['orders'] ?? []) as $order) {
            /** @var Order $order */
            fputcsv($out, [
                $order->number,
                (string) $order->status,
                $order->user?->name ?? $order->email ?? $order->user_id,
                $money((int) $order->base_total),
                optional($order->created_at)->format('Y-m-d H:i'),
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $summary
     * @param  callable(int): string  $money
     * @return array<string, string>
     */
    protected function summaryRows(array $summary, callable $money): array
    {
        return [
            __('lms_admin.reports.orders_count') => (string) (int) ($summary['orders_count'] ?? 0),
            __('lms_admin.reports.paid_orders') => (string) (int) ($summary['paid_orders_count'] ?? 0),
            __('lms_admin.reports.gross_revenue') => $money((int) ($summary['gross_revenue'] ?? 0)),
            __('lms_admin.reports.platform_revenue') => $money((int) ($summary['platform_revenue'] ?? 0)),
            __('lms_admin.reports.instructor_earnings_metric') => $money((int) ($summary['instructor_earnings'] ?? 0)),
            __('lms_admin.reports.average_order_value') => $money((int) ($summary['average_order_value'] ?? 0)),
            __('lms_admin.reports.refunds_completed_amount') => $money((int) ($summary['refunds_completed_amount'] ?? 0)),
            __('lms_admin.reports.refunds_pending') => $money((int) ($summary['refunds_pending_amount'] ?? 0)),
            __('lms_admin.reports.payouts_pending') => $money((int) ($summary['payouts_pending_amount'] ?? 0)),
            __('lms_admin.reports.payouts_paid') => $money((int) ($summary['payouts_paid_amount'] ?? 0)),
            __('lms_admin.reports.total_enrollments') => (string) (int) ($summary['enrollments_count'] ?? 0),
            __('lms_admin.reports.unique_students') => (string) (int) ($summary['unique_students'] ?? 0),
            __('lms_admin.reports.completed_courses') => (string) (int) ($summary['completed_courses'] ?? 0),
        ];
    }
}
