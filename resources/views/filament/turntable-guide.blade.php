@php
    use App\Support\Locale;

    $radius = 340;
    $center = 380;
@endphp
<!DOCTYPE html>
<html lang="{{ Locale::current() }}" dir="{{ Locale::direction() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('naqsha.capture.guide_title', ['count' => $frames]) }}</title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 0; padding: 24px; color: #2b1a10; }
        .sheet { max-width: 820px; margin: 0 auto; }
        h1 { font-size: 20px; margin: 0 0 4px; }
        p { font-size: 13px; color: #6b5744; margin: 0 0 16px; }
        ol { font-size: 13px; line-height: 1.7; padding-inline-start: 20px; }
        .dial { display: block; margin: 0 auto; }
        .no-print { margin-top: 20px; }
        button { font: inherit; padding: 8px 16px; border-radius: 8px; border: 1px solid #c67f35;
                 background: #c67f35; color: #fff; cursor: pointer; }
        /* A printed dial has to come out at a known size, so scaling is pinned. */
        @media print {
            .no-print { display: none; }
            body { padding: 0; }
            @page { margin: 12mm; }
        }
    </style>
</head>
<body>
<div class="sheet">
    <h1>{{ __('naqsha.capture.guide_title', ['count' => $frames]) }}</h1>
    <p>{{ $product->name }}</p>

    <ol>
        <li>{{ __('naqsha.capture.guide_step_print') }}</li>
        <li>{{ __('naqsha.capture.guide_step_place') }}</li>
        <li>{{ __('naqsha.capture.guide_step_align') }}</li>
        <li>{{ __('naqsha.capture.guide_step_shoot', ['count' => $frames]) }}</li>
    </ol>

    <svg class="dial" viewBox="0 0 {{ $center * 2 }} {{ $center * 2 }}" width="100%" style="max-width: 620px;">
        <circle cx="{{ $center }}" cy="{{ $center }}" r="{{ $radius }}"
                fill="none" stroke="#2b1a10" stroke-width="2"/>
        <circle cx="{{ $center }}" cy="{{ $center }}" r="{{ $radius - 44 }}"
                fill="none" stroke="#d7c4ae" stroke-width="1" stroke-dasharray="4 6"/>

        @for ($i = 0; $i < $frames; $i++)
            @php
                // Start at the top and step clockwise, one mark per frame.
                $angle = -M_PI / 2 + ($i / $frames) * 2 * M_PI;
                $isFirst = $i === 0;
                $tickLength = $isFirst ? 40 : 26;

                $x1 = $center + cos($angle) * $radius;
                $y1 = $center + sin($angle) * $radius;
                $x2 = $center + cos($angle) * ($radius - $tickLength);
                $y2 = $center + sin($angle) * ($radius - $tickLength);

                $labelRadius = $radius - $tickLength - 20;
                $lx = $center + cos($angle) * $labelRadius;
                $ly = $center + sin($angle) * $labelRadius;
            @endphp

            <line x1="{{ round($x1, 2) }}" y1="{{ round($y1, 2) }}"
                  x2="{{ round($x2, 2) }}" y2="{{ round($y2, 2) }}"
                  stroke="{{ $isFirst ? '#c67f35' : '#2b1a10' }}"
                  stroke-width="{{ $isFirst ? 4 : 2 }}"/>

            <text x="{{ round($lx, 2) }}" y="{{ round($ly, 2) }}"
                  text-anchor="middle" dominant-baseline="middle"
                  font-size="16" font-family="system-ui, sans-serif"
                  fill="{{ $isFirst ? '#c67f35' : '#6b5744' }}"
                  font-weight="{{ $isFirst ? 700 : 400 }}">{{ $i + 1 }}</text>
        @endfor

        <circle cx="{{ $center }}" cy="{{ $center }}" r="6" fill="#2b1a10"/>
        <text x="{{ $center }}" y="{{ $center + 28 }}" text-anchor="middle"
              font-size="14" font-family="system-ui, sans-serif" fill="#6b5744">
            {{ __('naqsha.capture.guide_center') }}
        </text>
    </svg>

    <div class="no-print">
        <button onclick="window.print()">{{ __('naqsha.capture.print') }}</button>
    </div>
</div>
</body>
</html>
