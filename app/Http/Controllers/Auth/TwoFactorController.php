<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use PragmaRX\Google2FA\Google2FA;

/** TOTP challenge shown to admin users who enabled two-factor authentication. */
class TwoFactorController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        if (! $request->user()->hasTwoFactorEnabled() || $request->session()->get('2fa_passed')) {
            return redirect('/'.config('portal.admin_path'));
        }

        return view('auth.two-factor-challenge');
    }

    public function verify(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'digits:6']]);

        if (! (new Google2FA)->verifyKey($request->user()->two_factor_secret, $request->input('code'), 1)) {
            return back()->withErrors(['code' => 'The code is invalid.']);
        }

        $request->session()->put('2fa_passed', true);

        return redirect()->intended('/'.config('portal.admin_path'));
    }
}
