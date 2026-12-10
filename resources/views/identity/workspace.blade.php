@extends('identity.layout')
@section('title', 'Management workspace')
@section('content')
    <h1 class="mt-5 text-3xl font-semibold">Management workspace</h1>
    <p class="mt-3">Signed in as {{ $actor->name }} ({{ $actor->role_code }}).</p>
    <p class="mt-5"><a class="underline" href="/management/account">Account security</a></p>
    @if ($actor->role_code === 'director')
        <p class="mt-5"><a class="underline" href="/management/branches">Branches and terminals</a></p>
        <p class="mt-5"><a class="underline" href="/management/devices">Authorized computers</a></p>
        <p class="mt-5"><a class="underline" href="/management/staff">Employee management</a></p>
        <p class="mt-5"><a class="underline" href="/management/access">Roles and access</a></p>
    @endif
    <form method="post" action="/management/logout" class="mt-5">@csrf<button class="rounded border px-4 py-2" type="submit">Sign out</button></form>
    <p class="mt-5">Local development only. Business modules are not enabled.</p>
@endsection
