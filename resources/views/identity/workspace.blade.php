<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Overview — SunChigoz Enterprise</title>
    @if (is_file(public_path('build/manifest.json')) && ! is_file(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.ts'])
    @endif
</head>
<body data-entry="management" class="min-h-screen font-sans">
    <div id="scz-workspace" data-name="{{ $actor->name }}" data-role="{{ $actor->role_code }}" data-branch="{{ $presentation['branch'] }}">
        {{-- This functional, escaped fallback is available if the compiled JS is unavailable. --}}
        <main class="mx-auto max-w-3xl p-6">
            <h1 class="text-3xl font-semibold">SunChigoz Enterprise</h1>
            <p>Signed in as {{ $actor->name }} ({{ $actor->role_code }}) · {{ $presentation['branch'] }}</p>
            <nav aria-label="Management pages">
                @foreach ($presentation['links'] as $link)
                    <p class="mt-3"><a class="underline" data-page="{{ $link['id'] }}" data-group="{{ $link['group'] }}" href="{{ $link['href'] }}">{{ $link['label'] }}</a></p>
                @endforeach
            </nav>
            <form method="post" action="/management/logout" class="mt-5">@csrf<button class="rounded border px-4 py-2" type="submit">Sign out</button></form>
            <p class="mt-5">Local development only. Business modules are not enabled.</p>
        </main>
    </div>
</body>
</html>
