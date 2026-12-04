@guest
    <div class="ei-login-foot">
        <a href="{{ url('/') }}">← {{ __('Back to website') }}</a>
        &nbsp;·&nbsp;
        <a href="{{ route('admin.locale', app()->getLocale() === 'bn' ? 'en' : 'bn') }}">{{ app()->getLocale() === 'bn' ? 'English' : 'বাংলা' }}</a>
    </div>
@endguest
