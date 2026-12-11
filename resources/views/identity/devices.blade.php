@extends('identity.layout')
@section('title', 'Authorized computers')
@section('content')
    <h1 class="mt-5 text-3xl font-semibold">Authorized computers</h1>
    <p class="mt-3"><a class="underline" href="/management/workspace">Back to workspace</a></p>
    <p class="mt-3">Approve a staged company device or revoke its access. Each change requires a new authenticator code. You cannot revoke your current computer here. Private key creation and offline certificate signing are separate from approval. <a class="underline" href="/management/branches">Manage branches and terminal assignments</a>.</p>
    <form method="post" action="/management/devices/invite" class="mt-5 rounded border p-4">
        @csrf
        <h2 class="font-semibold">Invite a company computer to this branch</h2>
        <p>For a computer that already holds an issued SunChigoz device certificate. The invitation expires in 30 minutes and is usable once.</p>
        <label class="mt-3 block">Fresh authenticator code<input class="mt-1 block rounded border p-2" name="code" autocomplete="one-time-code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required></label>
        <button class="mt-2 rounded border px-4 py-2" type="submit">Create one-time invitation</button>
    </form>
    <section class="mt-5 rounded border p-4">
        <h2 class="font-semibold">Certificate lifecycle</h2>
        <p>Create a fresh non-exportable key on the intended company PC, sign its request with the offline SunChigoz CA, install the issued certificate, then use a one-time invitation to submit the actual TLS peer for approval. Confirm the full SHA-256 fingerprint in person. Renew before expiry; never export the CA signing key into the application.</p>
        <p>To renew or replace the computer you are using now, first approve and test another certificate-bearing device, sign in with it, then retire the old device from that session. The application never retires your current device from this page.</p>
        @if (collect($devices)->contains(fn ($device) => $device->status === 'approved' && ! $device->is_current) && collect($devices)->contains(fn ($device) => $device->status === 'pending'))
            <form method="post" action="/management/devices/replace" class="mt-4">
                @csrf
                <h3>Replace another approved computer</h3>
                <p>Activate the new pending certificate and revoke the old computer and all its sessions in one operation. Both computers must belong to the same branch. Its former terminal becomes unassigned; reassign it from Branches and terminals.</p>
                <label class="block">Old computer <select name="old_device" required><option value="">Select old computer</option>@foreach ($devices as $device) @if ($device->status === 'approved' && ! $device->is_current)<option value="{{ $device->id }}">{{ $device->name }} · {{ $device->branch_name }} (#{{ $device->id }})</option>@endif @endforeach</select></label>
                <label class="block">New pending computer <select name="new_device" required><option value="">Select replacement</option>@foreach ($devices as $device) @if ($device->status === 'pending')<option value="{{ $device->id }}">{{ $device->name }} · {{ $device->branch_name }} (#{{ $device->id }})</option>@endif @endforeach</select></label>
                <label class="block"><input type="checkbox" name="confirmed" value="yes" required> I have verified the replacement fingerprint and authorize revocation of the old computer.</label>
                <label class="block">Fresh authenticator code <input name="code" autocomplete="one-time-code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required></label>
                <button type="submit">Approve replacement and revoke old computer</button>
            </form>
        @endif
    </section>
    @forelse ($devices as $device)
        <section class="mt-5 rounded border p-4">
            <h2 class="font-semibold">{{ $device->name }} <small>#{{ $device->id }}</small></h2>
            <p>{{ $device->branch_name }} · {{ $device->status }} @if ($device->is_current) · Current computer @endif</p>
            @if ($device->fingerprint)
                <p class="mt-2 break-all font-mono text-sm">SHA-256: {{ $device->fingerprint }}</p>
                <p class="text-sm">Certificate expires {{ gmdate('Y-m-d', (int) $device->expires_at) }} UTC</p>
                @if ($device->status !== 'revoked')
                    @php($remaining = (int) $device->expires_at - time())
                    @if ($remaining <= 0)<p class="scz-cert-warning" role="status">Expired · sign-in is denied</p>
                    @elseif ($remaining <= 30 * 86400)<p class="scz-cert-warning" role="status">Renewal due within 30 days</p>
                    @else<p class="text-sm">{{ (int) floor($remaining / 86400) }} days remaining</p>@endif
                @endif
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
