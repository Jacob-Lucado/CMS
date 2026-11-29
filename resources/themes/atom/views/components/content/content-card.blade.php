
@props(['icon' => '', 'classes' => '', 'manage' => null])

<div class="w-full flex flex-col gap-y-4 rounded overflow-hidden bg-white pb-3 dark:bg-gray-800 shadow-sm {{ $classes }}">
    <div class="flex gap-x-2 border-b bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-900">
        @if (empty($icon) === false)
        <div class="max-w-[50px] max-h-[50px] min-w-[50px] min-h-[50px] rounded-full relative flex items-center justify-center {{ $icon }}"></div>
        @endif
        <div class="flex flex-col justify-center text-sm">
            <p class="font-semibold text-black dark:text-gray-300">{{ $title }}</p>

            @if(isset($underTitle))
                <p class="dark:text-gray-500">{{ $underTitle }}</p>
            @endif
        </div>
        @if ($manage && auth()->user()?->isHotelAdmin())
            <a href="{{ $manage }}" class="ml-auto self-center rounded border-2 border-gray-300 bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-800 hover:bg-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">{{ __('Edit') }}</a>
        @endif
    </div>

    <section class="h-full flex flex-col px-3">
        {{ $slot }}
    </section>
</div>
