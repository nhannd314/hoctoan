@props(['name'])

<svg
    viewBox="0 0 24 24"
    aria-hidden="true"
    {{ $attributes->class('htp-icon') }}
>
    @switch($name)
        @case('star')
            <path d="M12 3.5l2.6 5.4 5.9.8-4.3 4.1 1 5.9-5.2-2.8-5.2 2.8 1-5.9L3.5 9.7l5.9-.8z" />
            @break
        @case('pencil')
            <path d="M4 20l1-4.5L16 4.5l3.5 3.5L8.5 19z" />
            @break
        @case('check')
            <path d="M5 13l4.5 4.5L19 7" />
            @break
        @case('chevron-down')
            <path d="M6 9l6 6 6-6" />
            @break
        @case('clock')
            <circle cx="12" cy="13.5" r="7.5" />
            <path d="M12 9.5v4l2.5 1.5M9.5 2.5h5" />
            @break
        @case('warning')
            <path d="M12 4L2.8 20h18.4zM12 10v4.5M12 17.4v.1" />
            @break
        @case('x')
            <path d="M6 6l12 12M18 6L6 18" />
            @break
        @case('info')
            <circle cx="12" cy="12" r="9" />
            <path d="M12 11v5.5M12 7.5v.1" />
            @break
        @case('user')
            <circle cx="12" cy="8" r="4" />
            <path d="M4.5 20c1-4 4-6 7.5-6s6.5 2 7.5 6" />
            @break
        @case('chart')
            <path d="M4 20h16M7 20v-7M12 20V5M17 20v-10" />
            @break
        @case('trophy')
            <path d="M7 4h10v5a5 5 0 0 1-10 0zM7 6H4v1a3 3 0 0 0 3 3M17 6h3v1a3 3 0 0 1-3 3M12 14v4M8 20h8" />
            @break
        @case('logout')
            <path d="M10 4H5v16h5M14 8l4 4-4 4M18 12H9" />
            @break
    @endswitch
</svg>
