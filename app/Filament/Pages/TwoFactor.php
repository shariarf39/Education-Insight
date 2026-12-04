<?php

namespace App\Filament\Pages;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use PragmaRX\Google2FA\Google2FA;

/** Let each admin user enable TOTP two-factor authentication (Google Authenticator, Authy…). */
class TwoFactor extends Page
{
    use \App\Filament\Concerns\TranslatesPageLabels;
    protected static ?string $navigationIcon = 'heroicon-o-lock-closed';

    protected static ?string $navigationGroup = 'Users';

    protected static ?string $navigationLabel = 'My 2FA security';

    protected static ?string $title = 'Two-factor authentication';

    protected static ?int $navigationSort = 3;

    protected static string $view = 'filament.pages.two-factor';

    public ?string $pendingSecret = null;

    public string $code = '';

    public function enable(): void
    {
        $this->pendingSecret = (new Google2FA)->generateSecretKey();
    }

    public function qrSvg(): ?string
    {
        if (! $this->pendingSecret) {
            return null;
        }
        $url = (new Google2FA)->getQRCodeUrl('Education Insight 24/7', auth()->user()->email, $this->pendingSecret);

        return (new Writer(new ImageRenderer(new RendererStyle(200), new SvgImageBackEnd)))->writeString($url);
    }

    public function confirm(): void
    {
        $this->validate(['code' => 'required|digits:6']);
        if (! $this->pendingSecret || ! (new Google2FA)->verifyKey($this->pendingSecret, $this->code, 1)) {
            $this->addError('code', 'Invalid code, try again.');

            return;
        }
        auth()->user()->forceFill(['two_factor_secret' => $this->pendingSecret, 'two_factor_confirmed_at' => now()])->save();
        session()->put('2fa_passed', true);
        $this->pendingSecret = null;
        $this->code = '';
        Notification::make()->success()->title(__('Two-factor authentication enabled'))->send();
    }

    public function disable(): void
    {
        auth()->user()->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null])->save();
        Notification::make()->warning()->title(__('Two-factor authentication disabled'))->send();
    }
}
