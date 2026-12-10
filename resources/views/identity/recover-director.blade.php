@extends('identity.layout')
@section('title', 'Director authenticator recovery')
@section('content')
<h1 class="mt-5 text-3xl font-semibold">Recover Director authenticator</h1>
<p class="mt-3">Use only if your old authenticator is unavailable and you have a previously issued offline recovery key, current password and approved computer. Add the following private key to a new time-based authenticator entry (SHA1, six digits, 30 seconds). Complete within ten minutes.</p>
<p class="mt-3 break-all font-mono">{{ $key }}</p>
<form class="mt-5 space-y-3 rounded border p-4" method="post" action="/management/recover-director">@csrf
    <label class="block">Username <input class="block rounded border p-2" name="username" required autocomplete="username"></label>
    <label class="block">Current password <input class="block rounded border p-2" name="password" type="password" required autocomplete="current-password"></label>
    <label class="block">Offline recovery key <input class="block rounded border p-2" name="recovery" type="password" maxlength="64" required autocomplete="off"></label>
    <label class="block">Code from NEW authenticator <input class="block rounded border p-2" name="code" inputmode="numeric" pattern="[0-9]{6}" required autocomplete="off"></label>
    <button class="rounded border px-4 py-2">Consume recovery key and replace authenticator</button>
</form>
<p class="mt-3">After success, sign in normally with a fresh code and generate a replacement offline recovery key.</p>
<p class="mt-3"><a class="underline" href="/management/login">Return to sign-in</a></p>
@endsection
