@extends('identity.layout')
@section('title', 'One-time device invitation')
@section('content')
    <h1 class="mt-5 text-3xl font-semibold">One-time device invitation</h1>
    <p class="mt-3">Provide this code securely to the company computer that already holds its issued device certificate. It expires in 30 minutes and may be used once.</p>
    <p class="mt-4 break-all rounded border p-4 font-mono" aria-label="One-time invitation">{{ $invitation }}</p>
    <p class="mt-3">On that computer, open https://inv.sunchigoz.test:8443/management/enroll and submit the code. The request remains pending until you approve it.</p>
    <p class="mt-4"><a class="underline" href="/management/devices">Return to Authorized computers</a></p>
@endsection
