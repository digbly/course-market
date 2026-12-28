<?php

namespace Modules\Lms\Enums;

enum Permission: string
{
    case DashboardView = 'lms.dashboard.view';

    case RolesView = 'lms.roles.view';
    case RolesUpdate = 'lms.roles.update';

    case InstructorsView = 'lms.instructors.view';
    case InstructorsUpdate = 'lms.instructors.update';

    case CoursesView = 'lms.courses.view';
    case CoursesUpdate = 'lms.courses.update';
    case CoursesDelete = 'lms.courses.delete';

    case CategoriesView = 'lms.categories.view';
    case CategoriesCreate = 'lms.categories.create';
    case CategoriesUpdate = 'lms.categories.update';
    case CategoriesDelete = 'lms.categories.delete';

    case MediaView = 'lms.media.view';
    case MediaDelete = 'lms.media.delete';

    case OrdersView = 'lms.orders.view';
    case OrdersUpdate = 'lms.orders.update';

    case PaymentsView = 'lms.payments.view';

    case PaymentMethodsView = 'lms.payment-methods.view';
    case PaymentMethodsCreate = 'lms.payment-methods.create';
    case PaymentMethodsUpdate = 'lms.payment-methods.update';
    case PaymentMethodsDelete = 'lms.payment-methods.delete';

    case RefundsView = 'lms.refunds.view';
    case RefundsUpdate = 'lms.refunds.update';

    case CommissionsView = 'lms.commissions.view';
    case CommissionsUpdate = 'lms.commissions.update';

    case WalletsView = 'lms.wallets.view';

    case PayoutsView = 'lms.payouts.view';
    case PayoutsUpdate = 'lms.payouts.update';

    case CouponsView = 'lms.coupons.view';
    case CouponsCreate = 'lms.coupons.create';
    case CouponsUpdate = 'lms.coupons.update';
    case CouponsDelete = 'lms.coupons.delete';

    case PromotionsView = 'lms.promotions.view';
    case PromotionsCreate = 'lms.promotions.create';
    case PromotionsUpdate = 'lms.promotions.update';
    case PromotionsDelete = 'lms.promotions.delete';

    case BundlesView = 'lms.bundles.view';
    case BundlesCreate = 'lms.bundles.create';
    case BundlesUpdate = 'lms.bundles.update';
    case BundlesDelete = 'lms.bundles.delete';

    case AffiliatesView = 'lms.affiliates.view';
    case AffiliatesUpdate = 'lms.affiliates.update';

    case SubscriptionPlansView = 'lms.subscription-plans.view';
    case SubscriptionPlansCreate = 'lms.subscription-plans.create';
    case SubscriptionPlansUpdate = 'lms.subscription-plans.update';
    case SubscriptionPlansDelete = 'lms.subscription-plans.delete';

    case SubscriptionsView = 'lms.subscriptions.view';
    case SubscriptionsUpdate = 'lms.subscriptions.update';

    case ReviewsView = 'lms.reviews.view';
    case ReviewsUpdate = 'lms.reviews.update';

    case DiscussionsView = 'lms.discussions.view';
    case DiscussionsUpdate = 'lms.discussions.update';

    case CertificatesView = 'lms.certificates.view';
    case CertificatesCreate = 'lms.certificates.create';
    case CertificatesUpdate = 'lms.certificates.update';
    case CertificatesDelete = 'lms.certificates.delete';

    case NotificationsView = 'lms.notifications.view';
    case NotificationsCreate = 'lms.notifications.create';

    case ReportsView = 'lms.reports.view';

    case SettingsUpdate = 'lms.settings.update';

    case AuditLogsView = 'lms.audit-logs.view';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
