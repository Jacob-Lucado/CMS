<x-app-layout>
    @push('title', __('Save your progress'))

    <div class="col-span-12">
        <x-content.content-card icon="hotel-icon" classes="flex flex-col gap-y-8">
            <x-slot:title>
                {{ __('Make it your account') }}
            </x-slot:title>

            <x-slot:under-title>
                {{ __('Your guest visit ends in') }}
                <strong data-guest-countdown="{{ $expiresAt->getTimestamp() }}">{{ $expiresAt->diffForHumans(syntax: \Carbon\CarbonInterface::DIFF_ABSOLUTE) }}</strong>.
                {{ __('Pick a name and a password and nothing gets deleted. You keep your look, badges and achievements, and get :credits credits to start.', ['credits' => number_format((int) (setting('start_credits') ?: 1000))]) }}
            </x-slot:under-title>

            <div class="w-full lg:w-[420px]">
                @error('registration')
                    <p class="mb-4 text-sm text-red-500">{{ $message }}</p>
                @enderror

                <form method="POST" action="{{ route('guest.claim.store') }}" class="flex flex-col gap-y-4">
                    @csrf

                    <div>
                        <x-form.label for="username">{{ __('Username') }}</x-form.label>
                        <x-form.input error-bag="default" name="username" type="text" value="{{ old('username') }}" placeholder="{{ __('Username') }}" :autofocus="true" />
                    </div>

                    <div>
                        <x-form.label for="mail">{{ __('Email') }}</x-form.label>
                        <x-form.input error-bag="default" name="mail" type="email" value="{{ old('mail') }}" placeholder="{{ __('Enter your email') }}" />
                    </div>

                    <div>
                        <x-form.label for="password">{{ __('Password') }}</x-form.label>
                        <x-form.input error-bag="default" name="password" type="password" placeholder="{{ __('Password') }}" />
                    </div>

                    <div>
                        <x-form.label for="password_confirmation">{{ __('Repeat password') }}</x-form.label>
                        <x-form.input error-bag="default" name="password_confirmation" type="password" placeholder="{{ __('Repeat password') }}" />
                    </div>

                    <label class="flex items-center gap-x-2 text-sm dark:text-gray-200">
                        <input type="checkbox" name="terms" @checked(old('terms'))>
                        <span>{{ __('I agree to the hotel rules') }}</span>
                    </label>
                    @error('terms')
                        <p class="text-xs text-red-500">{{ $message }}</p>
                    @enderror

                    @if (setting('google_recaptcha_enabled'))
                        <div class="g-recaptcha" data-sitekey="{{ config('habbo.site.recaptcha_site_key') }}"></div>
                    @endif

                    @if (setting('cloudflare_turnstile_enabled'))
                        <x-turnstile />
                    @endif

                    <x-form.primary-button>{{ __('Save my account') }}</x-form.primary-button>
                </form>
            </div>
        </x-content.content-card>
    </div>
</x-app-layout>
