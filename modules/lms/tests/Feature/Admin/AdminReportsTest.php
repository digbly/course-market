<?php

namespace Modules\Lms\Tests\Feature\Admin;

use Illuminate\Support\Str;
use Modules\Lms\Models\Enrollment;
use Modules\Lms\Models\PayoutRequest;
use Modules\Lms\Models\Refund;

class AdminReportsTest extends TestCase
{
    private function seedReportData(): array
    {
        $admin = $this->admin();
        $this->actingAs($admin, 'web');

        $instructor = $this->user(['name' => 'Instructor Reporting', 'email' => 'instructor-reporting@example.com']);
        $student = $this->user(['name' => 'Student Reporting', 'email' => 'student-reporting@example.com']);

        $this->makeProfile($instructor, ['display_name' => 'Dr. Reporting']);
        $course = $this->makeCourse($instructor, ['name' => 'Reporting Course', 'enrollment_count' => 7, 'rating_avg' => 4.75]);

        Enrollment::query()->create([
            'user_id' => $student->id,
            'course_id' => $course->getKey(),
            'source' => Enrollment::SOURCE_ORDER,
            'status' => Enrollment::STATUS_ACTIVE,
            'granted_at' => now()->subDay(),
        ]);

        $order = $this->makeOrder($student, $instructor, $course, ['number' => 'RPT-1001', 'base_total' => 10000]);
        $this->makeRefund($order, ['status' => Refund::STATUS_COMPLETED, 'base_amount' => 1000]);
        $this->makePayout($instructor, ['amount' => 3000, 'status' => PayoutRequest::STATUS_REQUESTED]);
        $this->makePayout($instructor, ['amount' => 2000, 'status' => PayoutRequest::STATUS_PAID, 'paid_at' => now()]);

        return compact('admin', 'instructor', 'student', 'course', 'order');
    }

    public function test_reports_page_renders_summary_and_tables(): void
    {
        ['instructor' => $instructor, 'course' => $course] = $this->seedReportData();

        $response = $this->get(route('admin.lms.reports.index'))->assertOk();

        $report = $response->viewData('report');

        $this->assertSame(1, $report['summary']['orders_count']);
        $this->assertSame(1, $report['summary']['paid_orders_count']);
        $this->assertSame(9000, $report['summary']['gross_revenue']);
        $this->assertSame(1800, $report['summary']['platform_revenue']);
        $this->assertSame(7200, $report['summary']['instructor_earnings']);
        $this->assertSame(9000, $report['summary']['average_order_value']);
        $this->assertSame(1000, $report['summary']['refunds_completed_amount']);
        $this->assertSame(0, $report['summary']['refunds_pending_count']);
        $this->assertSame(3000, $report['summary']['payouts_pending_amount']);
        $this->assertSame(2000, $report['summary']['payouts_paid_amount']);
        $this->assertSame(1, $report['summary']['enrollments_count']);
        $this->assertSame(1, $report['summary']['unique_students']);

        $this->assertSame(1, $report['orders_by_status']['paid']);
        $this->assertSame(0, $report['orders_by_status']['failed']);

        $this->assertCount(1, $report['top_courses']);
        $this->assertSame('Reporting Course', $report['top_courses'][0]['name']);
        $this->assertSame(9000, $report['top_courses'][0]['revenue']);

        $this->assertCount(1, $report['instructor_earnings']);
        $this->assertSame('Dr. Reporting', $report['instructor_earnings'][0]['name']);
        $this->assertSame(7200, $report['instructor_earnings'][0]['instructor_earnings']);
        $this->assertSame(3000, $report['instructor_earnings'][0]['payout_pending']);
        $this->assertSame(2000, $report['instructor_earnings'][0]['payout_paid']);

        $response->assertSee('Reporting Course');
        $response->assertSee('RPT-1001');
        $response->assertSee('Dr. Reporting');

        $this->assertArrayHasKey($instructor->id, $response->viewData('instructorOptions'));
        $this->assertArrayHasKey($course->getKey(), $response->viewData('courseOptions'));
    }

