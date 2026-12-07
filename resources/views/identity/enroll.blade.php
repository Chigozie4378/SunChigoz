@extends('identity.layout')
@section('title', 'Device enrollment')
@section('content')
    <h1 class="mt-5 text-3xl font-semibold">Request company computer access</h1>
    <p class="mt-3 break-all font-mono text-sm">Device SHA-256: {{ $fingerprint }}</p>
    @if ($submitted ?? false)
        <p class="mt-4" role="status">Request submitted. Wait for Director approval. No management access has been granted.</p>
    @else
        <p class="mt-3">Your issued client certificate was verified. Enter your one-time Director invitation to request authorization.</p>
        <form method="post" action="/management/enroll" class="mt-6 space-y-4">
            @csrf
            <label class="block">Company computer label<input class="mt-1 block w-full rounded border p-2" name="name" maxlength="120" required></label>
            <label class="block">One-time invitation<input class="mt-1 block w-full rounded border p-2" type="password" name="invitation" autocomplete="off" pattern="[a-f0-9]{64}" maxlength="64" required></label>
            <button class="rounded border px-4 py-2" type="submit">Request approval</button>
        </form>
    @endif
@endsection
