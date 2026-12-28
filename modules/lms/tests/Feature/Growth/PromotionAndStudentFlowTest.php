<?php

namespace Modules\Lms\Tests\Feature\Growth;

use App\Http\Controllers\Lms\Growth\PromotionController;
use App\Http\Controllers\Lms\Instructor\CouponController as InstructorCouponController;
use App\Http\Controllers\Lms\Student\AffiliateController as StudentAffiliateController;
use App\Http\Controllers\Lms\Student\SubscriptionController as StudentSubscriptionController;
use App\Support\Lms\PublicRoute;
use Digbly\Core\Auth\Models\User;
use Digbly\Core\Facades\Setting;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Modules\Lms\Events\OrderPaid;
use Modules\Lms\Http\Requests\Growth\InstructorCouponRequest;
use Modules\Lms\Models\Affiliate;
use Modules\Lms\Models\Cart;
use Modules\Lms\Models\CartItem;
use Modules\Lms\Models\Coupon;
use Modules\Lms\Models\OrderItem;
use Modules\Lms\Models\Promotion;
use Modules\Lms\Models\Subscription;
use Modules\Lms\Services\AuditLogger;
use Modules\Lms\Services\Growth\AffiliateService;
use Modules\Lms\Services\Growth\CouponService;
use Modules\Lms\Services\Growth\PromotionService;
use Modules\Lms\Services\Growth\SubscriptionService;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PromotionAndStudentFlowTest extends GrowthTestCase
{
    public function test_promotion_landing_only_resolves_active_promotions_and_tracks_views(): void
    {
        $published = $this->makeCourse('Published Promo Course');
        $draft = $this->makeCourse('Draft Promo Course', [
            'status' => 'draft',
            'published_at' => null,
        ]);

        $promotion = Promotion::query()->create([
            'name' => 'Flash Sale',
            'slug' => 'flash-sale',
            'description' => 'Limited offer',
            'type' => Promotion::TYPE_PERCENT,
            'value' => 30,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(2),
            'is_active' => true,
            'applies_to' => Promotion::APPLIES_TO_COURSES,
            'content' => '<p>Details</p>',
        ]);
        $promotion->courses()->sync([$published->getKey(), $draft->getKey()]);

        $controller = new PromotionController;
        $service = app(PromotionService::class);

        $view = $controller->show('flash-sale', $service);

        $this->assertSame('frontend.pages.promotion', $view->name());
        $data = $view->getData();
        $this->assertSame((string) $promotion->getKey(), (string) $data['promotion']->getKey());
        $this->assertSame(1, $promotion->refresh()->views_count);
        $this->assertCount(1, $data['courses']);
        $this->assertSame((string) $published->getKey(), (string) $data['courses']->first()->getKey());

        $controller->show('flash-sale', $service);
        $this->assertSame(2, $promotion->refresh()->views_count);

        $inactive = Promotion::query()->create([
            'name' => 'Inactive Sale',
            'slug' => 'inactive-sale',
            'type' => Promotion::TYPE_PERCENT,
            'value' => 10,
            'starts_at' => now()->subDay(),
            'is_active' => false,
            'applies_to' => Promotion::APPLIES_TO_ALL,
        ]);

        $expired = Promotion::query()->create([
            'name' => 'Expired Sale',
            'slug' => 'expired-sale',
            'type' => Promotion::TYPE_PERCENT,
            'value' => 10,
            'starts_at' => now()->subDays(5),
            'ends_at' => now()->subDay(),
            'is_active' => true,
            'applies_to' => Promotion::APPLIES_TO_ALL,
        ]);

        $service->registerConversion($promotion);
        $this->assertSame(1, $promotion->refresh()->conversions_count);

        foreach (['inactive-sale', 'expired-sale', 'missing-slug'] as $slug) {
            $thrown = null;

            try {
                $controller->show($slug, $service);
            } catch (\Throwable $exception) {
                $thrown = $exception;
            }

            $this->assertInstanceOf(NotFoundHttpException::class, $thrown, "Slug [{$slug}] should return 404.");
        }

        $this->assertSame(0, $inactive->refresh()->views_count);
        $this->assertSame(0, $expired->refresh()->views_count);
    }

    public function test_promotion_courses_respect_category_scope_and_published_status(): void
    {
        $category = $this->makeCategory('Marketing');
        $promoCourse = $this->makeCourse('Category Promo', ['category_id' => $category->getKey()]);
        $this->makeCourse('Other Category');

        $promotion = Promotion::query()->create([
            'name' => 'Category Sale',
            'slug' => 'category-sale',
            'type' => Promotion::TYPE_PERCENT,
            'value' => 15,
            'starts_at' => now()->subDay(),
            'is_active' => true,
            'applies_to' => Promotion::APPLIES_TO_CATEGORIES,
        ]);
        $promotion->categories()->sync([$category->getKey()]);

        $courses = app(PromotionService::class)->coursesFor($promotion);

        $this->assertCount(1, $courses);
        $this->assertSame((string) $promoCourse->getKey(), (string) $courses->first()->getKey());
    }

    public function test_student_subscription_index_cancel_and_renew_flows(): void
    {
        $student = $this->makeUser();
        $course = $this->makeCourse('Subscription Course');
        $plan = $this->makePlan([], 'Gold Plan');
        $plan->courses()->sync([$course->getKey()]);

        $controller = new StudentSubscriptionController;
        $service = app(SubscriptionService::class);

        $indexRequest = Request::create('/student/subscription', 'GET');
        $indexRequest->setUserResolver(fn () => $student);

        $view = $controller->index($indexRequest, $service);
        $this->assertSame('frontend.student.subscription.index', $view->name());
        $this->assertNull($view->getData()['current']);
        $this->assertCount(1, $view->getData()['plans']);

        // No subscription: renew/cancel redirect with an error and create nothing.
        $renewRequest = Request::create('/student/subscription/renew', 'POST');
        $renewRequest->setUserResolver(fn () => $student);
        $response = $controller->renew($renewRequest, $service);
        $this->assertSame(home_url('student/subscription'), $response->getTargetUrl());
        $this->assertSame(0, Cart::query()->count());

        $order = $this->makeOrder($student, [[
            'item_type' => OrderItem::TYPE_SUBSCRIPTION_PLAN,
            'item_id' => $plan->getKey(),
            'price' => 2000,
        ]]);
        OrderPaid::dispatch($order);

        $subscription = Subscription::query()->sole();

        $view = $controller->index($indexRequest, $service);
        $this->assertSame((string) $subscription->getKey(), (string) $view->getData()['current']->getKey());

        $renewResponse = $controller->renew($renewRequest, $service);
        $this->assertSame(
            PublicRoute::has('cart.index')
                ? PublicRoute::url('cart.index', [], 'cart')
                : home_url('pricing'),
            $renewResponse->getTargetUrl()
        );

        $cart = Cart::query()->where('user_id', $student->getKey())->sole();
        $this->assertDatabaseHas('lms_cart_items', [
            'cart_id' => $cart->getKey(),
            'item_type' => CartItem::TYPE_SUBSCRIPTION_PLAN,
            'item_id' => $plan->getKey(),
        ]);

        $cancelRequest = Request::create('/student/subscription/cancel', 'POST');
        $cancelRequest->setUserResolver(fn () => $student);
        $cancelResponse = $controller->cancel($cancelRequest, $service);
        $this->assertSame(home_url('student/subscription'), $cancelResponse->getTargetUrl());

        $subscription->refresh();
        $this->assertSame(Subscription::STATUS_ACTIVE, $subscription->status);
        $this->assertTrue($subscription->cancel_at_period_end);
        $this->assertNotNull($subscription->cancelled_at);

        $immediateRequest = Request::create('/student/subscription/cancel', 'POST', ['immediate' => '1']);
        $immediateRequest->setUserResolver(fn () => $student);
        $controller->cancel($immediateRequest, $service);

        $subscription->refresh();
        $this->assertSame(Subscription::STATUS_CANCELLED, $subscription->status);
    }

    public function test_student_affiliate_apply_and_index_data(): void
    {
        Setting::set('lms_affiliate_auto_approve', '0');

        $student = $this->makeUser();
        $controller = new StudentAffiliateController;
        $service = app(AffiliateService::class);

        $indexRequest = Request::create('/student/affiliate', 'GET');
        $indexRequest->setUserResolver(fn () => $student);

        $view = $controller->index($indexRequest, $service);
        $this->assertSame('frontend.student.affiliate.index', $view->name());
        $this->assertNull($view->getData()['affiliate']);
        $this->assertNull($view->getData()['stats']);

        $storeRequest = Request::create('/student/affiliate', 'POST');
        $storeRequest->setUserResolver(fn () => $student);
        $response = $controller->store($storeRequest, $service);

        $this->assertSame(home_url('student/affiliate'), $response->getTargetUrl());

        $affiliate = Affiliate::query()->where('user_id', $student->getKey())->sole();
        $this->assertSame(Affiliate::STATUS_PENDING, $affiliate->status);

        $view = $controller->index($indexRequest, $service);
        $this->assertSame((string) $affiliate->getKey(), (string) $view->getData()['affiliate']->getKey());
        $this->assertIsArray($view->getData()['stats']);
        $this->assertSame(0, $view->getData()['stats']['clicks']);
        $this->assertSame(30, $view->getData()['cookieDays']);

        Setting::set('lms_affiliate_auto_approve', '1');
        $autoStudent = $this->makeUser();
        $autoRequest = Request::create('/student/affiliate', 'POST');
        $autoRequest->setUserResolver(fn () => $autoStudent);
        $controller->store($autoRequest, $service);

        $this->assertSame(Affiliate::STATUS_APPROVED, Affiliate::query()->where('user_id', $autoStudent->getKey())->sole()->status);
    }

    public function test_instructor_coupons_crud_ownership_and_course_restrictions(): void
    {
        $instructor = $this->makeUser(['name' => 'Owner Instructor']);
        $otherInstructor = $this->makeUser(['name' => 'Other Instructor']);
        $ownCourse = $this->makeCourse('Own Course', ['instructor_id' => $instructor->getKey()]);
        $foreignCourse = $this->makeCourse('Foreign Course', ['instructor_id' => $otherInstructor->getKey()]);

        $this->actingAs($instructor, 'web');

        $controller = new InstructorCouponController;
        $audit = app(AuditLogger::class);
        $couponService = app(CouponService::class);

        $storeRequest = $this->validatedInstructorRequest([
            'code' => 'own15',
            'type' => 'percent',
            'value' => '15',
            'is_active' => '1',
            'discount_bearer' => 'instructor',
            'courses' => [$ownCourse->getKey()],
        ], $instructor);

        $response = $controller->store($storeRequest, $audit);
        $this->assertSame(home_url('instructor/coupons'), $response->getTargetUrl());

        $coupon = Coupon::query()->sole();
        $this->assertSame('OWN15', $coupon->code);
        $this->assertSame(Coupon::APPLIES_TO_INSTRUCTOR, $coupon->applies_to);
        $this->assertSame((string) $instructor->getKey(), (string) $coupon->instructor_id);
        $this->assertSame(Coupon::BEARER_INSTRUCTOR, $coupon->discount_bearer);
        $this->assertSame((string) $instructor->getKey(), (string) $coupon->created_by);
        $this->assertDatabaseHas('lms_coupon_courses', ['coupon_id' => $coupon->getKey(), 'course_id' => $ownCourse->getKey()]);
        $this->assertDatabaseHas('lms_audit_logs', ['action' => 'coupon.created', 'subject_id' => $coupon->getKey()]);

        $foreignCourseRequest = $this->validatedInstructorRequest([
            'code' => 'NOPE10',
            'type' => 'percent',
            'value' => '10',
            'is_active' => '1',
            'courses' => [$foreignCourse->getKey()],
        ], $instructor, expectValid: false);

        $errors = null;

        try {
            $foreignCourseRequest->validateResolved();
        } catch (ValidationException $exception) {
            $errors = $exception->errors();
        }

        $this->assertIsArray($errors);
        $this->assertArrayHasKey('courses.0', $errors);

        $ownedList = Request::create('/instructor/coupons', 'GET');
        $ownedList->setUserResolver(fn () => $instructor);
        $view = $controller->index($ownedList);
        $this->assertSame('frontend.instructor.coupons.index', $view->name());
        $this->assertCount(1, $view->getData()['coupons']->items());

        $foreignCoupon = Coupon::query()->create([
            'code' => 'FOREIGN10',
            'type' => Coupon::TYPE_PERCENT,
            'value' => 10,
            'applies_to' => Coupon::APPLIES_TO_INSTRUCTOR,
            'instructor_id' => $otherInstructor->getKey(),
            'discount_bearer' => Coupon::BEARER_INSTRUCTOR,
        ]);

        $editRequest = Request::create('/instructor/coupons/'.$foreignCoupon->getKey().'/edit', 'GET');
        $editRequest->setUserResolver(fn () => $instructor);

        $thrown = null;

        try {
            $controller->edit($editRequest, $foreignCoupon);
        } catch (HttpException $exception) {
            $thrown = $exception;
        }

        $this->assertInstanceOf(HttpException::class, $thrown);
        $this->assertSame(403, $thrown->getStatusCode());

        $deleteForeign = Request::create('/instructor/coupons/'.$foreignCoupon->getKey(), 'DELETE');
        $deleteForeign->setUserResolver(fn () => $instructor);

        $deleteThrown = null;

        try {
            $controller->destroy($deleteForeign, $foreignCoupon, $couponService, $audit);
        } catch (HttpException $exception) {
            $deleteThrown = $exception;
        }

        $this->assertInstanceOf(HttpException::class, $deleteThrown);
        $this->assertSame(403, $deleteThrown->getStatusCode());
        $this->assertDatabaseHas('lms_coupons', ['id' => $foreignCoupon->getKey()]);

        $updatePayload = [
            'code' => 'OWN15',
            'type' => 'fixed',
            'value' => '12.50',
            'is_active' => '0',
            'discount_bearer' => 'instructor',
            'courses' => [$ownCourse->getKey()],
        ];
        $updateRequest = $this->validatedInstructorRequest($updatePayload, $instructor, $coupon);
        $controller->update($updateRequest, $coupon, $audit);

        $coupon->refresh();
        $this->assertSame(Coupon::TYPE_FIXED, $coupon->type);
        $this->assertSame(1250, $coupon->value);
        $this->assertFalse($coupon->is_active);
        $this->assertDatabaseHas('lms_audit_logs', ['action' => 'coupon.updated', 'subject_id' => $coupon->getKey()]);

        $deleteOwn = Request::create('/instructor/coupons/'.$coupon->getKey(), 'DELETE');
        $deleteOwn->setUserResolver(fn () => $instructor);
        $controller->destroy($deleteOwn, $coupon, $couponService, $audit);

        $this->assertDatabaseMissing('lms_coupons', ['id' => $coupon->getKey()]);
        $this->assertDatabaseHas('lms_audit_logs', ['action' => 'coupon.deleted', 'subject_id' => $coupon->getKey()]);
    }

    protected function validatedInstructorRequest(
        array $payload,
        User $user,
        ?Coupon $coupon = null,
        bool $expectValid = true
    ): InstructorCouponRequest {
        $request = InstructorCouponRequest::create(
            '/instructor/coupons',
            $coupon !== null ? 'PUT' : 'POST',
            $payload
        );

        $request->setContainer($this->app);
        $request->setRedirector($this->app->make('redirect'));
        $request->setUserResolver(fn () => $user);
        $request->setRouteResolver(function () use ($coupon) {
            if ($coupon === null) {
                return null;
            }

            return new class($coupon)
            {
                public function __construct(private Coupon $coupon) {}

                public function parameter(string $name, mixed $default = null): mixed
                {
                    return $name === 'coupon' ? $this->coupon : $default;
                }
            };
        });

        if ($expectValid) {
            $request->validateResolved();
        }

        return $request;
    }
}
