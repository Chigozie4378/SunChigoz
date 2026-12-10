@extends('identity.layout')
@section('title', 'Offline Director recovery key')
@section('content')
<h1 class="mt-5 text-3xl font-semibold">Offline Director recovery key</h1>
<p class="mt-3">This single-use key is displayed only now. Keep it in protected offline custody, separate from your password and authorized computer. Do not screenshot, email, upload or share it. Any previous recovery key has been invalidated.</p>
<p class="mt-4 break-all font-mono">{{ $recovery }}</p>
<p class="mt-3">It can only replace a lost authenticator when you still know your password and have an approved computer. It cannot sign you in or recover a lost computer or forgotten password. Password, username and normal MFA changes invalidate it.</p>
<p class="mt-5"><a class="underline" href="/management/account">Return to account security</a></p>
@endsection
