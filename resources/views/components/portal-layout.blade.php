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
    @elseif (auth()->check() && ! auth()->user()->isManager())
        <x-student-portal :title="$title" :application-wizard="$applicationWizard">{{ $slot }}</x-student-portal>
    @else
        <x-portal-header />

        <main id="main-content" class="container py-4 py-lg-5">
            @auth
                <div class="row g-4">
                    <div class="col-lg-3">
                        <x-portal-sidebar />
                    </div>
                    <div class="col-lg-9">
                        <x-portal-feedback />
                        {{ $slot }}
                    </div>
                </div>
            @else
                <x-portal-feedback />
                {{ $slot }}
            @endauth
        </main>
    @endisset
</body>
</html>
