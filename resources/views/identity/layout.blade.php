<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — SunChigoz</title>
    @if (is_file(public_path('build/manifest.json')) && ! is_file(public_path('hot')))
        @vite(['resources/css/app.css'])
    @endif
</head>
<body data-entry="management" class="min-h-screen font-sans">
<main class="mx-auto max-w-3xl px-4 py-12 sm:px-8">
    <article class="scaffold rounded-2xl p-6 sm:p-10">
        <header class="scaffold-brand text-sm font-bold tracking-widest uppercase">SunChigoz Enterprise</header>
        @yield('content')
    </article>
</main>
</body>
</html>
