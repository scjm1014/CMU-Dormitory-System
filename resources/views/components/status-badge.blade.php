@props(['variant' => 'light'])

<span {{ $attributes->class(['badge', 'text-bg-'.$variant]) }}>{{ $slot }}</span>
