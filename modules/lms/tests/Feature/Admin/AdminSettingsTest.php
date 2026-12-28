<?php

namespace Modules\Lms\Tests\Feature\Admin;

use Digbly\Core\Facades\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Lms\Models\AuditLog;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\Currency;
use Modules\Lms\Support\Currency as CurrencySupport;

class AdminSettingsTest extends TestCase
{
    /**
     * @return array<string, string>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'lms_base_currency' => 'USD',
            'lms_commission_rate' => '25.5',
            'lms_commission_fixed' => '2.50',
            'lms_payout_hold_days' => '10',
            'lms_min_payout_amount' => '75.00',
            'lms_refund_window_days' => '45',
            'lms_refund_policy_text' => '<p>Refunds within 45 days.</p>',
            'lms_affiliate_commission_rate' => '12',
            'lms_affiliate_cookie_days' => '60',
            'lms_affiliate_auto_approve' => '1',
            'lms_instructor_auto_approve' => '1',
            'lms_review_require_completion' => '1',
            'lms_subscription_grace_days' => '7',
        ], $overrides);
    }

    public function test_settings_page_renders_general_fields_and_supported_currencies(): void
    {
        $this->actingAs($this->admin(), 'web');

        $response = $this->get(route('admin.lms.settings.edit'))->assertOk();

        $response->assertSee('lms_commission_rate', false);
        $response->assertSee('lms_base_currency', false);
        $response->assertSee('lms_refund_policy_text', false);
        $response->assertSee('VND');
        $response->assertSee('USD');
        $response->assertSee('currency-create', false);
    }

    public function test_settings_update_writes_values_and_creates_audit_log(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin, 'web');

        $response = $this->put(route('admin.lms.settings.update'), $this->payload());

        $response->assertRedirect(route('admin.lms.settings.edit'));
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success');

        $this->assertSame('25.5', Setting::get('lms_commission_rate'));
        $this->assertSame('250', Setting::get('lms_commission_fixed'));
        $this->assertSame('10', Setting::get('lms_payout_hold_days'));
        $this->assertSame('7500', Setting::get('lms_min_payout_amount'));
        $this->assertSame('45', Setting::get('lms_refund_window_days'));
        $this->assertSame('<p>Refunds within 45 days.</p>', Setting::get('lms_refund_policy_text'));
        $this->assertSame('12', Setting::get('lms_affiliate_commission_rate'));
        $this->assertSame('60', Setting::get('lms_affiliate_cookie_days'));
        $this->assertSame('1', Setting::get('lms_affiliate_auto_approve'));
        $this->assertSame('1', Setting::get('lms_instructor_auto_approve'));
        $this->assertSame('1', Setting::get('lms_review_require_completion'));
        $this->assertSame('7', Setting::get('lms_subscription_grace_days'));

        $log = AuditLog::query()->where('action', 'settings.update')->first();
        $this->assertNotNull($log);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertContains('lms_commission_rate', $log->properties['changed'] ?? []);
    }

    public function test_settings_update_validates_ranges_and_amounts(): void
    {
        $this->actingAs($this->admin(), 'web');

        $this->put(route('admin.lms.settings.update'), $this->payload([
            'lms_commission_rate' => '150',
            'lms_affiliate_commission_rate' => '-5',
            'lms_payout_hold_days' => '-1',
            'lms_commission_fixed' => 'abc',
            'lms_refund_window_days' => '-3',
            'lms_subscription_grace_days' => '500',
        ]))->assertSessionHasErrors([
            'lms_commission_rate',
            'lms_affiliate_commission_rate',
            'lms_payout_hold_days',
            'lms_commission_fixed',
            'lms_refund_window_days',
            'lms_subscription_grace_days',
        ]);

        $this->assertNotSame('150', Setting::get('lms_commission_rate'));
    }

    public function test_base_currency_is_locked_when_domain_data_exists(): void
    {
        $this->actingAs($this->admin(), 'web');
        $instructor = $this->user();

        Course::query()->create([
            'instructor_id' => $instructor->id,
            'status' => Course::STATUS_DRAFT,
            'level' => Course::LEVEL_ALL,
            'language' => 'en',
            'price' => 0,
        ]);

        $this->put(route('admin.lms.settings.update'), $this->payload(['lms_base_currency' => 'EUR']))
            ->assertSessionHasErrors('lms_base_currency');

        $this->assertSame('USD', CurrencySupport::base());
        $this->assertNotSame('EUR', Setting::get('lms_base_currency'));
    }

    public function test_base_currency_can_change_when_no_data_exists_and_clears_rates(): void
    {
        $this->actingAs($this->admin(), 'web');

        Currency::query()->create([
            'code' => 'VND',
            'name' => 'Vietnamese Dong',
            'symbol' => '₫',
            'decimals' => 0,
            'rate' => '25000',
            'is_active' => true,
        ]);

        $this->put(route('admin.lms.settings.update'), $this->payload(['lms_base_currency' => 'EUR']))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.lms.settings.edit'));

        $this->assertSame('EUR', CurrencySupport::base());
        $this->assertSame(0, DB::table('lms_currencies')->count());
        $this->assertTrue(AuditLog::query()->where('action', 'settings.update')->exists());
    }

    public function test_currency_can_be_created_updated_and_deleted(): void
    {
        $this->actingAs($this->admin(), 'web');

        $this->post(route('admin.lms.currencies.store'), [
            'code' => 'vnd',
            'name' => 'Vietnamese Dong',
            'symbol' => '₫',
            'decimals' => '0',
            'rate' => '25000',
            'is_active' => '1',
        ])->assertRedirect(route('admin.lms.settings.edit'))->assertSessionHasNoErrors();

        $currency = Currency::query()->find('VND');
        $this->assertNotNull($currency);
        $this->assertSame('Vietnamese Dong', $currency->name);
        $this->assertSame('₫', $currency->symbol);
        $this->assertSame(0, $currency->decimals);
        $this->assertTrue($currency->is_active);
        $this->assertEquals(25000.0, (float) $currency->rate);
        $this->assertTrue(AuditLog::query()->where('action', 'currency.create')->exists());

        $this->put(route('admin.lms.currencies.update', 'VND'), [
            'name' => 'Dong',
            'symbol' => 'VND',
            'decimals' => '0',
            'rate' => '26000.5',
            'is_active' => '1',
        ])->assertRedirect(route('admin.lms.settings.edit'))->assertSessionHasNoErrors();

        $currency->refresh();
        $this->assertSame('Dong', $currency->name);
        $this->assertEquals(26000.5, (float) $currency->rate);
        $this->assertTrue(AuditLog::query()->where('action', 'currency.update')->exists());

        $this->delete(route('admin.lms.currencies.destroy', 'VND'))
            ->assertRedirect(route('admin.lms.settings.edit'))
            ->assertSessionHas('success');

        $this->assertNull(Currency::query()->find('VND'));
        $this->assertTrue(AuditLog::query()->where('action', 'currency.delete')->exists());
    }

    public function test_currency_validation_rejects_invalid_codes_duplicates_rates_and_base(): void
    {
        $this->actingAs($this->admin(), 'web');

        $base = [
            'name' => 'Test Currency',
            'symbol' => 'T',
            'decimals' => '2',
            'rate' => '2.5',
            'is_active' => '1',
        ];

        $this->post(route('admin.lms.currencies.store'), array_merge($base, ['code' => 'US']))
            ->assertSessionHasErrors('code');

        $this->post(route('admin.lms.currencies.store'), array_merge($base, ['code' => 'USD']))
            ->assertSessionHasErrors('code');

        $this->post(route('admin.lms.currencies.store'), array_merge($base, ['code' => 'ABC', 'rate' => '']))
            ->assertSessionHasErrors('rate');

        $this->post(route('admin.lms.currencies.store'), array_merge($base, ['code' => 'ABC', 'rate' => '-1']))
            ->assertSessionHasErrors('rate');

        $this->post(route('admin.lms.currencies.store'), array_merge($base, ['code' => 'ABC', 'name' => '']))
            ->assertSessionHasErrors('name');

        $this->assertNull(Currency::query()->find('ABC'));

        Currency::query()->create([
            'code' => 'VND',
            'name' => 'Vietnamese Dong',
            'symbol' => '₫',
            'decimals' => 0,
            'rate' => '25000',
            'is_active' => true,
        ]);

        $this->post(route('admin.lms.currencies.store'), array_merge($base, ['code' => 'VND']))
            ->assertSessionHasErrors('code');

        $this->put(route('admin.lms.currencies.update', 'VND'), [
            'name' => 'Dong',
            'symbol' => '₫',
            'decimals' => '0',
            'rate' => '',
            'is_active' => '1',
        ])->assertSessionHasErrors('rate');

        $this->put(route('admin.lms.currencies.update', 'VND'), [
            'name' => 'Dong',
            'symbol' => '₫',
            'decimals' => '0',
            'rate' => '1e5',
            'is_active' => '1',
        ])->assertSessionHasErrors('rate');

        $this->put(route('admin.lms.currencies.update', 'USD'), [
            'name' => 'US Dollar',
            'symbol' => '$',
            'decimals' => '2',
            'rate' => '1',
            'is_active' => '1',
        ])->assertSessionHasErrors('code');
    }

    public function test_builtin_currency_metadata_can_be_overridden_by_custom_row(): void
    {
        $this->actingAs($this->admin(), 'web');

        $this->post(route('admin.lms.currencies.store'), [
            'code' => 'EUR',
            'name' => 'Euro Custom',
            'symbol' => 'EUR',
            'decimals' => '2',
            'rate' => '1.1',
            'is_active' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('lms_currencies', ['code' => 'EUR', 'name' => 'Euro Custom', 'is_active' => 1]);
        $this->assertSame('Euro Custom', CurrencySupport::supported()['EUR']['name'] ?? null);
        $this->assertNotNull(CurrencySupport::rate('EUR'));
        $this->assertTrue(CurrencySupport::isActive('EUR'));
    }

    public function test_currency_in_use_or_base_currency_cannot_be_deleted(): void
    {
        $this->actingAs($this->admin(), 'web');

        $student = $this->user();
        $instructor = $this->user();

        Currency::query()->create([
            'code' => 'VND',
            'name' => 'Vietnamese Dong',
            'symbol' => '₫',
            'decimals' => 0,
            'rate' => '25000',
            'is_active' => true,
        ]);

        $this->makeOrder($student, $instructor, null, ['currency' => 'VND']);

        $this->delete(route('admin.lms.currencies.destroy', 'VND'))
            ->assertRedirect(route('admin.lms.settings.edit'))
            ->assertSessionHas('error');

        $this->assertNotNull(Currency::query()->find('VND'));

        $this->delete(route('admin.lms.currencies.destroy', 'USD'))
            ->assertRedirect(route('admin.lms.settings.edit'))
            ->assertSessionHas('error');

        $this->assertFalse(AuditLog::query()->where('action', 'currency.delete')->exists());
    }

    public function test_unknown_currency_update_redirects_with_error(): void
    {
        $this->actingAs($this->admin(), 'web');

        $this->put(route('admin.lms.currencies.update', (string) Str::upper(Str::random(3))), [
            'name' => 'Missing',
            'symbol' => 'M',
            'decimals' => '2',
            'rate' => '1.5',
            'is_active' => '1',
        ])->assertRedirect(route('admin.lms.settings.edit'))->assertSessionHas('error');
    }
}
