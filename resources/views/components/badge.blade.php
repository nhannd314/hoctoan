@props(['tone' => 'primary', 'solid' => false])

<span {{ $attributes->class(['htp-badge', "htp-is-{$tone}", 'htp-badge--solid' => $solid]) }}>{{ $slot }}</span>
