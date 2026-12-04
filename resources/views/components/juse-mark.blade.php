@props(['alt' => 'Isotipo de ORBIT'])

<svg
    xmlns="http://www.w3.org/2000/svg"
    viewBox="0 0 1254 1254"
    @if ($alt !== '')
        role="img"
        aria-label="{{ $alt }}"
    @else
        aria-hidden="true"
        focusable="false"
    @endif
    {{ $attributes->class('orbit-logo-image block size-8 shrink-0') }}
>
    <path
        class="main"
        d="M 476.352 1106.934 A 505 505 0 0 1 720.359 128.278 L 661.826 191.652 A 434 434 0 0 0 533.766 1048.516 Z"
    />
    <path
        class="accent"
        d="M 754.704 136.207 A 505 505 0 0 1 1122.783 702.999 L 1034.355 765.297 A 434 434 0 0 0 699.363 196.593 Z"
    />
    <path
        class="main"
        d="M 1113.999 746.171 A 505 505 0 0 1 763.197 1109.437 L 765.297 1034.355 A 434 434 0 0 0 1014.077 814.253 Z"
    />
    <path
        class="main"
        d="M 675 366 H 837 V 746 C 837 831 780 900 690 900 H 527 C 452 900 394 840 394 765 V 704 Q 394 680 418 680 H 520 Q 540 680 540 696 V 729 Q 540 765 576 765 H 640 Q 675 765 675 730 Z"
    />
</svg>
