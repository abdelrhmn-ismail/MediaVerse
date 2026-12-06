<!DOCTYPE html>
<html lang="en" class="bg-zinc-950">
<head>
    @include('theme::partials.head')
    @stack('head')
</head>
<body class="min-h-screen flex flex-col bg-zinc-950 text-zinc-100 antialiased font-sans">
    <a href="#content" class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:p-2 focus:bg-zinc-900">Skip to content</a>

    @include('theme::partials.header')
    @include('theme::partials.nav')

    <main id="content" class="flex-1">
        @yield('content')
    </main>

    @include('theme::partials.footer')
</body>
</html>
