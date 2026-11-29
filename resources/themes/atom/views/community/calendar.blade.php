<x-app-layout>
    @push('title', __('Calendar'))

    <div class="col-span-12 flex flex-col gap-y-3">
        <x-content.content-card icon="currency-icon" classes="border dark:border-gray-900" :manage="\App\Filament\Resources\Hotel\Calendars\CalendarResource::getUrl(panel: 'housekeeping')">
            <x-slot:title>{{ $campaign ? $campaign->name : __('Calendar') }}</x-slot:title>
            <x-slot:under-title>{{ __('Open a door each day for a prize. It is the same calendar as in the hotel.') }}</x-slot:under-title>

            @if (! $campaign)
                <p class="px-2 text-sm text-gray-600 dark:text-gray-300">{{ __('There is no calendar running right now. Check back for the next event.') }}</p>
            @else
                @if ($campaign->lock_expired)
                    <p class="mb-3 px-2 text-xs text-gray-500 dark:text-gray-400">{{ __('Missed a day? You can still open the last two days. Older doors close for good.') }}</p>
                @endif

                <div style="display:grid;gap:.6rem;grid-template-columns:repeat(auto-fill,minmax(112px,1fr))" class="px-2">
                    @foreach ($doors as $door)
                        @php($label = $door['date']->format('M j'))
                        @if ($door['state'] === 'open')
                            <form method="POST" action="{{ route('calendar.open', $door['day']) }}">
                                @csrf
                                <button type="submit" class="flex h-28 w-full flex-col items-center justify-center rounded border-2 border-[#b8860b] bg-[#eeb425] p-2 text-black shadow transition hover:-translate-y-0.5 hover:shadow-lg {{ $door['day'] === $today ? 'ring-4 ring-[#eeb425]/40' : '' }}">
                                    <span class="text-3xl font-bold">{{ $door['day'] + 1 }}</span>
                                    <span class="text-xs font-semibold">{{ $door['day'] === $today ? __('Open today') : __('Open') }}</span>
                                </button>
                            </form>
                        @elseif ($door['state'] === 'opened')
                            <div class="flex h-28 flex-col items-center justify-center rounded border-2 border-green-700 bg-green-50 p-2 text-center dark:border-green-600 dark:bg-green-950">
                                <span class="text-lg font-bold text-green-800 dark:text-green-300">{{ $door['day'] + 1 }}</span>
                                <span class="mt-1 line-clamp-3 text-xs text-green-900 dark:text-green-200" title="{{ $door['reward'] }}">{{ $door['reward'] }}</span>
                            </div>
                        @else
                            <div class="flex h-28 flex-col items-center justify-center rounded border-2 border-gray-300 bg-gray-100 p-2 text-gray-500 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-400">
                                <span class="text-2xl font-bold">{{ $door['day'] + 1 }}</span>
                                <span class="text-xs">{{ $door['state'] === 'missed' ? __('Missed') : $label }}</span>
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif
        </x-content.content-card>
    </div>
</x-app-layout>
