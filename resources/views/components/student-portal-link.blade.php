@props(['href', 'icon', 'current' => false])

<a href="{{ $href }}" @class(['student-portal-nav-link', 'current' => $current]) @if ($current) aria-current="location" @endif>
    <x-student-portal-icon :name="$icon" />
    <span>{{ $slot }}</span>
</a>
