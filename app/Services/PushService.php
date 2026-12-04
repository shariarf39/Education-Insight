<?php

namespace App\Services;

use App\Models\PushNotification;
use Illuminate\Support\Facades\Http;

/**
 * Web push through OneSignal (REST API). Configure ONESIGNAL_APP_ID and
 * ONESIGNAL_REST_API_KEY in .env.
 */
class PushService
{
    public function isConfigured(): bool
    {
        return filled(config('services.onesignal.app_id')) && filled(config('services.onesignal.rest_api_key'));
    }

    public function send(PushNotification $notification): bool
    {
        if (! $this->isConfigured()) {
            $notification->update(['status' => 'failed', 'response' => 'OneSignal keys are not configured.']);

            return false;
        }

        $response = Http::withHeaders(['Authorization' => 'Key '.config('services.onesignal.rest_api_key')])
            ->timeout(15)
            ->post('https://api.onesignal.com/notifications', [
                'app_id' => config('services.onesignal.app_id'),
                'included_segments' => ['Total Subscriptions'],
                'headings' => ['en' => $notification->title],
                'contents' => ['en' => $notification->message],
                'url' => $notification->url ?: $notification->post?->url() ?: url('/'),
            ]);

        $notification->update([
            'status' => $response->successful() ? 'sent' : 'failed',
            'response' => $response->body(),
            'sent_at' => $response->successful() ? now() : null,
        ]);

        return $response->successful();
    }
}
