<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SunChigoz Enterprise — Development Foundation</title>
    @if (is_file(public_path('build/manifest.json')) && ! is_file(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.ts'])
    @endif
</head>
<body data-entry="{{ $entry === 'Storefront' ? 'storefront' : 'management' }}" class="min-h-screen font-sans">
    <main class="mx-auto max-w-3xl px-4 py-12 sm:px-8 sm:py-20">
        <article class="scaffold rounded-2xl p-6 sm:p-10">
            <header class="scaffold-brand text-sm font-bold tracking-widest uppercase">SunChigoz Enterprise</header>
            <h1 class="mt-5 text-3xl font-semibold leading-tight sm:text-4xl">{{ $entry }} — Development foundation</h1>
            <p class="scaffold-brand mt-4 font-semibold">Laravel application running</p>
            <p class="mt-3 leading-relaxed">The initial application foundation is ready for development. Storefront, management portal and business modules will be introduced in their approved stages.</p>
            <div id="scz-foundation-status" data-entry="{{ $entry === 'Storefront' ? 'storefront' : 'management' }}" class="mt-6"></div>
            <footer class="scaffold-muted mt-8 text-sm">Local development only. Management authentication and device authorization are not implemented yet.</footer>
        </article>
    </main>
</body>
</html>
