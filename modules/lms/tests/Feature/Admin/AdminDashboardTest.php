<?php

namespace Modules\Lms\Tests\Feature\Admin;

use Illuminate\Support\Str;
use Modules\Lms\Models\Enrollment;
use Modules\Lms\Models\Refund;

class AdminDashboardTest extends TestCase
{
    public function test_dashboard_renders_zeros_with_empty_database(): void
    {
        $this->actingAs($this->admin(), 'web');

        $response = $this->get(route('admin.lms.dashboard'))->assertOk();

        $metrics = $response->viewData('metrics');

        $this->assertSame(1, $metrics['total_users']);
        $this->assertSame(0, $metrics['new_students']);
        $this->assertSame(0, $metrics['new_instructors']);
        $this->assertSame(0, $metrics['active_courses']);
        $this->assertSame(0, $metrics['orders_count']);
        $this->assertSame(0, $metrics['gross_revenue']);
        $this->assertSame(0, $metrics['platform_revenue']);
        $this->assertSame(0, $metrics['instructor_earnings']);
        $this->assertSame(0, $metrics['pending_payouts_amount']);
        $this->assertEquals(0, $metrics['refund_rate']);
        $this->assertEquals(0, $metrics['conversion_rate']);
    }

    public function test_dashboard_computes_metrics_and_queues(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin, 'web');

        $student = $this->user(['name' => 'Student One']);
        $instructor = $this->user(['name' => 'Instructor One']);
        $applicant = $this->user(['name' => 'Applicant One']);

        $this->makeProfile($instructor, ['display_name' => 'Instructor One']);
        $this->makeProfile($applicant, ['display_name' => 'Applicant One', 'status' => 'submitted']);

        $course = $this->makeCourse($instructor, ['name' => 'Dashboard Course', 'enrollment_count' => 12, 'rating_avg' => 4.5]);
        $this->makeCourse($instructor, ['name' => 'Pending Course', 'status' => 'submitted', 'published_at' => null]);

        Enrollment::query()->create([
            'user_id' => $student->id,
            'course_id' => $course->getKey(),
            'source' => Enrollment::SOURCE_ORDER,
            'status' => Enrollment::STATUS_ACTIVE,
            'granted_at' => now()->subDay(),
        ]);

        $order = $this->makeOrder($student, $instructor, $course);
        $this->makeRefund($order, ['status' => Refund::STATUS_COMPLETED, 'base_amount' => 1000]);
        $this->makeRefund($order, ['status' => Refund::STATUS_REQUESTED, 'base_amount' => 2000]);

        $this->makePayout($instructor, ['amount' => 5000, 'status' => 'requested']);

        $response = $this->get(route('admin.lms.dashboard', ['period' => '30d']))->assertOk();

        $metrics = $response->viewData('metrics');

        $this->assertSame(4, $metrics['total_users']);
        $this->assertSame(1, $metrics['new_students']);
        $this->assertSame(1, $metrics['new_instructors']);
        $this->assertSame(1, $metrics['approved_instructors']);
        $this->assertSame(1, $metrics['active_courses']);
        $this->assertSame(1, $metrics['orders_count']);
        $this->assertSame(9000, $metrics['gross_revenue']);
        $this->assertSame(1800, $metrics['platform_revenue']);
        $this->assertSame(7200, $metrics['instructor_earnings']);
        $this->assertSame(5000, $metrics['pending_payouts_amount']);
        $this->assertSame(1, $metrics['pending_payouts_count']);
        $this->assertSame(1, $metrics['pending_refunds_count']);
        $this->assertSame(2000, $metrics['pending_refunds_amount']);
        $this->assertSame(1, $metrics['pending_instructor_applications']);
        $this->assertSame(1, $metrics['courses_awaiting_review']);
        $this->assertEquals(100.0, $metrics['refund_rate']);
        $this->assertEquals(25.0, $metrics['conversion_rate']);

        $summary = $response->viewData('summary');

        $this->assertCount(2, $summary['top_courses']);
        $this->assertSame('Dashboard Course', $summary['top_courses'][0]['name']);
        $this->assertSame(9000, $summary['top_courses'][0]['revenue']);
        $this->assertSame(1, $summary['queues']['instructors']['count']);
        $this->assertSame(1, $summary['queues']['courses']['count']);
        $this->assertSame(1, $summary['queues']['refunds']['count']);
        $this->assertSame(1, $summary['queues']['payouts']['count']);
        $this->assertSame(admin_url('/lms/instructors'), $summary['queues']['instructors']['url']);

        $response->assertSee('Dashboard Course');
        $response->assertSee('Student One');
        $response->assertSee('Instructor One');
    }

    public function test_dashboard_period_all_includes_older_records(): void
    {
        $this->actingAs($this->admin(), 'web');

        $student = $this->user();
        $instructor = $this->user();
        $this->makeProfile($instructor);
        $course = $this->makeCourse($instructor);

        $order = $this->makeOrder($student, $instructor, $course);
        $order->timestamps = false;
        $order->forceFill(['created_at' => now()->subDays(120), 'paid_at' => now()->subDays(120)])->save();

        $recent = $this->get(route('admin.lms.dashboard', ['period' => '30d']))->assertOk();
        $this->assertSame(0, $recent->viewData('metrics')['orders_count']);

        $all = $this->get(route('admin.lms.dashboard', ['period' => 'all']))->assertOk();
        $this->assertSame(1, $all->viewData('metrics')['orders_count']);
        $this->assertSame(10000, $all->viewData('metrics')['gross_revenue']);

        $this->assertSame('Course', Str::before($all->viewData('summary')['top_courses'][0]['name'], ' '));
    }
}
