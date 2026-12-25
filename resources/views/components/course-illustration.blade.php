@props(['index' => 0])

{{-- Decorative artwork for courses without a cover image. The six drawings repeat in order. --}}
@switch($index % 6)
    @case(0)
        {{-- Ten frame --}}
        <svg width="190" height="78" viewBox="0 0 190 78" aria-hidden="true">
        <path d="M2 2h186v74H2zM39.2 2v74M76.4 2v74M113.6 2v74M150.8 2v74M2 39h186" class="fill-surface stroke-secondary-text" stroke-width="2.5" />
        <g class="fill-secondary">
        <circle cx="20.6" cy="20.5" r="11" />
        <circle cx="57.8" cy="20.5" r="11" />
        <circle cx="95" cy="20.5" r="11" />
        <circle cx="132.2" cy="20.5" r="11" />
        <circle cx="169.4" cy="20.5" r="11" />
        <circle cx="20.6" cy="57.5" r="11" />
        <circle cx="57.8" cy="57.5" r="11" />
        </g>
        </svg>
        @break
    @case(1)
        {{-- Equal groups --}}
        <svg width="200" height="84" viewBox="0 0 200 84" aria-hidden="true">
        <g class="fill-surface stroke-primary" stroke-width="2.5">
        <rect x="2" y="2" width="58" height="80" rx="14" />
        <rect x="71" y="2" width="58" height="80" rx="14" />
        <rect x="140" y="2" width="58" height="80" rx="14" />
        </g>
        <g class="fill-primary">
        <circle cx="31" cy="24" r="10" />
        <circle cx="31" cy="60" r="10" />
        <circle cx="100" cy="24" r="10" />
        <circle cx="100" cy="60" r="10" />
        <circle cx="169" cy="24" r="10" />
        <circle cx="169" cy="60" r="10" />
        </g>
        </svg>
        @break
    @case(2)
        {{-- Area grid --}}
        <svg width="172" height="100" viewBox="0 0 172 100" aria-hidden="true">
        <path d="M2 2h168v96H2z" class="fill-surface" />
        <path d="M2 2h120v72H2z" class="fill-secondary" />
        <path d="M2 2h168v96H2zM26 2v96M50 2v96M74 2v96M98 2v96M122 2v96M146 2v96M2 26h168M2 50h168M2 74h168" class="fill-none stroke-secondary-text" stroke-width="2" />
        </svg>
        @break
    @case(3)
        {{-- Fraction circle --}}
        <svg width="108" height="108" viewBox="0 0 108 108" aria-hidden="true">
        <circle cx="54" cy="54" r="50" class="fill-surface" />
        <path d="M54 54V4a50 50 0 1 1-50 50z" class="fill-primary" />
        <path d="M54 4v100M4 54h100" class="stroke-primary-bg" stroke-width="3" />
        <circle cx="54" cy="54" r="50" class="fill-none stroke-primary" stroke-width="3" />
        </svg>
        @break
    @case(4)
        {{-- Cube --}}
        <svg width="112" height="116" viewBox="0 0 112 116" aria-hidden="true">
        <g class="stroke-secondary-text" stroke-width="2.5" stroke-linejoin="round">
        <path d="M56 4l50 27-50 27L6 31z" class="fill-surface" />
        <path d="M6 31l50 27v54L6 85z" class="fill-secondary" />
        <path d="M106 31L56 58v54l50-27z" class="fill-secondary-border" />
        <path d="M31 17.5l50 27v54M81 17.5l-50 27v54M6 58l50 27 50-27" class="fill-none" />
        </g>
        </svg>
        @break
    @case(5)
        {{-- Shape pattern --}}
        <svg width="216" height="56" viewBox="0 0 216 56" aria-hidden="true">
        <path d="M4 52L30 6l26 46z" class="fill-primary" />
        <rect x="66" y="6" width="44" height="46" rx="4" class="fill-secondary" />
        <path d="M116 52l24-46 24 46z" class="fill-primary" />
        <rect x="172" y="7.5" width="42" height="43" rx="4" class="fill-surface stroke-primary" stroke-width="2.5" stroke-dasharray="6 5" />
        </svg>
        @break
@endswitch
