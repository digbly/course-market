<?php

namespace Modules\Lms\Tests\Feature\Admin;

use Modules\Lms\Models\AuditLog;
use Modules\Lms\Services\AuditLogger;

class AdminAuditLogsTest extends TestCase
{
    public function test_audit_log_page_lists_and_filters_entries(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin, 'web');
        $other = $this->user(['name' => 'Other Actor', 'email' => 'other-actor@example.com']);

        $logger = app(AuditLogger::class);
        $logger->log('settings.update', null, 'Settings changed by admin', ['changed' => ['lms_commission_rate']], $admin->id);
        $logger->log('currency.create', null, 'Currency added by other', ['code' => 'VND'], $other->id);

        $this->assertSame(2, AuditLog::query()->count());

        $all = $this->get(route('admin.lms.audit-logs.index'))->assertOk();
        $all->assertSee('Settings changed by admin');
        $all->assertSee('Currency added by other');
        $this->assertSame(2, $all->viewData('logs')->total());

        $byAction = $this->get(route('admin.lms.audit-logs.index', ['action' => 'settings.update']))->assertOk();
        $this->assertSame(1, $byAction->viewData('logs')->total());
        $byAction->assertSee('Settings changed by admin');
        $byAction->assertDontSee('Currency added by other');

        $byUser = $this->get(route('admin.lms.audit-logs.index', ['user' => 'other-actor@example.com']))->assertOk();
        $this->assertSame(1, $byUser->viewData('logs')->total());
        $byUser->assertSee('Currency added by other');
        $byUser->assertDontSee('Settings changed by admin');

        $future = $this->get(route('admin.lms.audit-logs.index', ['from' => now()->addDays(2)->format('Y-m-d')]))->assertOk();
        $this->assertSame(0, $future->viewData('logs')->total());
        $future->assertSee('No audit entries match these filters.');

        $past = $this->get(route('admin.lms.audit-logs.index', ['to' => now()->subDays(2)->format('Y-m-d')]))->assertOk();
        $this->assertSame(0, $past->viewData('logs')->total());

        $today = $this->get(route('admin.lms.audit-logs.index', [
            'from' => now()->format('Y-m-d'),
            'to' => now()->format('Y-m-d'),
        ]))->assertOk();
        $this->assertSame(2, $today->viewData('logs')->total());
    }
}
