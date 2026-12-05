<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">

    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name', 'Ibid') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600|source-serif-4:400,400i,600" rel="stylesheet" />

    @include('partials.theme-head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>
    <header class="bas-header">
        <div class="bas-wrap flex items-center justify-between h-14">
            <a href="{{ auth()->check() ? route('home') : route('login') }}" class="font-semibold" style="color: var(--ink); text-decoration: none;">Ibid <span class="bas-meta" style="font-weight: 400;">the HPS bot</span></a>
            <nav class="flex items-center gap-5 text-sm">
                @auth
                <a href="{{ route('home') }}" class="bas-nav {{ request()->routeIs('home', 'courses.*', 'readings.*') ? 'is-active' : '' }}">Courses</a>
                <a href="{{ route('discussions.index') }}" class="bas-nav {{ request()->routeIs('discussions.*') ? 'is-active' : '' }}">Chats</a>
                @include('partials.usage-ring')
                <a href="{{ route('settings') }}" class="bas-nav {{ request()->routeIs('settings*') ? 'is-active' : '' }}">Settings</a>
                <a href="{{ route('about') }}" class="bas-nav {{ request()->routeIs('about') ? 'is-active' : '' }}">About</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="bas-nav">Log out</button>
                </form>
                @else
                <a href="{{ route('about') }}" class="bas-nav is-active">About</a>
                <a href="{{ route('login') }}" class="bas-nav">Log in</a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="bas-wrap py-8">
        @if (session('error'))
            <div class="bas-alert mb-6">
                {{ session('error') }}
                @if (str_contains(session('error'), 'Settings') && ! request()->routeIs('settings'))
                    <a href="{{ route('settings') }}">Go to Settings</a>
                @endif
            </div>
        @endif

        {{ $slot }}
    </main>
    @include('partials.footer')
</body>

</html>
