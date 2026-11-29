<x-app-layout>
    @push('title', $group->name)

    @php
        $head = fn ($look) => setting('avatar_imager') . $look . '&headonly=1&size=s&direction=2&head_direction=3';
        $input = 'w-full rounded border-2 border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100';
    @endphp

    <style>
        .group-layout { display: grid; gap: .75rem; grid-template-columns: minmax(0, 2fr) minmax(260px, 1fr); align-items: start; }
        @media (max-width: 900px) { .group-layout { grid-template-columns: 1fr; } }
    </style>

    <div class="group-layout col-span-12">
        <div class="flex min-w-0 flex-col gap-y-3">
            <x-content.content-card icon="friends-icon" classes="border dark:border-gray-900">
                <x-slot:title>{{ $group->name }}</x-slot:title>
                <x-slot:under-title>{{ __('Made by :name', ['name' => $group->owner_name ?? '-']) }}@if ($group->created) · {{ \Illuminate\Support\Carbon::parse($group->created)->toFormattedDateString() }}@endif</x-slot:under-title>

                <div class="flex gap-4 px-2">
                    <img src="{{ \App\Support\GroupCrest::dataUri($group->badge, $group->name) }}" alt="" class="h-[78px] w-[78px] shrink-0">
                    <div class="min-w-0">
                        <p class="whitespace-pre-line text-sm dark:text-gray-200">{{ $group->desc ?: __('No description.') }}</p>
                        <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                            {{ trans_choice(':count member|:count members', $members->total()) }} ·
                            {{ match ((string) $group->state) { '0' => __('Anyone can join'), '1' => __('Ask to join'), default => __('Invite only') } }}
                        </p>
                        @if ($group->room_id && $group->room_name)
                            <a href="{{ route('nitro-client', ['room' => $group->room_id]) }}" data-turbolinks="false"
                               class="mt-3 inline-block rounded border-2 border-green-700 bg-green-600 px-3 py-1 text-xs font-semibold text-white hover:bg-green-700">{{ __('Visit :room', ['room' => $group->room_name]) }}</a>
                        @endif
                    </div>
                </div>
            </x-content.content-card>

            @if ($forum)
                <x-content.content-card icon="chat-icon" classes="border dark:border-gray-900">
                    <x-slot:title>{{ __('Forum') }}</x-slot:title>
                    <x-slot:under-title>{{ __('The same forum you see in the hotel.') }}</x-slot:under-title>

                    @if (! $readable)
                        <p class="px-2 text-sm text-gray-600 dark:text-gray-300">{{ __('Only members can read this forum.') }}</p>
                    @else
                        @if ($canStart)
                            <details class="mb-3 px-2" @if ($errors->any()) open @endif>
                                <summary class="cursor-pointer text-sm font-semibold text-[#2f86b8]">{{ __('Start a thread') }}</summary>
                                <form method="POST" action="{{ route('groups.threads.store', $group->id) }}" class="mt-2 space-y-2">
                                    @csrf
                                    <input type="text" name="title" required minlength="10" maxlength="120" value="{{ old('title') }}" placeholder="{{ __('Title') }}" class="{{ $input }}">
                                    <textarea name="body" required minlength="10" maxlength="4000" rows="4" placeholder="{{ __('Write your first message') }}" class="{{ $input }}">{{ old('body') }}</textarea>
                                    <button type="submit" class="rounded border-2 border-green-700 bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700">{{ __('Post thread') }}</button>
                                </form>
                            </details>
                        @endif

                        @if ($threads->isEmpty())
                            <p class="px-2 text-sm text-gray-600 dark:text-gray-300">{{ __('No threads yet.') }}</p>
                        @else
                            <div class="divide-y divide-gray-200 px-2 dark:divide-gray-700">
                                @foreach ($threads as $thread)
                                    <a href="{{ route('groups.thread', [$group->id, $thread->id]) }}" class="flex items-center gap-3 py-2 hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-sm font-semibold dark:text-gray-100">
                                                @if ($thread->pinned) <span class="mr-1 rounded bg-[#eeb425] px-1 text-[10px] font-bold uppercase text-black">{{ __('Pinned') }}</span> @endif
                                                @if ($thread->locked) <span class="mr-1 rounded bg-gray-500 px-1 text-[10px] font-bold uppercase text-white">{{ __('Locked') }}</span> @endif
                                                {{ $thread->visible ? $thread->title : __('Hidden by a moderator') }}
                                            </span>
                                            <span class="block truncate text-xs text-gray-500 dark:text-gray-400">
                                                {{ __('by :name', ['name' => $thread->author_name ?? '-']) }}
                                                @if ($thread->last_author) · {{ __('last post by :name :when', ['name' => $thread->last_author, 'when' => \Illuminate\Support\Carbon::parse($thread->last_posted, 'UTC')->diffForHumans()]) }} @endif
                                            </span>
                                        </span>
                                        <span class="shrink-0 text-xs text-gray-500 dark:text-gray-400">{{ trans_choice(':count post|:count posts', $thread->message_count) }}</span>
                                    </a>
                                @endforeach
                            </div>
                            <div class="mt-3 px-2">{{ $threads->links() }}</div>
                        @endif
                    @endif
                </x-content.content-card>
            @endif
        </div>

        <x-content.content-card icon="friends-icon" classes="border dark:border-gray-900">
            <x-slot:title>{{ __('Members') }}</x-slot:title>
            <div class="flex flex-col gap-1 px-2">
                @foreach ($members as $member)
                    <a href="{{ route('home.show', $member->username) }}" class="flex items-center gap-2 rounded p-1 hover:bg-gray-100 dark:hover:bg-gray-700">
                        <img src="{{ $head($member->look) }}" alt="" loading="lazy" class="h-8 w-8 object-none object-top">
                        <span class="inline-block h-2 w-2 shrink-0 rounded-full {{ $member->online ? 'bg-green-500' : 'bg-gray-400' }}" aria-hidden="true"></span>
                        <span class="min-w-0 flex-1 truncate text-sm dark:text-gray-100">{{ $member->username }}</span>
                        @if ($member->id === (int) $group->owner_id)
                            <span class="text-[10px] font-bold uppercase text-[#b8860b] dark:text-[#eeb425]">{{ __('Owner') }}</span>
                        @elseif ((string) $member->rank !== '0')
                            <span class="text-[10px] font-bold uppercase text-gray-500 dark:text-gray-400">{{ __('Admin') }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
            <div class="mt-2 px-2">{{ $members->links() }}</div>
        </x-content.content-card>
    </div>
</x-app-layout>
