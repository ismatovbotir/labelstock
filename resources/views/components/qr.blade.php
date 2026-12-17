{{-- QR code as inline SVG (needs bacon/bacon-qr-code). Renders nothing if the library is missing. --}}
@props(['data', 'size' => 180])
@if (class_exists(\BaconQrCode\Writer::class))
  @php
    $svg = (new \BaconQrCode\Writer(new \BaconQrCode\Renderer\ImageRenderer(
        new \BaconQrCode\Renderer\RendererStyle\RendererStyle((int) $size, 1),
        new \BaconQrCode\Renderer\Image\SvgImageBackEnd(),
    )))->writeString($data);
    $svg = preg_replace('/^<\?xml[^>]*>\s*/', '', $svg);
  @endphp
  <div {{ $attributes->merge(['class' => 'qr']) }} role="img" aria-label="QR: {{ $data }}">{!! $svg !!}</div>
@endif
