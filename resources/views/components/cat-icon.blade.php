{{-- LabelStock category icon set (design/icons/category-icons.html): 24-grid line icons in the LS mark's style.
     Uses currentColor. Sub-categories without their own icon use the parent's; unknown slugs get a box. --}}
@props(['slug' => null, 'parent' => null])
@php
$icons = [
    'labels' => '<circle cx="8" cy="9" r="5"/><circle cx="8" cy="9" r="1.4"/><path d="M8 14h13v6H8"/><rect x="10.5" y="15.8" width="3.6" height="2.6" rx=".5"/><rect x="16" y="15.8" width="3.6" height="2.6" rx=".5"/>',
    'thermal-paper' => '<path d="M6 3h12v18l-2-1.4-2 1.4-2-1.4-2 1.4-2-1.4-2 1.4z"/><path d="M9 7.5h6M9 11h6M9 14.5h3.5"/>',
    'ribbons' => '<circle cx="7" cy="12" r="4"/><circle cx="17" cy="12" r="4"/><circle cx="7" cy="12" r="1.2"/><circle cx="17" cy="12" r="1.2"/><path d="M7 8h10M7 16h10"/>',
    'printers' => '<path d="M8 8V4h8v4"/><rect x="3" y="8" width="18" height="11" rx="2.5"/><path d="M7 12.5h10"/><circle cx="17" cy="15.8" r=".9" fill="currentColor" stroke="none"/>',
    'pdas' => '<rect x="6.5" y="2.5" width="11" height="19" rx="2.5"/><rect x="9" y="6" width="6" height="6" rx="1"/><path d="M9.5 15h1M13.5 15h1M9.5 18h1M13.5 18h1"/><path d="M10 2.5h4"/>',
    'scanners' => '<path d="M3 8V5.5A1.5 1.5 0 0 1 4.5 4H7M17 4h2.5A1.5 1.5 0 0 1 21 5.5V8M21 16v2.5a1.5 1.5 0 0 1-1.5 1.5H17M7 20H4.5A1.5 1.5 0 0 1 3 18.5V16"/><path d="M7.5 8.5v7M10.5 8.5v7M13 8.5v7M16.5 8.5v7"/><path d="M5 12h14" stroke-dasharray="1.4 1.6"/>',
    'accessories' => '<path d="M9 3v4M15 3v4"/><path d="M6.5 7h11v4a5.5 5.5 0 0 1-11 0z"/><path d="M12 16.5V21"/>',
    'rfid-labels' => '<rect x="3" y="7" width="12" height="10" rx="2"/><path d="M6 10.5h3M6 13.5h5"/><path d="M17.5 9a4 4 0 0 1 0 6M20 6.5a7.5 7.5 0 0 1 0 11"/>',
    'security-seal-labels-void' => '<path d="M12 3l7 2.8v5.4c0 4.6-3 8-7 9.8-4-1.8-7-5.2-7-9.8V5.8z"/><path d="M9 12l2 2 4-4.2"/>',
    'default' => '<path d="M12 3l8 4.5v9L12 21l-8-4.5v-9z"/><path d="M4 7.5l8 4.5 8-4.5M12 12v9"/>',
];
$body = $icons[$slug] ?? $icons[$parent] ?? $icons['default'];
@endphp
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" {{ $attributes->merge(['class' => 'cat-icon']) }}>{!! $body !!}</svg>
