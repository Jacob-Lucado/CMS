<x-app-layout>
    @push('title', __('Friends'))

    @php
        $card = 'flex items-center gap-x-3 rounded bg-gray-100 p-2 dark:bg-gray-700';
        $head = fn ($friend) => setting('avatar_imager') . $friend->look . '&headonly=1&size=m&direction=2&head_direction=3&gesture=sml';
        $button = 'rounded border-2 px-3 py-1 text-xs font-semibold';
    @endphp

    <div class="col-span-12 flex flex-col gap-y-3">
        <x-content.content-card icon="friends-icon" classes="border dark:border-gray-900">
            <x-slot:title>{{ __('Friends') }}</x-slot:title>
            <x-slot:under-title>{{ __('Your friend list is the same one you see in the hotel.') }}</x-slot:under-title>

            <form method="POST" action="{{ route('friends.store') }}" class="mb-4 flex flex-wrap gap-2 px-2">
                @csrf
                <input type="text" name="username" required maxlength="50" value="{{ old('username') }}" placeholder="{{ __('Add a friend by name') }}"
                       class="min-w-[220px] flex-1 rounded border-2 border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100">
                <button type="submit" class="rounded border-2 border-green-700 bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700">{{ __('Send request') }}</button>
            </form>

            @if ($incoming->isNotEmpty())
                <h3 class="mb-2 px-2 text-sm font-semibold dark:text-gray-100">{{ __('Friend requests') }} <span class="ml-1 rounded-full bg-red-500 px-1.5 text-[11px] font-bold text-white">{{ $incoming->count() }}</span></h3>
                <div style="display:grid;gap:.5rem;grid-template-columns:repeat(auto-fill,minmax(320px,1fr))" class="mb-4 px-2">
                    @foreach ($incoming as $friend)
                        <div class="{{ $card }}">
                            <img class="h-12 w-12 shrink-0 object-none object-top" loading="lazy" alt="" src="{{ $head($friend) }}">
                            <a href="{{ route('home.show', $friend->username) }}" class="min-w-0 flex-1 truncate text-sm font-semibold dark:text-gray-100">{{ $friend->username }}</a>
                            <form method="POST" action="{{ route('friends.accept', $friend->id) }}">@csrf<button class="{{ $button }} border-green-700 bg-green-600 text-white hover:bg-green-700">{{ __('Accept') }}</button></form>
                            <form method="POST" action="{{ route('friends.decline', $friend->id) }}">@csrf<button class="{{ $button }} border-gray-300 bg-white text-gray-800 hover:bg-gray-200 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100">{{ __('Decline') }}</button></form>
                        </div>
                    @endforeach
                </div>
            @endif

            <h3 class="mb-2 px-2 text-sm font-semibold dark:text-gray-100">
                {{ trans_choice(':count friend|:count friends', $friends->count()) }}
                <span class="font-normal text-gray-500 dark:text-gray-400">· {{ __(':count online', ['count' => $friends->where('online', true)->count()]) }}</span>
            </h3>

            @if ($friends->isEmpty())
                <p class="px-2 text-sm text-gray-600 dark:text-gray-300">{{ __('No friends yet. Add someone by name above, or find people on the Who is online page.') }}</p>
            @else
                <div style="display:grid;gap:.5rem;grid-template-columns:repeat(auto-fill,minmax(320px,1fr))" class="px-2">
                    @foreach ($friends as $friend)
                        <div class="{{ $card }}" x-data="{ confirm: false }">
                            <img class="h-12 w-12 shrink-0 object-none object-top" loading="lazy" alt="" src="{{ $head($friend) }}">
                            <a href="{{ route('home.show', $friend->username) }}" class="min-w-0 flex-1">
                                <span class="flex items-center gap-1.5 truncate text-sm font-semibold dark:text-gray-100">
                                    <span class="inline-block h-2 w-2 shrink-0 rounded-full {{ $friend->online ? 'bg-green-500' : 'bg-gray-400' }}" aria-hidden="true"></span>
                                    {{ $friend->username }}
                                </span>
                                <span class="block truncate text-xs text-gray-500 dark:text-gray-400">
                                    {{ $friend->online ? __('Online now') : ($friend->last_online ? __('Last seen :when', ['when' => \Illuminate\Support\Carbon::parse($friend->last_online)->diffForHumans()]) : __('Offline')) }}
                                </span>
                            </a>
                            <button type="button" x-show="!confirm" x-on:click="confirm = true" class="{{ $button }} border-gray-300 bg-white text-gray-800 hover:bg-gray-200 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100" title="{{ __('Remove friend') }}">{{ __('Remove') }}</button>
                            <form x-show="confirm" x-cloak method="POST" action="{{ route('friends.destroy', $friend->id) }}">@csrf @method('DELETE')<button class="{{ $button }} border-red-700 bg-red-600 text-white hover:bg-red-700">{{ __('Sure?') }}</button></form>
                        </div>
                    @endforeach
                </div>
            @endif

            @if ($outgoing->isNotEmpty())
                <p class="mt-4 px-2 text-xs text-gray-500 dark:text-gray-400">{{ __('Waiting for an answer from: :names', ['names' => $outgoing->pluck('username')->join(', ')]) }}</p>
            @endif
        </x-content.content-card>
    </div>
</x-app-layout>
