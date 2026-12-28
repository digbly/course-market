<?php

namespace Modules\Lms\Tests\Feature\Engagement;

use Modules\Lms\Models\NewsletterSubscriber;

class NewsletterTest extends EngagementTestCase
{
    public function test_subscribe_is_idempotent_and_resubscribes(): void
    {
        $this->from('/')->post(route('frontend.newsletter.subscribe'), [
            'email' => 'Reader@Example.test',
        ])->assertRedirect('/')->assertSessionHas('success');

        $this->from('/')->post(route('frontend.newsletter.subscribe'), [
            'email' => 'reader@example.test',
        ])->assertRedirect('/');

        $subscriber = NewsletterSubscriber::query()->sole();
        $this->assertSame('reader@example.test', $subscriber->email);
        $this->assertNull($subscriber->unsubscribed_at);
        $this->assertNotNull($subscriber->subscribed_at);

        $subscriber->forceFill(['unsubscribed_at' => now()->subDay()])->save();

        $response = $this->postJson(route('frontend.newsletter.subscribe'), [
            'email' => 'reader@example.test',
        ])->assertOk()->assertJson(['subscribed' => true]);

        $this->assertSame('reader@example.test', $response->json('email'));
        $subscriber->refresh();
        $this->assertNull($subscriber->unsubscribed_at);
        $this->assertSame(1, NewsletterSubscriber::query()->count());
    }

    public function test_subscribe_validates_email(): void
    {
        $this->post(route('frontend.newsletter.subscribe'), [
            'email' => 'not-an-email',
        ])->assertSessionHasErrors('email');

        $this->postJson(route('frontend.newsletter.subscribe'), [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');

        $this->assertSame(0, NewsletterSubscriber::query()->count());
    }
}
