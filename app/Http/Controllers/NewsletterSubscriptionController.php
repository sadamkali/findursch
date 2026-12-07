<?php

namespace App\Http\Controllers;

use App\Models\NewsletterSubscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class NewsletterSubscriptionController extends Controller
{
    private const INTERESTS = [
        'nursery-primary',
        'secondary',
        'university',
        'scholarships',
        'jobs',
    ];

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email:rfc', 'max:254'],
            'interests' => ['nullable', 'array', 'max:5'],
            'interests.*' => ['string', Rule::in(self::INTERESTS)],
        ]);

        $email = mb_strtolower(trim($validated['email']));
        $subscriber = NewsletterSubscriber::query()->firstOrNew(['email' => $email]);

        if (! $subscriber->unsubscribe_token) {
            $subscriber->unsubscribe_token = Str::random(48);
        }

        $subscriber->interests = array_values(array_unique($validated['interests'] ?? []));
        $subscriber->status = 'subscribed';
        $subscriber->subscribed_at = now();
        $subscriber->unsubscribed_at = null;
        $subscriber->save();

        return back()
            ->with('newsletter_success', 'Thanks. You are subscribed to FindURSCH updates.')
            ->with('newsletter_unsubscribe_url', route('newsletter.unsubscribe', $subscriber->unsubscribe_token));
    }

    public function unsubscribe(string $token): RedirectResponse
    {
        $subscriber = NewsletterSubscriber::query()
            ->where('unsubscribe_token', $token)
            ->firstOrFail();

        $subscriber->forceFill([
            'status' => 'unsubscribed',
            'unsubscribed_at' => now(),
        ])->save();

        return redirect()
            ->route('home')
            ->with('newsletter_status', 'Your FindURSCH newsletter subscription has been cancelled.');
    }
}
