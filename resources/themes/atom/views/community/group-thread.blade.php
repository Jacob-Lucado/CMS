<x-app-layout>
    @push('title', $thread->title)

    @php
        $input = 'w-full rounded border-2 border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100';
        $small = 'rounded border-2 border-gray-300 bg-white px-2 py-0.5 text-xs font-semibold text-gray-800 hover:bg-gray-200 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100';
        $action = route('groups.threads.moderate', [$thread->group_id, $thread->id]);
    @endphp

    <div class="col-span-12 flex flex-col gap-y-3">
        <a href="{{ route('groups.show', $thread->group_id) }}" class="flex items-center gap-2 text-sm font-semibold text-[#2f86b8]">
            <img src="{{ \App\Support\GroupCrest::dataUri($thread->group_badge, $thread->group_name) }}" alt="" class="h-6 w-6">
            {{ __('Back to :group', ['group' => $thread->group_name]) }}
        </a>

        <x-content.content-card icon="chat-icon" classes="border dark:border-gray-900">
            <x-slot:title>{{ $thread->title }}</x-slot:title>
            <x-slot:under-title>
                {{ trans_choice(':count post|:count posts', $thread->message_count) }}
                @if ($thread->locked) · {{ __('Locked') }} @endif
                @if ($thread->pinned) · {{ __('Pinned') }} @endif
            </x-slot:under-title>

            @if ($moderates)
                <div class="mb-3 flex flex-wrap gap-2 px-2">
                    @foreach ([$thread->pinned ? 'unpin' : 'pin', $thread->locked ? 'unlock' : 'lock', (int) $thread->state >= 10 ? 'show' : 'hide'] as $do)
                        <form method="POST" action="{{ $action }}">@csrf<input type="hidden" name="action" value="{{ $do }}"><button class="{{ $small }}">{{ ['pin' => __('Pin'), 'unpin' => __('Unpin'), 'lock' => __('Lock'), 'unlock' => __('Unlock'), 'hide' => __('Hide thread'), 'show' => __('Show thread')][$do] }}</button></form>
                    @endforeach
                </div>
            @endif

            <div class="flex flex-col gap-3 px-2">
                @foreach ($messages as $message)
                    <article class="flex gap-3 rounded bg-gray-100 p-3 dark:bg-gray-700">
                        <a href="{{ $message->author_name ? route('home.show', $message->author_name) : '#' }}" class="shrink-0 text-center">
                            <img src="{{ setting('avatar_imager') }}{{ $message->author_look }}&size=m&direction=2&head_direction=3&headonly=1" alt="" loading="lazy" class="h-12 w-12 object-none object-top">
                            <span class="block max-w-[64px] truncate text-xs font-semibold dark:text-gray-100">{{ $message->author_name ?? '-' }}</span>
                        </a>
                        <div class="min-w-0 flex-1">
                            <p class="mb-1 text-xs text-gray-500 dark:text-gray-400">#{{ $message->message_index + 1 }} · {{ \Illuminate\Support\Carbon::parse($message->created_at, 'UTC')->diffForHumans() }}</p>
                            @if ($message->visible)
                                <p class="whitespace-pre-line break-words text-sm dark:text-gray-100 {{ (int) $message->state >= 10 ? 'opacity-60' : '' }}">{{ $message->body }}</p>
                            @else
                                <p class="text-sm italic text-gray-500 dark:text-gray-400">{{ __('Hidden by a moderator') }}</p>
                            @endif
                        </div>
                        @if ($moderates)
                            <form method="POST" action="{{ $action }}" class="shrink-0">@csrf<input type="hidden" name="message" value="{{ $message->id }}"><input type="hidden" name="action" value="{{ (int) $message->state >= 10 ? 'show' : 'hide' }}"><button class="{{ $small }}">{{ (int) $message->state >= 10 ? __('Show') : __('Hide') }}</button></form>
                        @endif
                    </article>
                @endforeach
            </div>
            <div class="mt-3 px-2">{{ $messages->links() }}</div>

            @if ($canReply)
                <form method="POST" action="{{ route('groups.threads.reply', [$thread->group_id, $thread->id]) }}" class="mt-4 space-y-2 px-2">
                    @csrf
                    <textarea name="body" required minlength="10" maxlength="4000" rows="4" placeholder="{{ __('Write a reply') }}" class="{{ $input }}">{{ old('body') }}</textarea>
                    <button type="submit" class="rounded border-2 border-green-700 bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700">{{ __('Reply') }}</button>
                </form>
            @elseif (auth()->check())
                <p class="mt-4 px-2 text-sm text-gray-600 dark:text-gray-300">{{ $thread->locked ? __('This thread is locked.') : __('Only some members can reply in this forum.') }}</p>
            @endif
        </x-content.content-card>
    </div>
</x-app-layout>
