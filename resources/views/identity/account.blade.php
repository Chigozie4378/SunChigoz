@extends('identity.layout')
@section('title', 'Account security')
@section('content')
<h1 class="mt-5 text-3xl font-semibold">Account security</h1>
<p class="mt-3"><a class="underline" href="/management/workspace">Back to workspace</a></p>
<p class="mt-3">Security changes revoke all your sessions. Sign in again with a fresh code.</p>
<p class="mt-3"><a class="underline" href="/management/sessions">My sessions</a></p>
<form class="mt-5 space-y-3 rounded border p-4" method="post" action="/management/account/username">@csrf
    <h2 class="font-semibold">Change username</h2>
    <label class="block">New username <input class="block rounded border p-2" name="username" maxlength="32" required autocomplete="off"></label>
    <label class="block">Confirm username <input class="block rounded border p-2" name="username_confirmation" maxlength="32" required autocomplete="off"></label>
    <label class="block">Current password <input class="block rounded border p-2" type="password" name="password" required autocomplete="current-password"></label>
    <label class="block">Fresh authenticator code <input class="block rounded border p-2" name="code" inputmode="numeric" pattern="[0-9]{6}" required autocomplete="off"></label>
    <button class="rounded border px-4 py-2">Change username</button>
</form>
<form class="mt-5 space-y-3 rounded border p-4" method="post" action="/management/account/password">@csrf
    <h2 class="font-semibold">Change password</h2>
    <label class="block">Current password <input class="block rounded border p-2" type="password" name="password" required autocomplete="current-password"></label>
    <label class="block">New password (14–72 bytes) <input class="block rounded border p-2" type="password" name="new_password" required autocomplete="new-password"></label>
    <label class="block">Confirm new password <input class="block rounded border p-2" type="password" name="new_password_confirmation" required autocomplete="new-password"></label>
    <label class="block">Fresh authenticator code <input class="block rounded border p-2" name="code" inputmode="numeric" pattern="[0-9]{6}" required autocomplete="off"></label>
    <button class="rounded border px-4 py-2">Change password</button>
</form>
<section class="mt-5 rounded border p-4">
    <h2 class="font-semibold">Replace authenticator</h2>
    @if ($key === null)
        <form class="mt-3" method="post" action="/management/account/prepare-mfa">@csrf<button class="rounded border px-4 py-2">Generate new setup key</button></form>
    @else
        <p class="mt-3">Add a new time-based entry (SHA1, six digits, 30 seconds). Keep the old entry until the new login succeeds. Complete within ten minutes.</p>
        <p class="mt-3 break-all font-mono">{{ $key }}</p>
        <form class="mt-3 space-y-3" method="post" action="/management/account/mfa">@csrf
            <label class="block">Current password <input class="block rounded border p-2" type="password" name="password" required autocomplete="current-password"></label>
            <label class="block">Fresh OLD code <input class="block rounded border p-2" name="code" inputmode="numeric" pattern="[0-9]{6}" required autocomplete="off"></label>
            <label class="block">NEW code <input class="block rounded border p-2" name="new_code" inputmode="numeric" pattern="[0-9]{6}" required autocomplete="off"></label>
            <button class="rounded border px-4 py-2">Replace authenticator</button>
        </form>
    @endif
</section>
@if ($key === null)
<section class="mt-5 rounded border p-4">
    <h2 class="font-semibold">Windows Hello and security keys</h2>
    <p>Check browser capability for the upcoming WebAuthn integration. This check does not register a passkey or change the current password, authenticator or device requirement.</p>
    <div data-scz-webauthn-readiness><p>Browser capability checks require the compiled JavaScript.</p></div>
</section>
@endif
@if ($isDirector)
<form class="mt-5 space-y-3 rounded border p-4" method="post" action="/management/account/recovery-key">@csrf
    <h2 class="font-semibold">Generate offline Director recovery key</h2>
    <p>Store securely offline, separate from the password and authenticator. Use it with an approved computer and the remaining factor if you lose either your password or authenticator. Generating a new key invalidates the previous one.</p>
    <label class="block">Current password <input class="block rounded border p-2" name="password" type="password" required autocomplete="current-password"></label>
    <label class="block">Fresh authenticator code <input class="block rounded border p-2" name="code" inputmode="numeric" pattern="[0-9]{6}" required autocomplete="off"></label>
    <button class="rounded border px-4 py-2">Generate one-time offline recovery key</button>
</form>
@endif
@endsection
