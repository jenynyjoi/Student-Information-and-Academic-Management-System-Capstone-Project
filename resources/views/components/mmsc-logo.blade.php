@props(['class' => 'w-11 h-11'])
<img
    src="{{ asset('images/messiah-logo.png') }}"
    alt="My Messiah School of Cavite logo"
    {{ $attributes->merge(['class' => $class.' object-contain']) }}
>
