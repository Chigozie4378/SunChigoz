@extends('identity.layout')
@section('title', 'My sessions')
@section('content')
<h1 class="mt-5 text-3xl font-semibold">My sessions</h1>
<p class="mt-3"><a class="underline" href="/management/account">Back to account security</a></p>
<p class="mt-3">Recent non-revoked sessions within the session time limits (up to 100). All requests still require a valid certificate and live authorization. Use sign out to end the current session.</p>
@foreach ($sessions as $session)
    <section class="mt-4 rounded border p-4">
        <h2 class="font-semibold">{{ $session->name }} @if ($session->current) · Current session @endif</h2>
        <p>Signed in: {{ gmdate('Y-m-d H:i:s', (int) $session->authenticated_at) }} UTC</p>
        <p>Last activity: {{ gmdate('Y-m-d H:i:s', (int) $session->last_seen_at) }} UTC</p>
        @unless ($session->current)
            <form class="mt-3 space-y-2" method="post" action="/management/sessions/revoke">@csrf
                <input type="hidden" name="selector" value="{{ $session->selector }}">
                <label class="block">Fresh authenticator code <input class="block rounded border p-2" name="code" inputmode="numeric" pattern="[0-9]{6}" required autocomplete="off"></label>
                <button class="rounded border px-4 py-2">Revoke session</button>
            </form>
        @endunless
    </section>
@endforeach
@endsection
