@props(['route' => '', 'classes' => '', 'turbolink' => true, 'target' => '_self', 'badge' => 0])

<a @if(!$turbolink) data-turbolinks="false" @endif href="{{ $route }}" target="{{ $target }}" @class(['dropdown-item dark:text-gray-200 dark:hover:bg-gray-700', $classes])>
    {{ $slot }}
    @if ($badge > 0)
        <span class="ml-1 inline-flex min-w-[18px] items-center justify-center rounded-full bg-red-500 px-1.5 text-[11px] font-bold leading-[18px] text-white">{{ $badge > 99 ? '99+' : $badge }}</span>
    @endif
</a>