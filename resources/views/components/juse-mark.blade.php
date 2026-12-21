@props(['alt' => 'JUNOVA'])

<img
    src="{{ asset('images/junova-mark-dark.svg') }}"
    data-junova-mark
    data-junova-mark-light="{{ asset('images/junova-mark-light.svg') }}"
    data-junova-mark-dark="{{ asset('images/junova-mark-dark.svg') }}"
    @if ($alt !== '')
        alt="{{ $alt }}"
    @else
        alt=""
        aria-hidden="true"
    @endif
    {{ $attributes->class('orbit-logo-image block size-8 shrink-0') }}
>
