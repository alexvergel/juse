@props(['alt' => 'Isotipo de ORBIT'])

<svg
    xmlns="http://www.w3.org/2000/svg"
    viewBox="0 0 1254 1254"
    shape-rendering="geometricPrecision"
    @if ($alt !== '')
        role="img"
        aria-label="{{ $alt }}"
    @else
        aria-hidden="true"
        focusable="false"
    @endif
    {{ $attributes->class('orbit-logo-image block size-8 shrink-0') }}
>
    <style>
        .orbit-logo-image {
            --color-principal: #2C495D;
            --color-secundario: #01AEF7;
            --velocidad: 24s;
        }

        html.dark .orbit-logo-image:not(.orbit-logo-image--inverse),
        .orbit-logo-image.orbit-logo-image--inverse {
            --color-principal: #FFFFFF;
            --color-secundario: #6FDBFF;
        }

        .orbit-logo-image .principal {
            fill: var(--color-principal);
            transition: fill 180ms ease;
        }

        .orbit-logo-image .secundario {
            fill: var(--color-secundario);
            transition: fill 180ms ease;
        }

        .orbit-logo-image .aros {
            transform-box: view-box;
            transform-origin: 50% 50%;
            animation: orbit-logo-rotacion var(--velocidad) linear infinite;
        }

        @keyframes orbit-logo-rotacion {
            from {
                transform: rotate(0deg);
            }

            to {
                transform: rotate(360deg);
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .orbit-logo-image .aros {
                animation: none !important;
            }
        }
    </style>

    <g class="aros">
        <path
            class="principal"
            d="M 476.352 1106.934 A 505 505 0 0 1 720.359 128.278 L 661.826 191.652 A 434 434 0 0 0 533.766 1048.516 Z"
        />
        <path
            class="secundario"
            d="M 754.704 136.207 A 505 505 0 0 1 1122.783 702.999 L 1034.355 765.297 A 434 434 0 0 0 699.363 196.593 Z"
        />
        <path
            class="principal"
            d="M 1113.999 746.171 A 505 505 0 0 1 763.197 1109.437 L 765.297 1034.355 A 434 434 0 0 0 1014.077 814.253 Z"
        />
    </g>
    <path
        class="principal"
        d="M 675 366 H 837 V 746 C 837 831 780 900 690 900 H 527 C 452 900 394 840 394 765 V 704 Q 394 680 418 680 H 520 Q 540 680 540 696 V 729 Q 540 765 576 765 H 640 Q 675 765 675 730 Z"
    />
</svg>
