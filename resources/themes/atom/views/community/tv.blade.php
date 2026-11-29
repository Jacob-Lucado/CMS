<x-app-layout>
    @push('title', __('TV playlist'))

    <div class="col-span-12 flex flex-col gap-y-3">
        <x-content.content-card :manage="\App\Filament\Resources\Hotel\TvPlaylist\TvPlaylistResource::getUrl(panel: 'housekeeping')" icon="hotel-icon" classes="border dark:border-gray-900">
            <x-slot:title>{{ __('TV playlist') }}</x-slot:title>
            <x-slot:under-title>{{ __('The videos players can pick on a Video Screen in the hotel.') }}</x-slot:under-title>

            @auth
                <form method="POST" action="{{ route('tv.store') }}" class="mb-4 flex flex-wrap items-start gap-2 px-2">
                    @csrf
                    <div class="min-w-[260px] flex-1">
                        <input type="text" name="link" value="{{ old('link') }}" required maxlength="300"
                               placeholder="{{ __('Paste a YouTube link') }}"
                               class="w-full rounded border-2 border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100">
                        @error('link')
                            <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="rounded border-2 border-green-700 bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700">{{ __('Add to the playlist') }}</button>
                </form>
            @else
                <p class="mb-4 px-2 text-sm text-gray-600 dark:text-gray-300">{{ __('Sign in to add your own picks.') }}</p>
            @endauth

            @if ($entries->isEmpty())
                <p class="px-2 text-sm text-gray-600 dark:text-gray-300">{{ __('Nothing on the playlist yet.') }}</p>
            @else
                <div style="display:grid;gap:.75rem;grid-template-columns:repeat(auto-fill,minmax(240px,1fr))" class="px-2">
                    @foreach ($entries as $entry)
                        <div class="relative">
                            <a href="https://www.youtube.com/watch?v={{ $entry->youtube_id }}" target="_blank" rel="noopener"
                               class="block overflow-hidden rounded bg-gray-100 transition hover:ring-2 hover:ring-[#eeb425] dark:bg-gray-700">
                                <img src="{{ $entry->thumbnail() }}" alt="" loading="lazy" class="h-36 w-full object-cover">
                                <span class="block p-3">
                                    <span class="block truncate text-sm font-semibold dark:text-gray-100">{{ $entry->title }}</span>
                                    <span class="block truncate text-xs text-gray-500 dark:text-gray-400">{{ $entry->description }}</span>
                                </span>
                            </a>
                            @if (auth()->user()?->isHotelAdmin())
                                <form method="POST" action="{{ route('tv.destroy', $entry->id) }}" class="absolute right-2 top-2" onsubmit="return confirm('{{ __('Remove this video from the playlist?') }}')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded bg-red-600 px-2 py-1 text-xs font-semibold text-white hover:bg-red-700">{{ __('Delete') }}</button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>

                <div class="mt-3 px-2">{{ $entries->links() }}</div>
            @endif
        </x-content.content-card>
    </div>
</x-app-layout>
