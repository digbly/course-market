<?php

namespace Modules\Lms\Tests\Feature\Engagement;

use Modules\Lms\Models\Wishlist;
use Modules\Lms\Services\Engagement\WishlistService;

class WishlistTest extends EngagementTestCase
{
    public function test_service_toggles_wishlist_state(): void
    {
        $instructor = $this->instructor();
        $student = $this->user();
        $course = $this->course($instructor);
        $service = $this->app->make(WishlistService::class);

        $this->assertFalse($service->isWishlisted((string) $student->getKey(), (string) $course->getKey()));
        $this->assertTrue($service->toggle((string) $student->getKey(), (string) $course->getKey()));
        $this->assertTrue($service->isWishlisted((string) $student->getKey(), (string) $course->getKey()));
        $this->assertSame(1, Wishlist::query()->count());

        $this->assertFalse($service->toggle((string) $student->getKey(), (string) $course->getKey()));
        $this->assertSame(0, Wishlist::query()->count());
    }

    public function test_student_can_toggle_and_view_wishlist_through_routes(): void
    {
        $instructor = $this->instructor();
        $student = $this->user();
        $course = $this->course($instructor, [], 'Wishlist Course');
        $draft = $this->course($instructor, ['status' => 'draft', 'published_at' => null], 'Draft Course');

        $this->actingAs($student, 'web')
            ->postJson(route('frontend.student.wishlist.toggle', $course))
            ->assertOk()
            ->assertJson(['in_wishlist' => true, 'wishlisted' => true]);

        $this->actingAs($student, 'web')
            ->postJson(route('frontend.student.wishlist.toggle', $draft))
            ->assertOk()
            ->assertJson(['in_wishlist' => true]);

        $response = $this->actingAs($student, 'web')
            ->get(route('frontend.student.wishlist.index'))
            ->assertOk();

        $response->assertSee('Wishlist Course');
        $response->assertDontSee('Draft Course');
        $this->assertSame(2, Wishlist::query()->count());

        $this->actingAs($student, 'web')
            ->post(route('frontend.student.wishlist.toggle', $course))
            ->assertRedirect();

        $this->assertDatabaseMissing('lms_wishlists', [
            'user_id' => $student->getKey(),
            'course_id' => $course->getKey(),
        ]);
    }
}
