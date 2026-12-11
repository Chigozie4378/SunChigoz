@extends('identity.layout')
@section('title', 'Employee sign-in')
@section('content')
    <h1 class="mt-5 text-3xl font-semibold">Employee sign-in</h1>
    <p class="mt-3">Authorized device detected. Local development — controlled authenticator-code fallback.</p>
    @if (session('scz.sign_in_required'))<p class="mt-3" role="status">Your session is no longer valid. Please sign in again.</p>@endif
    @isset($error)<p class="mt-3" role="alert">{{ $error }}</p>@endisset
    <form method="post" action="/management/login" class="mt-6 space-y-4">
        @csrf
        <label class="block">Username<input class="mt-1 block w-full rounded border p-2" type="text" name="username" autocomplete="username" autocapitalize="none" spellcheck="false" required maxlength="32"></label>
        <label class="block">Password<input class="mt-1 block w-full rounded border p-2" type="password" name="password" autocomplete="current-password" required maxlength="72"></label>
        <label class="block">Authenticator code<input class="mt-1 block w-full rounded border p-2" name="code" autocomplete="one-time-code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required></label>
        <button class="rounded border px-4 py-2" type="submit">Sign in securely</button>
    </form>
    <p class="mt-5"><a class="underline" href="/management/staff-activate">Activate invited employee account</a></p>
    <p class="mt-3"><a class="underline" href="/management/recover-director">Recover lost Director authenticator</a></p>
    <p class="mt-3"><a class="underline" href="/management/recover-password">Recover lost Director password</a></p>
@endsection
