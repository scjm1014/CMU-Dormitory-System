@props(['title', 'applicationWizard' => false])
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | CMU Dormitory Services</title>
    <link rel="icon" type="image/png" href="{{ asset('images/cmu-favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <a class="visually-hidden-focusable" href="#main-content">Skip to content</a>
    @isset($guestPage)
        {{ $guestPage }}
    @elseif (auth()->check())
        <x-student-portal :title="$title" :application-wizard="$applicationWizard">{{ $slot }}</x-student-portal>
    @else
        <x-portal-header />

        <main id="main-content" class="container py-4 py-lg-5">
            <x-portal-feedback />
            {{ $slot }}
        </main>
    @endisset
</body>
</html>
