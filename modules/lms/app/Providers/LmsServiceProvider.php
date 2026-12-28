<?php

namespace Modules\Lms\Providers;

use Digbly\Core\Contracts\Sitemap;
use Digbly\Core\Facades\AdminTranslation;
use Digbly\Core\Facades\Menu;
use Digbly\Core\Facades\Setting;
use Digbly\Core\Support\MenuRepository;
use Digbly\Core\Support\PermissionRegistry;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Support\Facades\Schema;
use Modules\Lms\Console\LiveRemindCommand;
use Modules\Lms\Console\ProcessSubscriptions;
use Modules\Lms\Console\ReleasePendingFunds;
use Modules\Lms\Contracts\EnrollmentAccess;
use Modules\Lms\Contracts\WalletLedger;
use Modules\Lms\Enums\Permission;
use Modules\Lms\Models\BundleTranslation;
use Modules\Lms\Models\CourseTranslation;
use Modules\Lms\Models\InstructorProfile;
use Modules\Lms\Models\LoginHistory;
use Modules\Lms\Payments\Gateways\PayPal;
use Modules\Lms\Payments\Gateways\Stripe;
use Modules\Lms\Payments\PaymentManager;
use Modules\Lms\Services\AuditLogger;
use Modules\Lms\Services\EnrollmentService;
use Modules\Lms\Services\NotificationService;
use Modules\Lms\Services\WalletService;
use Nwidart\Modules\Support\ModuleServiceProvider;

class LmsServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Lms';

    protected string $nameLower = 'lms';

    /** @var list<string> */
    protected array $commands = [
        ProcessSubscriptions::class,
        ReleasePendingFunds::class,
        LiveRemindCommand::class,
    ];

    /** @var list<class-string> */
    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];

    public function register(): void
    {
        parent::register();

        $this->app->singleton(NotificationService::class);
        $this->app->singleton(AuditLogger::class);
        $this->app->singleton(EnrollmentAccess::class, EnrollmentService::class);
        $this->app->singleton(WalletLedger::class, WalletService::class);

        $this->app->singleton(PaymentManager::class, function ($app) {
            $manager = new PaymentManager;

            foreach ([Stripe::class, PayPal::class] as $gateway) {
                $manager->register($app->make($gateway));
            }

            return $manager;
        });
    }

    public function boot(): void
    {
        parent::boot();

        $this->app->make(PermissionRegistry::class)->register(Permission::values());

        AdminTranslation::make('lms', fn (): array => [
            'path' => module_path($this->name, 'resources/lang'),
        ]);

        $this->registerSettings();
        $this->registerNavigation();
        $this->registerSitemaps();
        $this->registerAuthHooks();

        $handler = $this->app->make(ExceptionHandler::class);

        if (method_exists($handler, 'dontFlash')) {
            $handler->dontFlash(['config.secret', 'config.webhook_secret', 'payment_details', 'password']);
        }
    }

    protected function configureSchedules(Schedule $schedule): void
    {
        $schedule->command(ProcessSubscriptions::class)->everyFiveMinutes()->withoutOverlapping();
        $schedule->command(ReleasePendingFunds::class)->hourly()->withoutOverlapping();
        $schedule->command(LiveRemindCommand::class)->everyFiveMinutes()->withoutOverlapping();
    }

    protected function registerSettings(): void
    {
        $defaults = [
            'lms_base_currency' => (string) config('lms.currency', 'USD'),
            'lms_commission_rate' => (string) config('lms.commission.rate', 20),
            'lms_commission_fixed' => (string) config('lms.commission.fixed', 0),
            'lms_payout_hold_days' => (string) config('lms.commission.payout_hold_days', 7),
            'lms_min_payout_amount' => (string) config('lms.commission.min_payout', 5000),
            'lms_refund_window_days' => (string) config('lms.commission.refund_window_days', 30),
            'lms_refund_policy_text' => '',
            'lms_affiliate_commission_rate' => (string) config('lms.commission.affiliate_rate', 10),
            'lms_affiliate_cookie_days' => (string) config('lms.commission.affiliate_cookie_days', 30),
            'lms_affiliate_auto_approve' => '0',
            'lms_instructor_auto_approve' => '0',
            'lms_review_require_completion' => '0',
            'lms_subscription_grace_days' => '3',
        ];

        foreach ($defaults as $key => $default) {
            Setting::make($key)->default($default)->disableShowApi()->add();
        }
    }

    protected function registerSitemaps(): void
    {
        $sitemap = $this->app->make(Sitemap::class);

        $sitemap->register('lms-courses', CourseTranslation::class);
        $sitemap->register('lms-bundles', BundleTranslation::class);
        $sitemap->register('lms-instructors', InstructorProfile::class);
    }

    protected function registerAuthHooks(): void
    {
        add_action('auth.login', function ($user): void {
            try {
                if (! Schema::hasTable('lms_login_histories') || ! is_object($user)) {
                    return;
                }

                $request = app()->bound('request') ? request() : null;
                $ip = $request?->ip();
                $agent = $request?->userAgent();

                $knownDevice = LoginHistory::query()
                    ->where('user_id', $user->getKey())
                    ->where(fn ($query) => $query->where('user_agent', $agent)->orWhere('ip', $ip))
                    ->exists();

                LoginHistory::query()->create([
                    'user_id' => $user->getKey(),
                    'ip' => $ip,
                    'user_agent' => $agent !== null ? mb_substr($agent, 0, 500) : null,
                    'logged_in_at' => now(),
                ]);

                $hasHistory = LoginHistory::query()
                    ->where('user_id', $user->getKey())
                    ->whereKeyNot(LoginHistory::query()->latest('logged_in_at')->value('id'))
                    ->exists();

                if ($hasHistory && ! $knownDevice) {
                    app(NotificationService::class)->send(
                        (string) $user->getKey(),
                        'security.login_alert',
                        ['device' => $agent ?: (string) ($ip ?: 'unknown device')],
                        null,
                        null,
                        null,
                        false
                    );
                }
            } catch (\Throwable $exception) {
                report($exception);
            }
        });

        add_action('auth.logout', function ($user): void {
            try {
                if (! Schema::hasTable('lms_login_histories') || ! is_object($user)) {
                    return;
                }

                LoginHistory::query()
                    ->where('user_id', $user->getKey())
                    ->whereNull('logged_out_at')
                    ->orderByDesc('logged_in_at')
                    ->limit(1)
                    ->update(['logged_out_at' => now()]);
            } catch (\Throwable $exception) {
                report($exception);
            }
        });
    }

    protected function registerNavigation(): void
    {
        $position = MenuRepository::POSITION_ADMIN;

        Menu::make('lms', fn () => [
            'label' => __('lms.nav.group'),
            'icon' => 'book-open',
            'position' => $position,
            'priority' => 20,
        ]);

        $items = [
            ['dashboard', 'layout-dashboard', Permission::DashboardView, 10],
            ['roles', 'user-plus', Permission::RolesView, 15],
            ['instructors', 'user-round', Permission::InstructorsView, 20],
            ['courses', 'book-open', Permission::CoursesView, 30],
            ['categories', 'folder-tree', Permission::CategoriesView, 40],
            ['media', 'images', Permission::MediaView, 50],
            ['orders', 'file-text', Permission::OrdersView, 60],
            ['payments', 'key-round', Permission::PaymentsView, 70],
            ['payment-methods', 'key-round', Permission::PaymentMethodsView, 80],
            ['refunds', 'rotate-ccw', Permission::RefundsView, 90],
            ['commissions', 'layers', Permission::CommissionsView, 100],
            ['wallets', 'layers', Permission::WalletsView, 110],
            ['payouts', 'send', Permission::PayoutsView, 120],
            ['coupons', 'copy', Permission::CouponsView, 130],
            ['promotions', 'sparkles', Permission::PromotionsView, 140],
            ['bundles', 'layers', Permission::BundlesView, 150],
            ['affiliates', 'share-2', Permission::AffiliatesView, 160],
            ['subscription-plans', 'book-open', Permission::SubscriptionPlansView, 170],
            ['subscriptions', 'refresh-cw', Permission::SubscriptionsView, 180],
            ['reviews', 'message-square', Permission::ReviewsView, 190],
            ['discussions', 'message-square', Permission::DiscussionsView, 200],
            ['certificates', 'badge-check', Permission::CertificatesView, 210],
            ['notifications', 'mail', Permission::NotificationsView, 220],
            ['reports', 'activity', Permission::ReportsView, 230],
            ['settings', 'settings', Permission::SettingsUpdate, 240],
            ['audit-logs', 'shield-alert', Permission::AuditLogsView, 250],
        ];

        foreach ($items as [$key, $icon, $permission, $priority]) {
            Menu::make("lms-{$key}", fn () => [
                'label' => __("lms.nav.{$key}"),
                'to' => "/lms/{$key}",
                'icon' => $icon,
                'permission' => $permission->value,
                'parent' => 'lms',
                'position' => $position,
                'priority' => $priority,
            ]);
        }
    }
}
