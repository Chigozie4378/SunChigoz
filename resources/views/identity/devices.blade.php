@extends('identity.layout')
@section('title', 'Authorized computers')
@section('content')
    <h1 class="mt-5 text-3xl font-semibold">Authorized computers</h1>
    <p class="mt-3"><a class="underline" href="/management/workspace">Back to workspace</a></p>
    <p class="mt-3">Approve a staged company device or revoke its access. Each change requires a new authenticator code. You cannot revoke your current computer here. Certificate issuance is separate. <a class="underline" href="/management/branches">Manage branches and terminal assignments</a>.</p>
    <form method="post" action="/management/devices/invite" class="mt-5 rounded border p-4">
        @csrf
        <h2 class="font-semibold">Invite a company computer to this branch</h2>
        <p>For a computer that already holds an issued SunChigoz device certificate. The invitation expires in 30 minutes and is usable once.</p>
        <label class="mt-3 block">Fresh authenticator code<input class="mt-1 block rounded border p-2" name="code" autocomplete="one-time-code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required></label>
        <button class="mt-2 rounded border px-4 py-2" type="submit">Create one-time invitation</button>
    </form>
    @forelse ($devices as $device)
        <section class="mt-5 rounded border p-4">
            <h2 class="font-semibold">{{ $device->name }}</h2>
            <p>{{ $device->branch_name }} · {{ $device->status }} @if ($device->is_current) · Current computer @endif</p>
            @if ($device->fingerprint)
                <p class="mt-2 break-all font-mono text-sm">SHA-256: {{ $device->fingerprint }}</p>
                <p class="text-sm">Certificate expires {{ gmdate('Y-m-d', (int) $device->expires_at) }} UTC</p>
                <p class="text-sm">Verify the fingerprint against the intended computer before approving.</p>
            @endif
            @if (! $device->is_current && in_array($device->status, ['pending', 'approved'], true))
                @foreach ($device->status === 'pending' ? ['approve', 'revoke'] : ['revoke'] as $action)
                    <form method="post" action="/management/devices/{{ $device->id }}/{{ $action }}" class="mt-4">
                        @csrf
                        <label class="block">Fresh code to {{ $action }} {{ $device->name }}<input class="mt-1 block rounded border p-2" name="code" autocomplete="one-time-code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required></label>
                        <button class="mt-2 rounded border px-4 py-2" type="submit">{{ ucfirst($action) }} computer</button>
                    </form>
                @endforeach
            @endif
        </section>
    @empty
        <p class="mt-4">No registered devices in your assigned branches.</p>
    @endforelse
@endsection