    public function test_report_filters_apply_to_orders_and_handle_empty_state(): void
    {
        ['instructor' => $instructor, 'course' => $course] = $this->seedReportData();

        $byInstructor = $this->get(route('admin.lms.reports.index', ['instructor_id' => $instructor->id]))->assertOk();
        $this->assertSame(1, $byInstructor->viewData('report')['summary']['orders_count']);

        $unknownInstructor = $this->get(route('admin.lms.reports.index', ['instructor_id' => (string) Str::uuid()]))->assertOk();
        $this->assertSame(0, $unknownInstructor->viewData('report')['summary']['orders_count']);
        $this->assertSame(0, $unknownInstructor->viewData('report')['summary']['gross_revenue']);
        $unknownInstructor->assertSee('No orders in this range.');

        $byCourse = $this->get(route('admin.lms.reports.index', ['course_id' => $course->getKey()]))->assertOk();
        $this->assertSame(1, $byCourse->viewData('report')['summary']['orders_count']);

        $unknownCourse = $this->get(route('admin.lms.reports.index', ['course_id' => (string) Str::uuid()]))->assertOk();
        $this->assertSame(0, $unknownCourse->viewData('report')['summary']['orders_count']);

        $paid = $this->get(route('admin.lms.reports.index', ['status' => 'paid']))->assertOk();
        $this->assertSame(1, $paid->viewData('report')['summary']['orders_count']);

        $failed = $this->get(route('admin.lms.reports.index', ['status' => 'failed']))->assertOk();
        $this->assertSame(0, $failed->viewData('report')['summary']['orders_count']);

        $oldRange = $this->get(route('admin.lms.reports.index', ['from' => '2020-01-01', 'to' => '2020-01-02']))->assertOk();
        $this->assertSame(0, $oldRange->viewData('report')['summary']['orders_count']);
        $this->assertSame('2020-01-01', $oldRange->viewData('filters')['from_date']);
        $this->assertSame('2020-01-02', $oldRange->viewData('filters')['to_date']);
    }

    public function test_report_export_csv_contains_bom_sections_and_numbers(): void
    {
        $this->seedReportData();

        $response = $this->get(route('admin.lms.reports.export', ['format' => 'csv']))->assertOk();

        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        $disposition = (string) $response->headers->get('Content-Disposition');
        $this->assertStringContainsString('attachment', $disposition);
        $this->assertStringContainsString('lms-report-', $disposition);
        $this->assertStringContainsString(now()->format('Ymd').'.csv', $disposition);

        $content = $response->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('Reporting Course', $content);
        $this->assertStringContainsString('RPT-1001', $content);
        $this->assertStringContainsString('Gross revenue', $content);
        $this->assertStringContainsString('$90.00', $content);
        $this->assertStringContainsString('$18.00', $content);
        $this->assertStringContainsString('Dr. Reporting', $content);
        $this->assertStringContainsString('Revenue by day', $content);
    }

    public function test_report_export_excel_returns_html_excel_document(): void
    {
        $this->seedReportData();

        $response = $this->get(route('admin.lms.reports.export', ['format' => 'excel']))->assertOk();

        $this->assertStringContainsString('application/vnd.ms-excel', (string) $response->headers->get('Content-Type'));
        $disposition = (string) $response->headers->get('Content-Disposition');
        $this->assertStringContainsString('attachment', $disposition);
        $this->assertStringContainsString(now()->format('Ymd').'.xls', $disposition);

        $content = $response->getContent();

        $this->assertStringContainsString('<table', $content);
        $this->assertStringContainsString('Reporting Course', $content);
        $this->assertStringContainsString('RPT-1001', $content);
        $this->assertStringContainsString('$90.00', $content);
    }

    public function test_report_export_pdf_returns_pdf_document(): void
    {
        $this->seedReportData();

        $response = $this->get(route('admin.lms.reports.export', ['format' => 'pdf']))->assertOk();

        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
        $disposition = (string) $response->headers->get('Content-Disposition');
        $this->assertStringContainsString('attachment', $disposition);
        $this->assertStringContainsString(now()->format('Ymd').'.pdf', $disposition);

        $content = $response->getContent();

        $this->assertStringStartsWith('%PDF', $content);
    }
}
