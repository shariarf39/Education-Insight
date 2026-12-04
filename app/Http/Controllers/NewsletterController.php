<?php

namespace App\Http\Controllers;

use App\Models\Subscriber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NewsletterController extends Controller
{
    public function subscribe(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email:rfc', 'max:150'],
            'name' => ['nullable', 'string', 'max:80'],
            'website' => ['prohibited'],
        ]);

        $subscriber = Subscriber::firstOrNew(['email' => strtolower($data['email'])]);
        $subscriber->fill(['name' => $data['name'] ?? $subscriber->name, 'is_active' => true, 'unsubscribed_at' => null])->save();

        $message = t('সাবস্ক্রাইব করার জন্য ধন্যবাদ!', 'Thanks for subscribing!');

        return $request->expectsJson()
            ? response()->json(['message' => $message])
            : back()->with('newsletter_status', $message);
    }

    public function unsubscribe(string $token): View
    {
        $subscriber = Subscriber::where('token', $token)->firstOrFail();
        $subscriber->update(['is_active' => false, 'unsubscribed_at' => now()]);

        return view('public.message', [
            'title' => t('আনসাবস্ক্রাইব সম্পন্ন', 'Unsubscribed'),
            'message' => t('আপনাকে নিউজলেটার তালিকা থেকে সরিয়ে দেওয়া হয়েছে।', 'You have been removed from the newsletter list.'),
        ]);
    }
}
