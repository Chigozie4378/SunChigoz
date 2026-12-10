@extends('identity.layout')
@section('title', 'Branches and terminals')
@section('content')
<h1 class="mt-5 text-3xl font-semibold">Branches and terminals</h1>
<p class="mt-3"><a class="underline" href="/management/workspace">Back to workspace</a></p>
<p class="mt-3">Create branches and their default warehouses; register terminals and assign approved computers. A terminal is a logical workstation, not a payment-provider terminal or cash register. An assignment change revokes sessions on that computer.</p>
<form class="mt-5 space-y-3 rounded border p-4" method="post" action="/management/branches/create">@csrf
    <h2 class="font-semibold">Create branch</h2>
    <label class="block">Code <input class="block rounded border p-2" name="branch_code" maxlength="32" required></label>
    <label class="block">Name <input class="block rounded border p-2" name="name" maxlength="120" required></label>
    <label class="block">Default warehouse name <input class="block rounded border p-2" name="warehouse" maxlength="120" required></label>
    <label class="block">Fresh authenticator code <input class="block rounded border p-2" name="code" inputmode="numeric" pattern="[0-9]{6}" required autocomplete="off"></label>
    <button class="rounded border px-4 py-2">Create branch</button>
</form>
@foreach ($branches as $branch)
<section class="mt-5 space-y-3 rounded border p-4">
    <h2 class="text-xl font-semibold">{{ $branch->name }} ({{ $branch->code }})</h2>
    <p>Terminals: @forelse ($branch->terminals as $terminal) {{ $terminal->code }} — {{ $terminal->name }}; @empty None registered. @endforelse</p>
    <form class="space-y-3 border-t pt-3" method="post" action="/management/branches/terminal">@csrf
        <input type="hidden" name="branch" value="{{ $branch->id }}">
        <h3 class="font-semibold">Register terminal</h3>
        <label class="block">Code <input class="block rounded border p-2" name="terminal_code" maxlength="32" required></label>
        <label class="block">Name <input class="block rounded border p-2" name="name" maxlength="120" required></label>
        <label class="block">Fresh code <input class="block rounded border p-2" name="code" inputmode="numeric" pattern="[0-9]{6}" required autocomplete="off"></label>
        <button class="rounded border px-4 py-2">Register terminal</button>
    </form>
    @foreach ($branch->devices as $device)
        <form class="space-y-3 border-t pt-3" method="post" action="/management/branches/assign">@csrf
            <input type="hidden" name="device" value="{{ $device->id }}">
            <h3 class="font-semibold">{{ $device->name }}</h3>
            <label class="block">Terminal <select name="terminal" class="block rounded border p-2">
                <option value="0" @selected($device->terminal_id === null)>Unassigned</option>
                @foreach ($branch->terminals as $terminal)<option value="{{ $terminal->id }}" @selected((int) $device->terminal_id === (int) $terminal->id)>{{ $terminal->code }} — {{ $terminal->name }}</option>@endforeach
            </select></label>
            <label class="block">Fresh code <input class="block rounded border p-2" name="code" inputmode="numeric" pattern="[0-9]{6}" required autocomplete="off"></label>
            <button class="rounded border px-4 py-2">Save assignment and revoke affected sessions</button>
        </form>
    @endforeach
    <form class="space-y-3 border-t pt-3" method="post" action="/management/branches/invite">@csrf
        <input type="hidden" name="branch" value="{{ $branch->id }}">
        <h3 class="font-semibold">Invite computer to this branch</h3>
        <p>The computer must already have an issued company certificate. Invitation alone does not approve access.</p>
        <label class="block">Fresh code <input class="block rounded border p-2" name="code" inputmode="numeric" pattern="[0-9]{6}" required autocomplete="off"></label>
        <button class="rounded border px-4 py-2">Create one-time invitation</button>
    </form>
</section>
@endforeach
@endsection
