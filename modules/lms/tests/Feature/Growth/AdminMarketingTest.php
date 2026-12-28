<?php

namespace Modules\Lms\Tests\Feature\Growth;

use Modules\Lms\Models\Affiliate;
use Modules\Lms\Models\Bundle;
use Modules\Lms\Models\Coupon;
use Modules\Lms\Models\OrderItem;
use Modules\Lms\Models\Payment;
use Modules\Lms\Models\Promotion;
use Modules\Lms\Models\Subscription;
use Modules\Lms\Models\SubscriptionPlan;

class AdminMarketingTest extends GrowthTestCase
{
    public function test_admin_marketing_pages_render(): void
    {
        $this->actingAs($this->makeAdmin(), 'web');

        $course = $this->makeCourse('Blade Course');
        $category = $this->makeCategory('Blade Category');

        $coupon = Coupon::query()->create([
            'code' => 'PAGE10',
            'type' => Coupon::TYPE_PERCENT,
            'value' => 10,
            'applies_to' => Coupon::APPLIES_TO_ALL,
            'discount_bearer' => Coupon::BEARER_PLATFORM,
        ]);
        $coupon->courses()->sync([$course->getKey()]);

        $promotion = Promotion::query()->create([
            'name' => 'Page Promo',
            'slug' => 'page-promo',
            'type' => Promotion::TYPE_PERCENT,
            'value' => 15,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
            'is_active' => true,
            'applies_to' => Promotion::APPLIES_TO_ALL,
            'priority' => 1,
        ]);

        $bundle = $this->makeBundle([], 'Page Bundle');
        $bundle->courses()->sync([$course->getKey()]);

        $plan = $this->makePlan([], 'Page Plan');
        $plan->courses()->sync([$course->getKey()]);

        $affiliateUser = $this->makeUser(['name' => 'Aff User', 'email' => 'aff@example.test']);
        $affiliate = $this->makeAffiliate($affiliateUser, Affiliate::STATUS_PENDING);

        $student = $this->makeUser(['name' => 'Sub Student', 'email' => 'sub@example.test']);
        $subscription = $this->makeSubscription($student, $plan);

        Payment::query()->create([
            'subscription_id' => $subscription->getKey(),
            'user_id' => $student->getKey(),
            'gateway' => 'stripe',
            'reference' => 'pay_page_1',
            'amount' => 2000,
            'currency' => 'USD',
            'status' => Payment::STATUS_SUCCEEDED,
        ]);

        $this->get(route('admin.lms.coupons.index'))->assertOk()->assertSee('PAGE10');
        $this->get(route('admin.lms.coupons.create'))->assertOk()->assertSee('Blade Course');
        $this->get(route('admin.lms.coupons.edit', $coupon))->assertOk();

        $this->get(route('admin.lms.promotions.index'))->assertOk()->assertSee('Page Promo');
        $this->get(route('admin.lms.promotions.create'))->assertOk();
        $this->get(route('admin.lms.promotions.edit', $promotion))->assertOk();

        $this->get(route('admin.lms.bundles.index'))->assertOk()->assertSee('Page Bundle');
        $this->get(route('admin.lms.bundles.create'))->assertOk()->assertSee('Blade Course');
        $this->get(route('admin.lms.bundles.edit', $bundle))->assertOk()->assertSee('Page Bundle');

        $this->get(route('admin.lms.subscription-plans.index'))->assertOk()->assertSee('Page Plan');
        $this->get(route('admin.lms.subscription-plans.create'))->assertOk();
        $this->get(route('admin.lms.subscription-plans.edit', $plan))->assertOk()->assertSee('Page Plan');

        $this->get(route('admin.lms.affiliates.index'))->assertOk()->assertSee('aff@example.test')->assertSee($affiliate->referral_code);

        $this->get(route('admin.lms.subscriptions.index'))->assertOk()->assertSee('sub@example.test')->assertSee('Page Plan');
        $this->get(route('admin.lms.subscriptions.show', $subscription))->assertOk()->assertSee('stripe');
    }

