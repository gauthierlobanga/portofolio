@props([
    'variant' => 'navbar',
    'label' => 'Gaudev',
    'intro' => null,
])

@php
    $variant = in_array($variant, ['navbar', 'footer'], true) ? $variant : 'navbar';
    $resolvedIntro = $intro ?? ($variant === 'footer' ? 'inview' : 'load');
    $svgClass = $attributes->get('class', $variant === 'footer' ? 'h-10 w-auto' : 'h-11 w-auto');
    $logoAttributes = $attributes->except('class');
@endphp

@if ($variant === 'footer')
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="15.25 15.25 546 97.5" class="gaudev-logo gv-foot {{ $svgClass }}"
        data-gaudev-logo data-gv-intro="{{ $resolvedIntro }}" {{ $logoAttributes }} data-gv-shift="36.44" role="img"
        aria-label="{{ $label }}">
        <title>{{ $label }}</title>
        <style>
            .gv-foot {
                --gv-accent: #059669
            }

            .dark .gv-foot,[data-theme="dark"] .gv-foot {
                --gv-accent: #10B981
            }

            .light .gv-foot,[data-theme="light"] .gv-foot {
                --gv-accent: #059669
            }

            .gv-foot {
                overflow: visible
            }

            .gv-foot .gv-word {
                overflow: visible
            }

            .gv-foot .gv-ring {
                fill: none;
                stroke: currentColor
            }

            .gv-foot .gv-stem,
            .gv-foot .gv-w1 {
                fill: currentColor
            }

            .gv-foot .gv-bar,
            .gv-foot .gv-w2 {
                fill: var(--gv-accent)
            }

            .gv-foot .gv-tag {
                fill: none;
                stroke: var(--gv-accent);
                stroke-linejoin: miter;
                stroke-miterlimit: 5;
                opacity: 0
            }
        </style>
        <path class="gv-ring" stroke-width="18.2" d="M88.41 32.76A39.65 39.65 0 1 0 103.65 64" />
        <path class="gv-bar" d="M67.67 45.8H94.8V64H67.67Z" />
        <path class="gv-stem" d="M94.55 45.8H112.75V64.25H94.55Z" /><svg class="gv-word" x="122.78" y="24.56"
            width="376.55" height="78.88" viewBox="122.78 24.56 376.55 78.88">
            <path class="gv-letter gv-w1" data-letter="G"
                d="M147 63.88C147 80.51 160.47 93.44 177.94 93.44C194.72 93.44 207.65 80.28 207.65 64.81V63.42H170.48V73.27H194.03C190.95 79.59 184.79 83.28 177.33 83.28C166.16 83.28 157.62 74.89 157.62 64.04C157.62 53.34 165.47 44.72 176.71 44.72C183.33 44.72 188.79 47.34 192.33 52.26H204.73C201.03 42.03 189.33 34.56 176.94 34.56C160.32 34.56 147 47.57 147 63.88Z" />
            <path class="gv-letter gv-w1" data-letter="a"
                d="M211.65 71.27C211.65 84.13 220.66 93.44 233.13 93.44C239.13 93.44 243.21 91.52 247.29 86.9V92.44H256.68V49.8H247.29V55.5C243.75 50.8 239.51 48.8 233.36 48.8C220.73 48.8 211.65 58.27 211.65 71.27ZM221.97 71.5C221.97 63.73 227.12 58.19 234.43 58.19C241.75 58.19 246.98 63.65 246.98 71.43C246.98 78.51 242.36 84.05 234.59 84.05C227.12 84.05 221.97 78.97 221.97 71.5Z" />
            <path class="gv-letter gv-w1" data-letter="u"
                d="M264.3 72.66C264.3 87.67 270.61 93.44 280.54 93.44C285.7 93.44 288.93 92.13 292.78 88.36V92.44H302.24V49.8H292.01V69.89C292.01 75.58 291.54 78.2 290.39 80.12C288.85 82.59 286.08 84.05 282.62 84.05C277.69 84.05 274.53 81.97 274.53 70.66V49.8H264.3Z" />
            <path class="gv-letter gv-w2" data-letter="d"
                d="M308.63 71.04C308.63 83.67 317.94 93.44 330.03 93.44C335.8 93.44 340.03 91.52 344.11 86.9V92.44H353.5V35.56H343.27V53.57C340.26 50.26 335.34 48.26 329.95 48.26C318.02 48.26 308.63 58.27 308.63 71.04ZM318.94 70.58C318.94 63.35 324.41 57.65 331.41 57.65C338.57 57.65 344.04 63.42 344.04 70.89C344.04 78.28 338.57 84.05 331.64 84.05C324.49 84.05 318.94 78.12 318.94 70.58Z" />
            <path class="gv-letter gv-w2" data-letter="e"
                d="M359.43 71.27C359.43 83.74 369.51 93.44 382.52 93.44C391.14 93.44 399.99 88.59 402.84 79.82H391.68C389.06 82.9 386.52 84.05 382.29 84.05C376.21 84.05 371.74 80.82 370.51 75.66H403.53C403.84 74.2 403.92 73.27 403.92 71.74C403.92 58.5 394.6 48.8 381.9 48.8C369.36 48.8 359.43 58.73 359.43 71.27ZM370.21 66.66C371.82 61.19 375.98 58.19 382.06 58.19C388.37 58.19 392.53 61.19 393.83 66.66Z" />
            <path class="gv-letter gv-w2" data-letter="v"
                d="M406.46 49.8 423.62 92.44H431.78L448.94 49.8H437.4L427.7 78.05L417.85 49.8Z" />
        </svg>
        <path class="gv-tag" stroke-width="9.72" d="M315.28 35.56L295.6 64.5L315.28 93.44" />
        <path class="gv-tag" stroke-width="9.72" d="M478.74 35.56L498.42 64.5L478.74 93.44" />
    </svg>
