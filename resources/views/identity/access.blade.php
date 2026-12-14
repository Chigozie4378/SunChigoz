@extends('identity.layout')
@section('title', 'Roles and access')
@section('content')
<h1 class="mt-5 text-3xl font-semibold">Roles and access</h1>
<p class="mt-3"><a class="underline" href="/management/workspace">Back to workspace</a></p>
<p class="mt-3">Manage employees assigned to this computer's branch. Global role changes require authority in all the employee's branches; workspace exceptions are scoped to this branch. Director accounts and other protected permissions cannot be edited here. The dedicated Manager pricing delegation below permits proposals only, not publication. Changes revoke the employee's existing sessions. Use a fresh authenticator code for each change.</p>
<p class="mt-3">Workspace access is not permission to perform sales or other business operations. Inherit uses the role's current grant; non-Director roles currently have no default workspace grant.</p>
@forelse ($staff as $employee)
    <section class="mt-4 rounded border p-4">
        <h2 class="font-semibold">{{ $employee->name }}</h2>
        <p>{{ $employee->username }} · {{ $employee->role_code }} · {{ $employee->status }}</p>
        @if ($employee->role_change_allowed)
            <form class="mt-3 space-y-2" method="post" action="/management/access/{{ $employee->id }}/role">@csrf
                <label class="block">Primary role <select class="block rounded border p-2" name="value" required>
                    @foreach (['staff','manager','cashier','accountant','digiter'] as $role)
                        <option value="{{ $role }}" @selected($employee->role_code === $role)>{{ ucfirst($role) }}</option>
                    @endforeach
                </select></label>
                <label class="block">Fresh authenticator code <input class="block rounded border p-2" name="code" inputmode="numeric" pattern="[0-9]{6}" required autocomplete="off"></label>
                <button class="rounded border px-4 py-2">Change role</button>
            </form>
        @endif
        @if ($workspaceAllowed && $employee->status !== 'pending')
            <form class="mt-3 space-y-2" method="post" action="/management/access/{{ $employee->id }}/workspace">@csrf
                <label class="block">Workspace exception <select class="block rounded border p-2" name="value" required>
                    @foreach (['allow','deny','inherit'] as $effect)
                        <option value="{{ $effect }}" @selected(($employee->effect ?? 'inherit') === $effect)>{{ ucfirst($effect) }}</option>
                    @endforeach
                </select></label>
                <label class="block">Fresh authenticator code <input class="block rounded border p-2" name="code" inputmode="numeric" pattern="[0-9]{6}" required autocomplete="off"></label>
                <button class="rounded border px-4 py-2">Update workspace access</button>
            </form>
        @endif
        @if ($workspaceAllowed && $employee->role_code === 'manager' && $employee->status === 'active')
            <form class="mt-3 space-y-2" method="post" action="/management/access/{{ $employee->id }}/pricing">@csrf
                <label class="block">Pricing proposal delegation (this branch) <select name="value" required>
                    @foreach (['allow','deny','inherit'] as $effect)
                        <option value="{{ $effect }}" @selected(($employee->pricing_effect ?? 'inherit') === $effect)>{{ $effect === 'allow' ? 'Allow proposals' : 'Off ('.$effect.')' }}</option>
                    @endforeach
                </select></label>
                <label class="block">Fresh authenticator code <input name="code" inputmode="numeric" pattern="[0-9]{6}" required autocomplete="off"></label>
                <button>Update pricing delegation</button>
                <p>Manager must also have workspace access. Only the Director can publish central prices.</p>
            </form>
        @endif
    </section>
@empty
    <p class="mt-5">No eligible employee accounts in this branch.</p>
@endforelse
@endsection
