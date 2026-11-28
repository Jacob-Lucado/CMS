<x-app-layout>
    @push('title', __('Hotel status'))

    <div class="col-span-12 flex flex-col gap-y-3">
        <x-content.content-card icon="hotel-icon" classes="border dark:border-gray-900">
            <x-slot:title>{{ __('Hotel status') }}</x-slot:title>
            <x-slot:under-title>{{ __('How busy :hotel is right now.', ['hotel' => setting('hotel_name')]) }}</x-slot:under-title>

            @php
                $tiles = array_filter([
                    [__('Players online'), number_format($online), $online > 0 ? __('The hotel is open') : __('Quiet right now')],
                    $stats['inRooms'] !== null ? [__('Players in rooms'), number_format($stats['inRooms']), null] : null,
                    $stats['rooms'] !== null ? [__('Rooms created'), number_format($stats['rooms']), null] : null,
                    [__('Registered players'), number_format($stats['players']), null],
                ]);
            @endphp

            <div style="display:grid;gap:.75rem;grid-template-columns:repeat(auto-fit,minmax(200px,1fr))" class="px-2">
                @foreach ($tiles as [$label, $value, $note])
                    <div class="rounded bg-gray-100 p-4 dark:bg-gray-700">
                        <p class="text-xs font-semibold uppercase text-gray-500 dark:text-gray-400">{{ $label }}</p>
                        <p class="mt-1 text-3xl font-bold dark:text-gray-100">{{ $value }}</p>
                        @if ($note)
                            <p class="mt-1 text-xs font-semibold text-green-700 dark:text-green-400">{{ $note }}</p>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="mt-4 flex flex-wrap gap-2 px-2">
                <a href="{{ route('online.index') }}" class="rounded border-2 border-gray-300 bg-gray-100 px-4 py-2 text-sm font-semibold text-gray-800 hover:bg-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">{{ __('Who is online') }}</a>
                <a href="{{ route('rooms.index') }}" class="rounded border-2 border-gray-300 bg-gray-100 px-4 py-2 text-sm font-semibold text-gray-800 hover:bg-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">{{ __('Browse rooms') }}</a>
            </div>
        </x-content.content-card>
    </div>
</x-app-layout>
