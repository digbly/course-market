<?php

namespace App\Http\Controllers\Lms\Engagement;

use Digbly\Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Modules\Lms\Models\NewsletterSubscriber;

class NewsletterController extends Controller
{
    public function subscribe(Request $request): RedirectResponse|JsonResponse
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $locale = app()->getLocale();
        $subscriber = NewsletterSubscriber::query()->firstOrCreate(
            ['email' => $data['email']],
            [
                'locale' => $locale,
                'subscribed_at' => now(),
                'unsubscribed_at' => null,
            ]
        );

        if (! $subscriber->wasRecentlyCreated) {
            if ($subscriber->unsubscribed_at !== null || $subscriber->locale === null) {
                $subscriber->forceFill([
                    'locale' => $subscriber->locale ?: $locale,
                    'subscribed_at' => $subscriber->unsubscribed_at !== null ? now() : ($subscriber->subscribed_at ?? now()),
                    'unsubscribed_at' => null,
                ])->save();
            }
        }

        $message = __('lms_engagement.newsletter.subscribed');

        if ($request->expectsJson()) {
            return response()->json([
                'subscribed' => true,
                'email' => $subscriber->email,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }
}
