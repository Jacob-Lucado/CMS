<x-app-layout>
    @push('title', __('Groups'))

    <div class="col-span-12 flex flex-col gap-y-3">
        <x-content.content-card icon="friends-icon" classes="border dark:border-gray-900">
            <x-slot:title>{{ __('Groups') }}</x-slot:title>
            <x-slot:under-title>{{ __('Every group in the hotel. Open one to see its members and forum.') }}</x-slot:under-title>

            <form method="GET" action="{{ route('groups.index') }}" class="mb-4 flex flex-wrap gap-2 px-2">
                <input type="search" name="q" value="{{ $search }}" maxlength="50" placeholder="{{ __('Search groups') }}"
                       class="min-w-[220px] flex-1 rounded border-2 border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100">
                <button type="submit" class="rounded border-2 border-gray-300 bg-gray-100 px-4 py-2 text-sm font-semibold text-gray-800 hover:bg-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">{{ __('Search') }}</button>
            </form>

            @if ($groups->isEmpty())
                <p class="px-2 text-sm text-gray-600 dark:text-gray-300">{{ $search !== '' ? __('No groups match that.') : __('No groups yet. Make one in the hotel from the group furni in the catalog.') }}</p>
            @else
                <div style="display:grid;gap:.75rem;grid-template-columns:repeat(auto-fill,minmax(250px,1fr))" class="px-2">
                    @foreach ($groups as $group)
                        <a href="{{ route('groups.show', $group->id) }}" class="flex gap-x-3 rounded bg-gray-100 p-3 transition hover:ring-2 hover:ring-[#eeb425] dark:bg-gray-700">
                            <img src="{{ \App\Support\GroupCrest::dataUri($group->badge, $group->name) }}" alt="" loading="lazy" class="h-[39px] w-[39px] shrink-0">
                            <span class="min-w-0">
                                <span class="block truncate text-sm font-semibold dark:text-gray-100">{{ $group->name }}</span>
                                <span class="block truncate text-xs text-gray-500 dark:text-gray-400">{{ trans_choice(':count member|:count members', $group->members) }} @if ($group->forum_enabled) · {{ __('Forum') }} @endif</span>
                                <span class="mt-1 block text-xs text-gray-600 dark:text-gray-300" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden">{{ $group->desc ?: '-' }}</span>
                            </span>
                        </a>
                    @endforeach
                </div>
                <div class="mt-3 px-2">{{ $groups->links() }}</div>
            @endif
        </x-content.content-card>
    </div>
</x-app-layout>
