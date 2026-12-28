<?php

namespace Modules\Lms\Tests\Feature\Admin;

class AdminAccessTest extends TestCase
{
    public function test_super_admin_can_access_dashboard_reports_settings_and_audit_logs(): void
    {
        $this->actingAs($this->admin(), 'web');

        $this->get(route('admin.lms.dashboard'))->assertOk()->assertSee('LMS Dashboard');
        $this->get(route('admin.lms.reports.index'))->assertOk()->assertSee('LMS Reports');
        $this->get(route('admin.lms.reports.export', ['format' => 'csv']))->assertOk();
        $this->get(route('admin.lms.settings.edit'))->assertOk()->assertSee('LMS Settings');
        $this->get(route('admin.lms.audit-logs.index'))->assertOk()->assertSee('LMS Audit Logs');
    }

    public function test_non_permitted_user_is_forbidden_from_admin_pages(): void
    {
        $this->actingAs($this->user(), 'web');

        $this->get(route('admin.lms.dashboard'))->assertForbidden();
        $this->get(route('admin.lms.reports.index'))->assertForbidden();
        $this->get(route('admin.lms.reports.export'))->assertForbidden();
        $this->get(route('admin.lms.settings.edit'))->assertForbidden();
        $this->put(route('admin.lms.settings.update'), [])->assertForbidden();
        $this->post(route('admin.lms.currencies.store'), [])->assertForbidden();
        $this->put(route('admin.lms.currencies.update', 'VND'), [])->assertForbidden();
        $this->delete(route('admin.lms.currencies.destroy', 'VND'))->assertForbidden();
        $this->get(route('admin.lms.audit-logs.index'))->assertForbidden();
    }
}
