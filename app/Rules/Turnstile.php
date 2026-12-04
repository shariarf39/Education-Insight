<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;

/**
 * Cloudflare Turnstile captcha. Skipped automatically when keys are not configured.
 */
class Turnstile implements ValidationRule
{
    public static function enabled(): bool
    {
        return filled(config('portal.turnstile.secret_key')) && filled(config('portal.turnstile.site_key'));
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::enabled()) {
            return;
        }
        $ok = rescue(fn () => Http::asForm()->timeout(10)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
            'secret' => config('portal.turnstile.secret_key'),
            'response' => $value,
            'remoteip' => request()->ip(),
        ])->json('success'), false);

        if (! $ok) {
            $fail(t('ক্যাপচা যাচাই ব্যর্থ হয়েছে। আবার চেষ্টা করুন।', 'Captcha verification failed. Please try again.'));
        }
    }
}
