<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

/** Google login for reader accounts. */
class SocialAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        abort_unless(config('services.google.client_id'), 404);

        return Socialite::driver('google')->redirect();
    }

    public function callback(): RedirectResponse
    {
        abort_unless(config('services.google.client_id'), 404);
        $google = Socialite::driver('google')->user();

        $user = User::where('google_id', $google->getId())->orWhere('email', $google->getEmail())->first();
        if ($user && $user->type === 'staff') {
            // Staff must sign in through the admin panel (password + 2FA).
            return redirect()->route('login')->withErrors(['email' => 'Staff accounts must use the admin login.']);
        }

        $user ??= User::create([
            'name' => $google->getName() ?: 'Reader',
            'email' => $google->getEmail(),
            'type' => 'reader',
        ]);
        $user->forceFill(['google_id' => $google->getId(), 'email_verified_at' => $user->email_verified_at ?? now()])->save();

        Auth::login($user, true);

        return redirect()->intended(route('dashboard'));
    }
}
