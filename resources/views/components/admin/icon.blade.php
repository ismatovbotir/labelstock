@props(['name'])
@php
$paths = [
    'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
    'shield' => '<path d="M12 3l8 4v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7z"/><path d="m9 12 2 2 4-4"/>',
    'store' => '<path d="M3 9l1.5-5h15L21 9M3 9v11h18V9M3 9h18M9 20v-6h6v6"/>',
    'sliders' => '<path d="M4 7h6M4 12h10M4 17h7"/><circle cx="17" cy="7" r="2.5"/><circle cx="19" cy="17" r="2.5"/>',
    'roll' => '<circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="3"/>',
    'shape' => '<rect x="3" y="5" width="11" height="8" rx="2"/><circle cx="16.5" cy="15.5" r="4.5"/>',
    'money' => '<path d="M12 2v20M17 6.5c-1-1.5-3-2-5-2s-4.5.8-4.5 3 2.2 2.8 4.5 3.3 5 1 5 3.4-2.4 3.3-5 3.3-4.4-.7-5.4-2.2"/>',
    'plus' => '<circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/>',
    'send' => '<path d="M21 3 3 10.5l7 2.5 2.5 7z"/><path d="m10 13 4-4"/>',
    'banner' => '<rect x="2.5" y="6" width="19" height="12" rx="2"/><path d="M6 10h7M6 13.5h4"/><circle cx="17" cy="12" r="2"/>',
    'news' => '<path d="M4 5h13v14H6a2 2 0 0 1-2-2z"/><path d="M17 9h3v8a2 2 0 0 1-2 2"/><path d="M7 9h7M7 12.5h7M7 16h4"/>',
    'list' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
    'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
    'params' => '<path d="M4 6h3M11 6h9M4 12h9M17 12h3M4 18h5M13 18h7"/><circle cx="9" cy="6" r="2"/><circle cx="15" cy="12" r="2"/><circle cx="11" cy="18" r="2"/>',
    'quote' => '<path d="M21 12a8 8 0 1 0-3.1 6.3L21 19z"/><path d="M9.5 10.5a2.5 2.5 0 0 1 4.9.7c0 1.6-2.4 2-2.4 3.1"/>',
    'image' => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5-9 9"/>',
    'chart' => '<path d="M4 20V11M10 20V4M16 20v-6M3 20h18"/>',
    'folder' => '<path d="M3 6h6l2 2h10v11H3z"/>',
];
@endphp
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" {{ $attributes }}>{!! $paths[$name] ?? '' !!}</svg>
