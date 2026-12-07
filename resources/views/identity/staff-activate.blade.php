@extends('identity.layout')
@section('title', 'Activate employee account')
@section('content')
<h1 class="mt-5 text-3xl font-semibold">Activate employee account</h1>
<p class="mt-3">Add a time-based entry to your authenticator using this private key (SHA1, 6 digits, 30 seconds). Do not share it. Complete setup within 10 minutes.</p>
<p class="mt-3 break-all font-mono">{{ $key }}</p>
<form class="mt-5 space-y-3" method="post" action="/management/staff-activate">@csrf
    <label class="block">One-time invitation <input class="block rounded border p-2" name="invite" required autocomplete="off" maxlength="64"></label>
    <label class="block">New password (14–72 bytes) <input class="block rounded border p-2" type="password" name="password" autocomplete="new-password" required></label>
    <label class="block">Confirm password <input class="block rounded border p-2" type="password" name="password_confirmation" autocomplete="new-password" required></label>
    <label class="block">Authenticator code <input class="block rounded border p-2" name="code" inputmode="numeric" pattern="[0-9]{6}" required autocomplete="off"></label>
    <button class="rounded border px-4 py-2">Activate account</button>
</form>
@endsection
