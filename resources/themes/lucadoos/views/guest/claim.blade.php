<x-app-layout>
    @push('title', __('Save your progress'))

    <div class="col-span-12">
        <section class="los-setup">
            <aside class="los-setup-side">
                <img class="los-setup-avatar" alt=""
                     src="{{ setting('avatar_imager') }}{{ $player->look }}&direction=2&head_direction=3&gesture=sml&action=wav&size=l">
                <h2>{{ __('Keep everything from your visit') }}</h2>
                <ul class="los-perks">
                    <li>{{ __('Your look, badges and achievements stay with you') }}</li>
                    <li>{{ __(':credits credits to start with', ['credits' => number_format((int) (setting('start_credits') ?: 1000))]) }}</li>
                    <li>{{ __('Your own rooms to build and decorate') }}</li>
                    <li>{{ __('Trade, send gifts, make friends and join groups') }}</li>
                    <li>{{ __('No time limit, ever') }}</li>
                </ul>
            </aside>

            <div class="los-setup-main">
                <header>
                    <h1>{{ __('Make it your account') }}</h1>
                    <p>
                        {{ __('Your guest visit ends in') }}
                        <strong data-guest-countdown="{{ $expiresAt->getTimestamp() }}">{{ $expiresAt->diffForHumans(syntax: \Carbon\CarbonInterface::DIFF_ABSOLUTE) }}</strong>.
                        {{ __('Pick a name and a password and nothing gets deleted.') }}
                    </p>
                </header>

                @error('registration')
                    <p class="los-alert">{{ $message }}</p>
                @enderror

                <form method="POST" action="{{ route('guest.claim.store') }}" class="los-form">
                    @csrf

                    <div class="los-field">
                        <x-form.label for="username">{{ __('Hotel name') }}</x-form.label>
                        <x-form.input error-bag="default" name="username" type="text" placeholder="{{ __('Pick the name other players will see') }}" value="{{ old('username') }}" />
                    </div>

                    <div class="los-field">
                        <x-form.label for="mail">{{ __('Email') }}</x-form.label>
                        <x-form.input error-bag="default" name="mail" type="email" placeholder="{{ __('For password resets, never shown to anyone') }}" value="{{ old('mail') }}" :autofocus="false" />
                    </div>

                    <div class="los-field-row">
                        <div class="los-field">
                            <x-form.label for="password">{{ __('Password') }}</x-form.label>
                            <x-form.input error-bag="default" name="password" type="password" placeholder="{{ __('At least 8 characters') }}" :autofocus="false" />
                        </div>

                        <div class="los-field">
                            <x-form.label for="password_confirmation">{{ __('Repeat password') }}</x-form.label>
                            <x-form.input error-bag="default" name="password_confirmation" type="password" placeholder="{{ __('Same as above') }}" :autofocus="false" />
                        </div>
                    </div>

                    <label class="los-check">
                        <input type="checkbox" name="terms" @checked(old('terms'))>
                        <span>{!! __('I agree to the :rules', ['rules' => '<a href="' . e(route('help-center.rules.index')) . '" data-los-open>' . e(__('hotel rules')) . '</a>']) !!}</span>
                    </label>
                    @error('terms')
                        <p class="los-alert">{{ $message }}</p>
                    @enderror

                    @if (setting('google_recaptcha_enabled'))
                        <div class="g-recaptcha" data-sitekey="{{ config('habbo.site.recaptcha_site_key') }}"></div>
                    @endif

                    @if (setting('cloudflare_turnstile_enabled'))
                        <x-turnstile />
                    @endif

                    <button type="submit" class="los-btn full">{{ __('Save my account') }}</button>
                </form>

                <p class="los-setup-foot">
                    {{ __('Not yet?') }}
                    <a href="{{ route('nitro-client') }}" data-turbolinks="false">{{ __('Back to the hotel') }}</a>
                </p>
            </div>
        </section>
    </div>
</x-app-layout>
