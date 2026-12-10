@props(['alt' => 'Isotipo de ORBIT V2'])

<img
    src="{{ asset('images/orbit-v2-mark-dark.svg') }}"
    data-orbit-v2-mark
    data-orbit-v2-mark-light="{{ asset('images/orbit-v2-mark-light.svg') }}"
    data-orbit-v2-mark-dark="{{ asset('images/orbit-v2-mark-dark.svg') }}"
    @if ($alt !== '')
        alt="{{ $alt }}"
    @else
        alt=""
        aria-hidden="true"
    @endif
    {{ $attributes->class('orbit-logo-image block size-8 shrink-0') }}
>
