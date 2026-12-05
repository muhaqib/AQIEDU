@props(['name'])
<svg {{ $attributes->class('size-5 shrink-0') }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
@switch($name)
    @case('grid') <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/> @break
    @case('file') <path d="M6 3h8l4 4v14H6zM14 3v5h4M9 12h6M9 16h6"/> @break
    @case('users') <circle cx="9" cy="8" r="3"/><path d="M3 20v-2a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v2M16 5a3 3 0 0 1 0 6m5 9v-2a4 4 0 0 0-3-4"/> @break
    @case('clock') <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/> @break
    @case('plus') <path d="M12 5v14M5 12h14"/> @break
    @case('arrow') <path d="M5 12h14m-6-6 6 6-6 6"/> @break
    @case('chevron') <path d="m9 18 6-6-6-6"/> @break
    @case('back') <path d="M19 12H5m6-6-6 6 6 6"/> @break
    @case('logout') <path d="M10 17l5-5-5-5m5 5H3m9-8h7a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-7"/> @break
    @case('check') <path d="m5 12 4 4L19 6"/> @break
    @case('download') <path d="M12 3v12m-4-4 4 4 4-4M4 15v5h16v-5"/> @break
    @case('link') <path d="M10 13a4 4 0 0 0 6 .5l4-4a4 4 0 0 0-6-6l-2 2m2 5a4 4 0 0 0-6-.5l-4 4a4 4 0 0 0 6 6l2-2"/> @break
    @case('flag') <path d="M5 21V4c6-5 8 5 14 0v10c-6 5-8-5-14 0"/> @break
    @case('activity') <path d="M3 12h4l3-7 4 14 3-7h4"/> @break
    @default <circle cx="12" cy="12" r="8"/>
@endswitch
</svg>
