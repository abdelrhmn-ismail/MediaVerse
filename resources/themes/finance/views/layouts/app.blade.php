<!DOCTYPE html>
<html lang="en">
<head>
    @include('theme::partials.head')
    @stack('head')
</head>
<body class="min-h-screen flex flex-col bg-white text-gray-900 antialiased">
    <a href="#content" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:p-2 focus:bg-white">Skip to content</a>

    @include('theme::partials.ticker-bar')
    @include('theme::partials.header')
    @include('theme::partials.nav')

    <main id="content" class="flex-1">
        @yield('content')
    </main>

    @include('theme::partials.footer')
</body>
</html>
