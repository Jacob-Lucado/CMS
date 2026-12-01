@auth
    @inject('guests', 'App\Services\Auth\GuestAccounts')
    @php($guestEndsAt = $guests->expiresAt(auth()->user()))

    @if ($guestEndsAt !== null)
        <div class="guest-banner" role="status">
            <span class="guest-banner__clock" aria-hidden="true">⏳</span>
            <span class="guest-banner__text">
                {{ __('You are visiting as a guest.') }}
                <strong data-guest-countdown="{{ $guestEndsAt->getTimestamp() }}">{{ $guestEndsAt->diffForHumans(syntax: \Carbon\CarbonInterface::DIFF_ABSOLUTE) }}</strong>
                {{ __('left before your look, badges and progress are deleted.') }}
            </span>
            <a class="guest-banner__cta" href="{{ route('guest.claim') }}">{{ __('Save my progress') }}</a>
        </div>

        <style>
            .guest-banner {
                position: relative;
                z-index: 40;
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: center;
                gap: 0.5rem 0.9rem;
                padding: 0.6rem 1rem;
                background: linear-gradient(90deg, #1f2937, #3b2f63);
                color: #fff;
                font-size: 0.9rem;
                text-align: center;
            }

            .guest-banner__text strong {
                color: #ffd76a;
                font-variant-numeric: tabular-nums;
            }

            .guest-banner__cta {
                padding: 0.35rem 0.9rem;
                border-radius: 999px;
                background: #ffc638;
                color: #1f2937;
                font-weight: 700;
                white-space: nowrap;
            }

            .guest-banner__cta:hover {
                background: #ffd76a;
            }
        </style>
    @endif
@endauth

@once
    <script>
        // Counts every guest timer on the page down to the second.
        (() => {
            const pad = (value) => String(value).padStart(2, '0');
            const tick = () => {
                document.querySelectorAll('[data-guest-countdown]').forEach((element) => {
                    const left = Math.max(0, Number(element.dataset.guestCountdown) - Math.floor(Date.now() / 1000));
                    const hours = Math.floor(left / 3600);
                    const minutes = Math.floor((left % 3600) / 60);

                    element.textContent = hours > 0 ? `${hours}:${pad(minutes)}:${pad(left % 60)}` : `${minutes}:${pad(left % 60)}`;
                });
            };

            tick();
            setInterval(tick, 1000);
        })();
    </script>
@endonce