    public function test_coupon_crud_scoping_validation_and_delete_protection(): void
    {
        $admin = $this->makeAdmin();
        $this->actingAs($admin, 'web');

        $course = $this->makeCourse('Scope Course');
        $category = $this->makeCategory('Scope Category');

        $this->post(route('admin.lms.coupons.store'), [
            'code' => 'save10',
            'type' => 'percent',
            'value' => '15',
            'min_subtotal' => '10',
            'max_discount' => '50',
            'usage_limit' => 100,
            'per_user_limit' => 2,
            'starts_at' => now()->format('Y-m-d H:i:s'),
            'expires_at' => now()->addDays(10)->format('Y-m-d H:i:s'),
            'is_active' => '1',
            'applies_to' => 'courses',
            'discount_bearer' => 'platform',
            'first_order_only' => '1',
            'courses' => [$course->getKey()],
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.lms.coupons.index'));

        $coupon = Coupon::query()->sole();

        $this->assertSame('SAVE10', $coupon->code);
        $this->assertSame(Coupon::TYPE_PERCENT, $coupon->type);
        $this->assertSame(15, $coupon->value);
        $this->assertSame(1000, $coupon->min_subtotal);
        $this->assertSame(5000, $coupon->max_discount);
        $this->assertSame(100, $coupon->usage_limit);
        $this->assertSame(2, $coupon->per_user_limit);
        $this->assertTrue($coupon->is_active);
        $this->assertTrue($coupon->first_order_only);
        $this->assertSame(Coupon::APPLIES_TO_COURSES, $coupon->applies_to);
        $this->assertSame((string) $admin->getKey(), (string) $coupon->created_by);
        $this->assertDatabaseHas('lms_coupon_courses', ['coupon_id' => $coupon->getKey(), 'course_id' => $course->getKey()]);
        $this->assertDatabaseHas('lms_audit_logs', ['action' => 'coupon.created']);

        $this->put(route('admin.lms.coupons.update', $coupon), [
            'code' => 'save20',
            'type' => 'fixed',
            'value' => '25.50',
            'min_subtotal' => '',
            'max_discount' => '',
            'usage_limit' => '',
            'per_user_limit' => '',
            'starts_at' => '',
            'expires_at' => '',
            'is_active' => '0',
            'applies_to' => 'categories',
            'discount_bearer' => 'instructor',
            'first_order_only' => '0',
            'courses' => [],
            'categories' => [$category->getKey()],
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.lms.coupons.index'));

        $coupon->refresh();
        $this->assertSame('SAVE20', $coupon->code);
        $this->assertSame(Coupon::TYPE_FIXED, $coupon->type);
        $this->assertSame(2550, $coupon->value);
        $this->assertSame(0, $coupon->min_subtotal);
        $this->assertNull($coupon->max_discount);
        $this->assertFalse($coupon->is_active);
        $this->assertSame(Coupon::APPLIES_TO_CATEGORIES, $coupon->applies_to);
        $this->assertSame(Coupon::BEARER_INSTRUCTOR, $coupon->discount_bearer);
        $this->assertFalse($coupon->first_order_only);
        $this->assertDatabaseMissing('lms_coupon_courses', ['coupon_id' => $coupon->getKey()]);
        $this->assertDatabaseHas('lms_coupon_categories', ['coupon_id' => $coupon->getKey(), 'category_id' => $category->getKey()]);
        $this->assertDatabaseHas('lms_audit_logs', ['action' => 'coupon.updated']);

        $this->post(route('admin.lms.coupons.store'), [
            'code' => 'BADPCT',
            'type' => 'percent',
            'value' => '101',
            'applies_to' => 'all',
            'discount_bearer' => 'platform',
        ])->assertSessionHasErrors('value');

        $this->post(route('admin.lms.coupons.store'), [
            'code' => 'BADFIXED',
            'type' => 'fixed',
            'value' => '0',
            'applies_to' => 'all',
            'discount_bearer' => 'platform',
        ])->assertSessionHasErrors('value');

        $this->post(route('admin.lms.coupons.store'), [
            'code' => 'SAVE20',
            'type' => 'fixed',
            'value' => '10',
            'applies_to' => 'all',
            'discount_bearer' => 'platform',
        ])->assertSessionHasErrors('code');

        $order = $this->makeOrder($this->makeUser(), [[
            'item_type' => OrderItem::TYPE_COURSE,
            'item_id' => $course->getKey(),
            'price' => 1000,
        ]], ['coupon_id' => $coupon->getKey()]);

        $this->delete(route('admin.lms.coupons.destroy', $coupon))->assertSessionHas('error');
        $this->assertDatabaseHas('lms_coupons', ['id' => $coupon->getKey()]);

        $unused = Coupon::query()->create([
            'code' => 'UNUSED10',
            'type' => Coupon::TYPE_PERCENT,
            'value' => 10,
            'applies_to' => Coupon::APPLIES_TO_ALL,
            'discount_bearer' => Coupon::BEARER_PLATFORM,
        ]);

        $this->delete(route('admin.lms.coupons.destroy', $unused))->assertRedirect(route('admin.lms.coupons.index'));
        $this->assertDatabaseMissing('lms_coupons', ['id' => $unused->getKey()]);
        $this->assertDatabaseHas('lms_audit_logs', ['action' => 'coupon.deleted']);
    }

    public function test_promotion_crud_auto_slug_sanitization_and_stats_visibility(): void
    {
        $this->actingAs($this->makeAdmin(), 'web');
        $course = $this->makeCourse('Promo Course');

        $this->post(route('admin.lms.promotions.store'), [
            'name' => 'Summer Sale',
            'slug' => '',
            'description' => 'Hot deals',
            'type' => 'percent',
            'value' => '20',
            'starts_at' => now()->format('Y-m-d H:i:s'),
            'ends_at' => now()->addDays(5)->format('Y-m-d H:i:s'),
            'is_active' => '1',
            'applies_to' => 'all',
            'priority' => 5,
            'content' => '<p>Hello</p><script>alert(1)</script>',
            'courses' => [$course->getKey()],
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.lms.promotions.index'));

        $promotion = Promotion::query()->sole();
        $this->assertSame('summer-sale', $promotion->slug);
        $this->assertSame(20, $promotion->value);
        $this->assertTrue($promotion->is_active);
        $this->assertSame(5, $promotion->priority);
        $this->assertStringContainsString('Hello', (string) $promotion->content);
        $this->assertStringNotContainsString('<script', (string) $promotion->content);
        $this->assertDatabaseHas('lms_promotion_courses', ['promotion_id' => $promotion->getKey(), 'course_id' => $course->getKey()]);
        $this->assertDatabaseHas('lms_audit_logs', ['action' => 'promotion.created']);

        $this->post(route('admin.lms.promotions.store'), [
            'name' => 'Summer Sale',
            'slug' => '',
            'type' => 'fixed',
            'value' => '15.50',
            'starts_at' => now()->format('Y-m-d H:i:s'),
            'is_active' => '0',
            'applies_to' => 'courses',
            'courses' => [$course->getKey()],
        ])->assertSessionHasNoErrors();

        $second = Promotion::query()->where('name', 'Summer Sale')->where('id', '!=', $promotion->getKey())->sole();
        $this->assertSame('summer-sale-2', $second->slug);
        $this->assertSame(1550, $second->value);
        $this->assertFalse($second->is_active);

        $this->put(route('admin.lms.promotions.update', $promotion), [
            'name' => 'Winter Deal',
            'slug' => 'winter-deal',
            'type' => 'percent',
            'value' => '25',
            'starts_at' => now()->format('Y-m-d H:i:s'),
            'ends_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
            'is_active' => '1',
            'applies_to' => 'categories',
            'priority' => 3,
        ])->assertSessionHasNoErrors();

        $promotion->refresh();
        $this->assertSame('winter-deal', $promotion->slug);
        $this->assertSame('Winter Deal', $promotion->name);
        $this->assertSame(3, $promotion->priority);
        $this->assertSame(0, $promotion->courses()->count());

        $this->put(route('admin.lms.promotions.update', $second), [
            'name' => 'Duplicate Slug',
            'slug' => 'winter-deal',
            'type' => 'percent',
            'value' => '5',
            'starts_at' => now()->format('Y-m-d H:i:s'),
            'applies_to' => 'all',
        ])->assertSessionHasErrors('slug');

        $this->post(route('admin.lms.promotions.store'), [
            'name' => 'Bad Dates',
            'slug' => 'bad-dates',
            'type' => 'percent',
            'value' => '5',
            'starts_at' => now()->addDays(5)->format('Y-m-d H:i:s'),
            'ends_at' => now()->format('Y-m-d H:i:s'),
            'applies_to' => 'all',
        ])->assertSessionHasErrors('ends_at');

        $promotion->update(['views_count' => 12, 'conversions_count' => 3]);
        $this->get(route('admin.lms.promotions.index'))->assertOk()->assertSee('Winter Deal');

        $this->delete(route('admin.lms.promotions.destroy', $second))->assertRedirect(route('admin.lms.promotions.index'));
        $this->assertDatabaseMissing('lms_promotions', ['id' => $second->getKey()]);
        $this->assertDatabaseHas('lms_audit_logs', ['action' => 'promotion.deleted']);
    }

    public function test_bundle_crud_translations_money_validation_and_delete_protection(): void
    {
        $this->actingAs($this->makeAdmin(), 'web');
        $course = $this->makeCourse('Bundle Course');

        $this->post(route('admin.lms.bundles.store'), [
            'translations' => [
                ['locale' => 'en', 'name' => 'Starter Pack', 'slug' => '', 'description' => 'English description', 'meta_title' => 'Starter Meta', 'meta_description' => 'Starter meta description'],
                ['locale' => 'vi', 'name' => 'Gói khởi đầu', 'slug' => '', 'description' => 'Mô tả tiếng Việt'],
            ],
            'status' => 'published',
            'price' => '49.99',
            'compare_at_price' => '99.00',
            'position' => 2,
            'courses' => [$course->getKey()],
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.lms.bundles.index'));

        $bundle = Bundle::query()->sole();
        $this->assertSame(4999, $bundle->price);
        $this->assertSame(9900, $bundle->compare_at_price);
        $this->assertSame(2, $bundle->position);
        $this->assertTrue($bundle->isPublished());
        $this->assertSame(2, $bundle->translations()->count());
        $this->assertDatabaseHas('lms_bundle_translations', [
            'bundle_id' => $bundle->getKey(),
            'locale' => 'en',
            'name' => 'Starter Pack',
            'meta_title' => 'Starter Meta',
        ]);
        $this->assertNotEmpty($bundle->translations()->where('locale', 'en')->value('slug'));
        $this->assertDatabaseHas('lms_bundle_courses', ['bundle_id' => $bundle->getKey(), 'course_id' => $course->getKey()]);
        $this->assertDatabaseHas('lms_audit_logs', ['action' => 'bundle.created']);

        $this->put(route('admin.lms.bundles.update', $bundle), [
            'translations' => [
                ['locale' => 'en', 'name' => 'Starter Pack Updated', 'slug' => 'starter-pack-updated', 'description' => 'Updated', 'meta_title' => 'Meta', 'meta_description' => 'Desc'],
            ],
            'status' => 'draft',
            'price' => '10',
            'compare_at_price' => '',
            'position' => 0,
            'courses' => [$course->getKey()],
        ])->assertSessionHasNoErrors();

        $bundle->refresh();
        $this->assertSame(1000, $bundle->price);
        $this->assertNull($bundle->compare_at_price);
        $this->assertSame(Bundle::STATUS_DRAFT, $bundle->status);

        $this->post(route('admin.lms.bundles.store'), [
            'translations' => [['locale' => 'en', 'name' => 'No Courses', 'slug' => 'no-courses']],
            'status' => 'draft',
            'price' => '10',
            'courses' => [],
        ])->assertSessionHasErrors('courses');

        $this->post(route('admin.lms.bundles.store'), [
            'translations' => [['locale' => 'en', 'name' => 'Duplicate', 'slug' => 'starter-pack-updated']],
            'status' => 'draft',
            'price' => '10',
            'courses' => [$course->getKey()],
        ])->assertSessionHasErrors('translations.0.slug');

        $order = $this->makeOrder($this->makeUser(), [[
            'item_type' => OrderItem::TYPE_BUNDLE,
            'item_id' => $bundle->getKey(),
            'price' => 1000,
        ]]);

        $this->delete(route('admin.lms.bundles.destroy', $bundle))->assertSessionHas('error');
        $this->assertDatabaseHas('lms_bundles', ['id' => $bundle->getKey()]);

        $unused = $this->makeBundle();
        $this->delete(route('admin.lms.bundles.destroy', $unused))->assertRedirect(route('admin.lms.bundles.index'));
        $this->assertDatabaseMissing('lms_bundles', ['id' => $unused->getKey()]);
        $this->assertDatabaseHas('lms_audit_logs', ['action' => 'bundle.deleted']);
    }

    public function test_subscription_plan_crud_translations_features_validation_and_delete_protection(): void
    {
        $this->actingAs($this->makeAdmin(), 'web');
        $course = $this->makeCourse('Plan Course');

        $this->post(route('admin.lms.subscription-plans.store'), [
            'translations' => [
                ['locale' => 'en', 'name' => 'Pro Monthly', 'slug' => '', 'description' => 'Pro plan'],
                ['locale' => 'vi', 'name' => 'Gói chuyên nghiệp', 'slug' => '', 'description' => 'Mô tả'],
            ],
            'price' => '19.99',
            'billing_interval' => 'month',
            'interval_count' => 3,
            'is_active' => '1',
            'is_all_courses' => '0',
            'community_access' => '1',
            'features' => "HD videos\nCommunity access\n",
            'position' => 1,
            'courses' => [$course->getKey()],
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.lms.subscription-plans.index'));

        $plan = SubscriptionPlan::query()->sole();
        $this->assertSame(1999, $plan->price);
        $this->assertSame('month', $plan->billing_interval);
        $this->assertSame(3, $plan->interval_count);
        $this->assertTrue($plan->is_active);
        $this->assertFalse($plan->is_all_courses);
        $this->assertTrue($plan->community_access);
        $this->assertSame(['HD videos', 'Community access'], $plan->features);
        $this->assertSame(1, $plan->position);
        $this->assertSame(2, $plan->translations()->count());
        $this->assertDatabaseHas('lms_subscription_plan_courses', ['plan_id' => $plan->getKey(), 'course_id' => $course->getKey()]);
        $this->assertDatabaseHas('lms_audit_logs', ['action' => 'subscription_plan.created']);

        $this->put(route('admin.lms.subscription-plans.update', $plan), [
            'translations' => [
                ['locale' => 'en', 'name' => 'Pro Yearly', 'slug' => 'pro-yearly', 'description' => 'Yearly'],
            ],
            'price' => '199.00',
            'billing_interval' => 'year',
            'interval_count' => 1,
            'is_active' => '1',
            'is_all_courses' => '1',
            'community_access' => '0',
            'features' => ['Everything', 'Priority support'],
            'position' => 2,
            'courses' => [],
        ])->assertSessionHasNoErrors();

        $plan->refresh();
        $this->assertSame(19900, $plan->price);
        $this->assertSame('year', $plan->billing_interval);
        $this->assertTrue($plan->is_all_courses);
        $this->assertFalse($plan->community_access);
        $this->assertSame(['Everything', 'Priority support'], $plan->features);
        $this->assertSame(0, $plan->courses()->count());

        $this->post(route('admin.lms.subscription-plans.store'), [
            'translations' => [['locale' => 'en', 'name' => 'Bad Interval', 'slug' => 'bad-interval']],
            'price' => '10',
            'billing_interval' => 'week',
        ])->assertSessionHasErrors('billing_interval');

        $this->post(route('admin.lms.subscription-plans.store'), [
            'translations' => [['locale' => 'en', 'name' => 'Bad Price', 'slug' => 'bad-price']],
            'price' => '-5',
            'billing_interval' => 'month',
        ])->assertSessionHasErrors('price');

        $student = $this->makeUser();
        $subscription = $this->makeSubscription($student, $plan);

        $this->delete(route('admin.lms.subscription-plans.destroy', $plan))->assertSessionHas('error');
        $this->assertDatabaseHas('lms_subscription_plans', ['id' => $plan->getKey()]);

        $unused = $this->makePlan([], 'Unused Plan');
        $this->delete(route('admin.lms.subscription-plans.destroy', $unused))->assertRedirect(route('admin.lms.subscription-plans.index'));
        $this->assertDatabaseMissing('lms_subscription_plans', ['id' => $unused->getKey()]);
        $this->assertDatabaseHas('lms_audit_logs', ['action' => 'subscription_plan.deleted']);
    }

    public function test_affiliate_admin_index_filter_update_transitions_and_permissions(): void
    {
        $admin = $this->makeAdmin();
        $this->actingAs($admin, 'web');

        $user = $this->makeUser(['name' => 'Affiliate Person', 'email' => 'affiliate.person@example.test']);
        $affiliate = $this->makeAffiliate($user, Affiliate::STATUS_PENDING, ['referral_code' => 'AFFCODE1']);

        $this->get(route('admin.lms.affiliates.index'))->assertOk()->assertSee('affiliate.person@example.test')->assertSee('AFFCODE1');
        $this->get(route('admin.lms.affiliates.index', ['status' => 'approved']))->assertOk();
        $this->get(route('admin.lms.affiliates.index', ['q' => 'AFFCODE1']))->assertOk()->assertSee('AFFCODE1');

        $this->put(route('admin.lms.affiliates.update', $affiliate), [
            'action' => 'approve',
            'notes' => 'Looks good',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $affiliate->refresh();
        $this->assertSame(Affiliate::STATUS_APPROVED, $affiliate->status);
        $this->assertNotNull($affiliate->approved_at);
        $this->assertNull($affiliate->rejection_reason);
        $this->assertDatabaseHas('lms_notifications', ['user_id' => $user->getKey(), 'event' => 'affiliate.approved']);
        $this->assertDatabaseHas('lms_audit_logs', ['action' => 'affiliate.approved']);

        $this->put(route('admin.lms.affiliates.update', $affiliate), [
            'action' => 'suspend',
            'reason' => 'Policy review',
            'notes' => 'Temporary',
        ])->assertSessionHasNoErrors();

        $affiliate->refresh();
        $this->assertSame(Affiliate::STATUS_SUSPENDED, $affiliate->status);
        $this->assertSame('Policy review', $affiliate->rejection_reason);
        $this->assertDatabaseHas('lms_audit_logs', ['action' => 'affiliate.suspended']);

        $this->put(route('admin.lms.affiliates.update', $affiliate), ['action' => 'resume'])->assertSessionHasNoErrors();
        $this->assertSame(Affiliate::STATUS_APPROVED, $affiliate->refresh()->status);

        $this->put(route('admin.lms.affiliates.update', $affiliate), [
            'action' => 'reject',
            'reason' => 'Fraudulent traffic',
        ])->assertSessionHasNoErrors();

        $affiliate->refresh();
        $this->assertSame(Affiliate::STATUS_REJECTED, $affiliate->status);
        $this->assertSame('Fraudulent traffic', $affiliate->rejection_reason);
        $this->assertNull($affiliate->approved_at);
        $this->assertDatabaseHas('lms_audit_logs', ['action' => 'affiliate.rejected']);

        $this->put(route('admin.lms.affiliates.update', $affiliate), ['action' => 'unknown'])->assertSessionHasErrors('action');

    }

    public function test_subscriptions_admin_index_show_update_actions_and_permissions(): void
    {
        $admin = $this->makeAdmin();
        $this->actingAs($admin, 'web');

        $student = $this->makeUser(['name' => 'Sub Student', 'email' => 'sub.student@example.test']);
        $plan = $this->makePlan([], 'Admin Plan');
        $subscription = $this->makeSubscription($student, $plan);

        Payment::query()->create([
            'subscription_id' => $subscription->getKey(),
            'user_id' => $student->getKey(),
            'gateway' => 'stripe',
            'reference' => 'pay_sub_1',
            'amount' => 2000,
            'currency' => 'USD',
            'status' => Payment::STATUS_SUCCEEDED,
        ]);

        $this->get(route('admin.lms.subscriptions.index'))->assertOk()->assertSee('sub.student@example.test')->assertSee('Admin Plan');
        $this->get(route('admin.lms.subscriptions.index', [
            'q' => 'sub.student',
            'status' => 'active',
            'plan_id' => $plan->getKey(),
        ]))->assertOk()->assertSee('sub.student@example.test');
        $this->get(route('admin.lms.subscriptions.show', $subscription))->assertOk()->assertSee('stripe');

        $this->put(route('admin.lms.subscriptions.update', $subscription), ['action' => 'cancel'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.lms.subscriptions.show', $subscription));

        $subscription->refresh();
        $this->assertSame(Subscription::STATUS_ACTIVE, $subscription->status);
        $this->assertTrue($subscription->cancel_at_period_end);
        $this->assertNotNull($subscription->cancelled_at);

        $this->put(route('admin.lms.subscriptions.update', $subscription), ['action' => 'expire'])
            ->assertSessionHasNoErrors();

        $subscription->refresh();
        $this->assertSame(Subscription::STATUS_EXPIRED, $subscription->status);
        $this->assertDatabaseHas('lms_notifications', [
            'user_id' => $student->getKey(),
            'event' => 'subscription.expired',
        ]);

        $this->put(route('admin.lms.subscriptions.update', $subscription), ['action' => 'activate'])
            ->assertSessionHasNoErrors();

        $subscription->refresh();
        $this->assertSame(Subscription::STATUS_ACTIVE, $subscription->status);
        $this->assertFalse($subscription->cancel_at_period_end);
        $this->assertNull($subscription->cancelled_at);
        $this->assertTrue($subscription->current_period_end->isFuture());

        $this->put(route('admin.lms.subscriptions.update', $subscription), ['action' => 'cancel_immediate'])
            ->assertSessionHasNoErrors();

        $subscription->refresh();
        $this->assertSame(Subscription::STATUS_CANCELLED, $subscription->status);
        $this->assertFalse($subscription->cancel_at_period_end);
        $this->assertNotNull($subscription->ends_at);

        $this->put(route('admin.lms.subscriptions.update', $subscription), ['action' => 'bogus'])
            ->assertSessionHasErrors('action');

        $this->assertDatabaseHas('lms_audit_logs', ['action' => 'subscription.cancelled']);
        $this->assertDatabaseHas('lms_audit_logs', ['action' => 'subscription.expired']);
        $this->assertDatabaseHas('lms_audit_logs', ['action' => 'subscription.activated']);

    }

    public function test_non_superadmin_cannot_access_marketing_admin_routes(): void
    {
        $affiliate = $this->makeAffiliate($this->makeUser(), Affiliate::STATUS_PENDING);
        $plan = $this->makePlan();
        $subscription = $this->makeSubscription($this->makeUser(), $plan);

        $this->actingAs($this->makeUser(), 'web');

        foreach ([
            route('admin.lms.coupons.index'),
            route('admin.lms.promotions.index'),
            route('admin.lms.bundles.index'),
            route('admin.lms.affiliates.index'),
            route('admin.lms.subscription-plans.index'),
            route('admin.lms.subscriptions.index'),
        ] as $url) {
            $this->get($url)->assertForbidden();
        }

        $this->put(route('admin.lms.affiliates.update', $affiliate), ['action' => 'approve'])->assertForbidden();
        $this->get(route('admin.lms.subscriptions.show', $subscription))->assertForbidden();
        $this->put(route('admin.lms.subscriptions.update', $subscription), ['action' => 'cancel'])->assertForbidden();
        $this->post(route('admin.lms.coupons.store'), [])->assertForbidden();
    }
}
