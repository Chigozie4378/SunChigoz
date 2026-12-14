@php($shell = request()->attributes->get('scz.shell'))
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — SunChigoz</title>
    @if (is_file(public_path('build/manifest.json')) && ! is_file(public_path('hot')))
        @if (is_array($shell))
            @vite(['resources/css/app.css', 'resources/js/app.ts'])
        @else
            @vite(['resources/css/app.css'])
        @endif
    @endif
</head>
<body data-entry="management" class="min-h-screen font-sans">
@if (is_array($shell))
    <div id="scz-workspace" data-name="{{ $shell['name'] }}" data-role="{{ $shell['role'] }}" data-branch="{{ $shell['branch'] }}" data-current-path="{{ request()->getPathInfo() }}" data-pricing-notices="{{ $pricingNoticeCount ?? 0 }}">
        <nav aria-label="Management pages" class="scz-fallback-nav mx-auto max-w-3xl p-4">
            @foreach ($shell['links'] as $link)
                <a class="underline" data-page="{{ $link['id'] }}" data-group="{{ $link['group'] }}" href="{{ $link['href'] }}">{{ $link['label'] }}</a>@if ($link['id'] === 'pricing' && ($pricingNoticeCount ?? 0) > 0) <span>({{ $pricingNoticeCount }} pending reviews)</span>@endif
            @endforeach
            <form method="post" action="/management/logout">@csrf<button class="rounded border px-4 py-2" type="submit">Sign out</button></form>
        </nav>
    </div>
    <div id="scz-page-content" class="scz-administration mx-auto max-w-3xl p-4">
        @yield('content')
    </div>
@else
<main class="scz-auth-main mx-auto max-w-3xl px-4 py-12 sm:px-8">
    <article class="scaffold rounded-2xl p-6 sm:p-10">
        <header class="scaffold-brand text-sm font-bold tracking-widest uppercase">SunChigoz Enterprise</header>
        @yield('content')
    </article>
</main>
@endif
</body>
</html>
