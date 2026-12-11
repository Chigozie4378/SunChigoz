@extends('identity.layout')
@section('title', 'Director password recovery')
@section('content')
<h1 class="mt-5 text-3xl font-semibold">Recover Director password</h1>
<p class="mt-3">Requires an approved company computer, your existing authenticator and previously issued offline recovery key. The key is consumed and all sessions are revoked. This does not replace your authenticator.</p>
<form class="mt-5 space-y-3 rounded border p-4" method="post" action="/management/recover-password">@csrf
    <label class="block">Username <input class="block rounded border p-2" name="username" required autocomplete="username" maxlength="32"></label>
    <label class="block">Offline recovery key <input class="block rounded border p-2" type="password" name="recovery" required maxlength="64" autocomplete="off"></label>
    <label class="block">New password (14–72 bytes) <input class="block rounded border p-2" type="password" name="new_password" required autocomplete="new-password"></label>
    <label class="block">Confirm password <input class="block rounded border p-2" type="password" name="new_password_confirmation" required autocomplete="new-password"></label>
    <label class="block">Fresh authenticator code <input class="block rounded border p-2" name="code" required inputmode="numeric" pattern="[0-9]{6}" autocomplete="one-time-code"></label>
    <button class="rounded border px-4 py-2" type="submit">Consume recovery key and reset password</button>
</form>
<p class="mt-3">After signing in with a new code, generate a replacement offline recovery key.</p>
<p class="mt-3"><a class="underline" href="/management/login">Return to sign-in</a></p>
@endsection
