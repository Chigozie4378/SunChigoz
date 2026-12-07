@extends('identity.layout')
@section('title', 'Employee invitation')
@section('content')
<h1 class="mt-5 text-3xl font-semibold">One-time staff activation</h1>
<p class="mt-3">Share privately with the intended employee only. Expires in 30 minutes. The employee must use an approved computer in the assigned branch.</p>
<p class="mt-3 break-all font-mono">{{ $invite }}</p>
<p class="mt-3">Activation: /management/staff-activate (sign out first, or use a separate browser profile).</p>
<p class="mt-3"><a class="underline" href="/management/staff">Back to employees</a></p>
@endsection
