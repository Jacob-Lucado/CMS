@props(['buttonClass' => 'los-btn gray'])

@inject('guests', 'App\Services\Auth\GuestAccounts')

@if ($guests->enabled())
    <form class="guest-entry" method="POST" action="{{ route('guest.store') }}">
        @csrf

        @if (setting('google_recaptcha_enabled'))
            <div class="g-recaptcha" data-sitekey="{{ config('habbo.site.recaptcha_site_key') }}"></div>
        @endif

        @if (setting('cloudflare_turnstile_enabled'))
            <x-turnstile />
        @endif

        <div class="guest-entry__row">
            <button type="submit" class="{{ $buttonClass }}">{{ __('Enter as a guest') }}</button>
            <span class="guest-entry__note">
                {{ trans_choice('Just looking? Jump in with no sign-up. Your visit lasts :count hour.|Just looking? Jump in with no sign-up. Your visit lasts :count hours.', $guests->hours()) }}
            </span>
        </div>

        @error('guest', 'guest')
            <p class="guest-entry__error">{{ $message }}</p>
        @enderror
    </form>

    @once
        <style>
            .guest-entry { display: flex; flex-direction: column; gap: 0.5rem; margin-top: 0.75rem; }
            .guest-entry__row { display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem 0.9rem; }
            .guest-entry__note { font-size: 0.85rem; opacity: 0.85; }
            .guest-entry__error { color: #ef4444; font-size: 0.85rem; }
        </style>
    @endonce
@endif