@else
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 499.83 128" class="gaudev-logo gv-nav {{ $svgClass }}"
        data-gaudev-logo data-gv-intro="{{ $resolvedIntro }}" {{ $logoAttributes }} data-gv-shift="41.2" role="img"
        aria-label="{{ $label }}">
        <title>{{ $label }}</title>
        <style>
            .gv-nav {
                --gv-tile: #050B08;
                --gv-ring: #ECF4EF;
                --gv-bar: #10B981;
                --gv-w1: #050B08;
                --gv-w2: #059669;
                --gv-line: transparent;
                --gv-hl: #10B981
            }

            .dark .gv-nav,[data-theme="dark"] .gv-nav {
                --gv-tile: #0B1511;
                --gv-ring: #ECF4EF;
                --gv-bar: #10B981;
                --gv-w1: #ECF4EF;
                --gv-w2: #10B981;
                --gv-line: #242D29;
                --gv-hl: #34D399
            }

            .light .gv-nav,[data-theme="light"] .gv-nav {
                --gv-tile: #050B08;
                --gv-ring: #ECF4EF;
                --gv-bar: #10B981;
                --gv-w1: #050B08;
                --gv-w2: #059669;
                --gv-line: transparent;
                --gv-hl: #10B981
            }

            .gv-nav {
                overflow: visible
            }

            .gv-nav .gv-word {
                overflow: hidden
            }

            .gv-nav .gv-tile {
                fill: var(--gv-tile);
                stroke: var(--gv-line);
                stroke-width: 1.5
            }

            .gv-nav .gv-ring {
                fill: none;
                stroke: var(--gv-ring)
            }

            .gv-nav .gv-stem {
                fill: var(--gv-ring)
            }

            .gv-nav .gv-bar {
                fill: var(--gv-bar)
            }

            .gv-nav .gv-w1 {
                fill: var(--gv-w1)
            }

            .gv-nav .gv-w2 {
                fill: var(--gv-w2)
            }

            .gv-nav .gv-tag {
                fill: none;
                stroke: var(--gv-hl);
                stroke-linejoin: miter;
                stroke-miterlimit: 5;
                opacity: 0
            }
        </style>
        <path class="gv-tile"
            d="M28 0H100A28 28 0 0 1 128 28V100A28 28 0 0 1 100 128H28A28 28 0 0 1 0 100V28A28 28 0 0 1 28 0Z" />
        <path class="gv-ring" stroke-width="14" d="M82.78 39.97A30.5 30.5 0 1 0 94.5 64" />
        <path class="gv-bar" d="M66.82 50H87.75V64H66.82Z" />
        <path class="gv-stem" d="M87.5 50H101.5V64.25H87.5Z" /><svg class="gv-word" x="131.4" y="20.72" width="394.52"
            height="86.56" viewBox="131.4 20.72 394.52 86.56">
            <path class="gv-letter gv-w1" data-letter="G"
                d="M158 63.87C158 82.66 173.23 97.28 192.98 97.28C211.94 97.28 226.56 82.4 226.56 64.91V63.35H184.54V74.48H211.16C207.68 81.62 200.72 85.8 192.28 85.8C179.66 85.8 170.01 76.31 170.01 64.04C170.01 51.95 178.88 42.2 191.58 42.2C199.07 42.2 205.24 45.16 209.25 50.73H223.25C219.08 39.16 205.85 30.72 191.85 30.72C173.05 30.72 158 45.42 158 63.87Z" />
            <path class="gv-letter gv-w1" data-letter="a"
                d="M231.09 72.22C231.09 86.75 241.27 97.28 255.36 97.28C262.15 97.28 266.76 95.1 271.37 89.88V96.15H281.98V47.95H271.37V54.39C267.37 49.08 262.58 46.82 255.62 46.82C241.35 46.82 231.09 57.52 231.09 72.22ZM242.74 72.48C242.74 63.7 248.57 57.43 256.84 57.43C265.11 57.43 271.02 63.61 271.02 72.4C271.02 80.4 265.8 86.67 257.01 86.67C248.57 86.67 242.74 80.92 242.74 72.48Z" />
            <path class="gv-letter gv-w1" data-letter="u"
                d="M290.6 73.79C290.6 90.75 297.73 97.28 308.96 97.28C314.79 97.28 318.44 95.8 322.79 91.54V96.15H333.49V47.95H321.92V70.66C321.92 77.09 321.4 80.05 320.09 82.23C318.35 85.01 315.22 86.67 311.31 86.67C305.74 86.67 302.17 84.32 302.17 71.53V47.95H290.6Z" />
            <path class="gv-letter gv-w2" data-letter="d"
                d="M340.71 71.96C340.71 86.23 351.24 97.28 364.9 97.28C371.43 97.28 376.21 95.1 380.82 89.88V96.15H391.44V31.85H379.87V52.21C376.47 48.47 370.9 46.21 364.81 46.21C351.33 46.21 340.71 57.52 340.71 71.96ZM352.37 71.44C352.37 63.26 358.55 56.82 366.47 56.82C374.56 56.82 380.74 63.35 380.74 71.79C380.74 80.14 374.56 86.67 366.73 86.67C358.64 86.67 352.37 79.97 352.37 71.44Z" />
            <path class="gv-letter gv-w2" data-letter="e"
                d="M398.14 72.22C398.14 86.32 409.54 97.28 424.24 97.28C433.98 97.28 443.99 91.8 447.21 81.88H434.59C431.64 85.36 428.76 86.67 423.98 86.67C417.11 86.67 412.06 83.01 410.67 77.18H447.99C448.34 75.53 448.43 74.48 448.43 72.74C448.43 57.78 437.9 46.82 423.54 46.82C409.36 46.82 398.14 58.04 398.14 72.22ZM410.32 67C412.15 60.82 416.84 57.43 423.72 57.43C430.85 57.43 435.55 60.82 437.03 67Z" />
            <path class="gv-letter gv-w2" data-letter="v"
                d="M451.3 47.95 470.7 96.15H479.92L499.33 47.95H486.28L475.31 79.88L464.18 47.95Z" />
        </svg>
        <path class="gv-tag" stroke-width="10.99" d="M348.23 31.85L325.98 64.57L348.23 97.28" />
        <path class="gv-tag" stroke-width="10.99" d="M533.01 31.85L555.26 64.57L533.01 97.28" />
    </svg>
@endif
