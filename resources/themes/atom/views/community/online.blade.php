<x-app-layout>
    @push('title', __('Who is online'))

    <div class="col-span-12 flex flex-col gap-y-3">
        <x-content.content-card icon="hotel-icon" classes="border dark:border-gray-900">
            <x-slot:title>{{ __('Who is online') }}</x-slot:title>
            <x-slot:under-title>{{ trans_choice(':count player online right now|:count players online right now', $total) }}</x-slot:under-title>

            @if ($players->isEmpty())
                <p class="px-2 text-sm text-gray-600 dark:text-gray-300">{{ __('Nobody is online right now. Be the first!') }}</p>
            @else
                <div style="display:grid;gap:.5rem;grid-template-columns:repeat(auto-fill,minmax(230px,1fr))" class="px-2">
                    @foreach ($players as $player)
                        <a href="{{ route('home.show', $player->username) }}" class="flex items-center gap-x-3 rounded bg-gray-100 p-2 transition hover:ring-2 hover:ring-[#eeb425] dark:bg-gray-700">
                            <img class="h-12 w-12 shrink-0 object-none object-top" loading="lazy" alt=""
                                 src="{{ setting('avatar_imager') }}{{ $player->look }}&headonly=1&size=m&direction=2&head_direction=3&gesture=sml">
                            <span class="min-w-0">
                                <span class="block truncate text-sm font-semibold dark:text-gray-100">{{ $player->username }}</span>
                                <span class="block truncate text-xs text-gray-500 dark:text-gray-400">{{ $player->motto ?: '-' }}</span>
                            </span>
                        </a>
                    @endforeach
                </div>

                @if ($total > $players->count())
                    <p class="mt-3 px-2 text-xs text-gray-500 dark:text-gray-400">{{ __('Showing :shown of :total players.', ['shown' => $players->count(), 'total' => $total]) }}</p>
                @endif
            @endif
        </x-content.content-card>
    </div>
</x-app-layout>
