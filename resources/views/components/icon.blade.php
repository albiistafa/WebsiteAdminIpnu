@props(['name'])
<svg {{ $attributes->class('shrink-0') }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="square" stroke-linejoin="miter" aria-hidden="true">
    @switch($name)
        @case('search')<circle cx="10.5" cy="10.5" r="6.5"/><path d="m15.5 15.5 5 5"/>@break
        @case('chevron-down')<path d="m5 9 7 7 7-7"/>@break
        @case('dashboard')<path d="M4 4h6v6H4zM14 4h6v4h-6zM14 12h6v8h-6zM4 14h6v6H4z"/>@break
        @case('organization')<path d="M3 21h18M5 21V8h14v13M9 12h2M13 12h2M9 16h2M13 16h2M8 8V4h8v4"/>@break
        @case('calendar')<path d="M5 3v3M19 3v3M4 8h16M4 5h16v16H4zM8 12h3v3H8z"/>@break
        @case('members')<path d="M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM2 21v-2a6 6 0 0 1 12 0v2M16 8a3 3 0 0 1 0 6M17 16a5 5 0 0 1 5 5"/>@break
        @case('training')<path d="m3 9 9-5 9 5-9 5-9-5ZM7 12v5c3 2 7 2 10 0v-5M21 9v7"/>@break
        @case('letter')<path d="M3 6h18v13H3zM3 7l9 7 9-7"/>@break
        @case('archive')<path d="M4 8h16v13H4zM3 3h18v5H3zM9 12h6"/>@break
        @case('approval')<path d="M6 3h12v18H6zM9 8h6M9 12h3M9 16l2 2 4-5"/>@break
        @case('profile')<path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM4 21a8 8 0 0 1 16 0"/>@break
        @case('logout')<path d="M10 4H4v16h6M14 8l4 4-4 4M8 12h10"/>@break
        @case('menu')<path d="M4 6h16M4 12h16M4 18h16"/>@break
        @case('close')<path d="m5 5 14 14M19 5 5 19"/>@break
        @case('chevron-left')<path d="m15 5-7 7 7 7"/>@break
        @case('chevron-right')<path d="m9 5 7 7-7 7"/>@break
    @endswitch
</svg>
