<?php

namespace Tests\Feature\Growth;

use Digbly\Core\Auth\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Modules\Lms\Models\Affiliate;
use Modules\Lms\Models\Course;
use Modules\Lms\Models\InstructorProfile;
use Modules\Lms\Models\Promotion;
use Modules\Lms\Models\Subscription;
use Modules\Lms\Models\SubscriptionPlan;
use Tests\TestCase;

class FrontendGrowthSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_promotion_landing_route_renders_courses_and_counts_views(): void
    {
        $instructor = User::factory()->create();
        $course = $this->makeCourse($instructor, 'Promotion Route Course');
        $promotion = Promotion::query()->create([
            'name' => 'Public Promo Route',
            'slug' => 'public-promo-route',
            'description' => 'Promotion description',
            'type' => Promotion::TYPE_PERCENT,
            'value' => 25,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDay(),
            'is_active' => true,
            'applies_to' => Promotion::APPLIES_TO_ALL,
            'content' => '<p>Promo body</p>',
        ]);

        $this->get(route('frontend.promotions.show', 'public-promo-route'))
            ->assertOk()
            ->assertSee('Public Promo Route')
            ->assertSee('Promotion Route Course')
            ->assertSee('Promo body');

        $this->assertSame(1, $promotion->refresh()->views_count);

        $inactive = Promotion::query()->create([
            'name' => 'Hidden Promo',
            'slug' => 'hidden-promo',
            'type' => Promotion::TYPE_PERCENT,
            'value' => 10,
            'starts_at' => now()->subDay(),
            'is_active' => false,
            'applies_to' => Promotion::APPLIES_TO_ALL,
        ]);

        $this->get(route('frontend.promotions.show', 'hidden-promo'))->assertNotFound();
        $this->assertSame(0, $inactive->refresh()->views_count);
    }

    public function test_student_subscription_and_affiliate_routes_render_and_apply(): void
    {
        $student = User::factory()->create(['name' => 'Portal Student', 'email' => 'portal-student@example.test']);
        $instructor = User::factory()->create();
        $course = $this->makeCourse($instructor, 'Portal Plan Course');
        $plan = SubscriptionPlan::query()->create([
            'is_active' => true,
            'price' => 2500,
            'billing_interval' => 'month',
            'interval_count' => 1,
            'is_all_courses' => false,
            'community_access' => true,
            'features' => ['Portal feature'],
            'position' => 0,
        ]);
        $plan->translations()->create([
            'locale' => 'en',
            'name' => 'Portal Plan',
            'slug' => 'portal-plan',
            'description' => 'Portal plan description',
        ]);
        $plan->courses()->sync([$course->getKey()]);

        $subscription = Subscription::query()->create([
            'user_id' => $student->getKey(),
            'plan_id' => $plan->getKey(),
            'status' => Subscription::STATUS_ACTIVE,
            'started_at' => now(),
            'current_period_start' => now(),
            'current_period_end' => now()->addMonth(),
        ]);

        $this->actingAs($student, 'web')
            ->get(route('frontend.student.subscription.index'))
            ->assertOk()
            ->assertSee('Portal Plan')
            ->assertSee('Portal feature');

        $this->actingAs($student, 'web')
            ->post(route('frontend.student.subscription.cancel'))
            ->assertRedirect();

        $this->assertTrue($subscription->refresh()->cancel_at_period_end);

        $this->actingAs($student, 'web')
            ->post(route('frontend.student.subscription.renew'))
            ->assertRedirect(route('frontend.cart.index'));

        $this->assertDatabaseHas('lms_cart_items', [
            'item_type' => 'subscription_plan',
            'item_id' => $plan->getKey(),
        ]);

        $this->actingAs($student, 'web')
            ->get(route('frontend.student.affiliate.index'))
            ->assertOk()
            ->assertSee('Affiliate programme');

        $this->actingAs($student, 'web')
            ->post(route('frontend.student.affiliate.store'))
            ->assertRedirect();

        $affiliate = Affiliate::query()->where('user_id', $student->getKey())->sole();
        $this->assertSame(Affiliate::STATUS_PENDING, $affiliate->status);

        $this->actingAs($student, 'web')
            ->get(route('frontend.student.affiliate.index'))
            ->assertOk()
            ->assertSee('Your affiliate application is pending review.');

        $affiliate->update(['status' => Affiliate::STATUS_APPROVED, 'approved_at' => now()]);

        $this->actingAs($student, 'web')
            ->get(route('frontend.student.affiliate.index'))
            ->assertOk()
            ->assertSee($affiliate->referral_code)
            ->assertSee('share your referral link', false);
    }

    public function test_instructor_coupon_routes_and_affiliate_redirect(): void
    {
        $instructor = User::factory()->create(['name' => 'Coupon Instructor']);
        InstructorProfile::query()->create([
            'user_id' => $instructor->getKey(),
            'slug' => 'coupon-instructor',
            'display_name' => 'Coupon Instructor',
            'status' => InstructorProfile::STATUS_APPROVED,
            'approved_at' => now(),
        ]);
        $course = $this->makeCourse($instructor, 'Instructor Coupon Course');

        $this->actingAs($instructor, 'web')
            ->get(route('frontend.instructor.coupons.index'))
            ->assertOk();

        $this->actingAs($instructor, 'web')
            ->get(route('frontend.instructor.coupons.create'))
            ->assertOk()
            ->assertSee('Instructor Coupon Course');

        $this->actingAs($instructor, 'web')
            ->post(route('frontend.instructor.coupons.store'), [
                'code' => 'PORTAL10',
                'type' => 'percent',
                'value' => '10',
                'is_active' => '1',
                'courses' => [$course->getKey()],
            ])
            ->assertRedirect(route('frontend.instructor.coupons.index'));

        $this->assertDatabaseHas('lms_coupons', [
            'code' => 'PORTAL10',
            'instructor_id' => $instructor->getKey(),
            'applies_to' => 'instructor',
        ]);

        $affiliateUser = User::factory()->create();
        $affiliate = Affiliate::query()->create([
            'user_id' => $affiliateUser->getKey(),
            'status' => Affiliate::STATUS_APPROVED,
            'referral_code' => 'REDIRECT1',
            'approved_at' => now(),
        ]);

        $this->get('/r/REDIRECT1')
            ->assertRedirect(home_url())
            ->assertCookie('lms_affiliate_ref', 'REDIRECT1');

        $this->assertDatabaseHas('lms_affiliate_clicks', ['affiliate_id' => $affiliate->getKey()]);
    }

    protected function makeCourse(User $instructor, string $name): Course
    {
        $course = Course::query()->create([
            'instructor_id' => $instructor->getKey(),
            'status' => Course::STATUS_PUBLISHED,
            'price' => 1000,
            'compare_at_price' => 2000,
            'language' => 'en',
            'level' => Course::LEVEL_ALL,
            'published_at' => now()->subDay(),
        ]);

        $course->translations()->create([
            'locale' => 'en',
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
            'short_description' => 'Course summary',
        ]);

        return $course->refresh();
    }
}
