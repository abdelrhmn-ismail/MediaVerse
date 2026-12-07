<!DOCTYPE html>
<html lang="en">
<head>
    @include('theme::partials.head')
    @stack('head')
    @include('theme::partials.custom-code', ['region' => 'head'])
</head>
<body class="min-h-screen flex flex-col bg-white text-gray-900 antialiased">
    @include('theme::partials.custom-code', ['region' => 'body_start'])
    <a href="#content" class="sr-only focus:not-sr-only focus:absolute focus:p-2 focus:bg-white">Skip to content</a>

    @include('theme::partials.header')
    @include('theme::partials.nav')
    <x-theme::market-ticker :markets="$markets ?? null" />

    <main id="content" class="flex-1">
        @yield('content')
    </main>

    @include('theme::partials.footer')
    @include('theme::partials.custom-code', ['region' => 'body_end'])
</body>
</html>
