@extends('identity.layout')
@section('title', 'Employee management')
@section('content')
<h1 class="mt-5 text-3xl font-semibold">Employee management</h1>
<p class="mt-3"><a class="underline" href="/management/workspace">Back to workspace</a></p>
<p class="mt-3">Employees in your current computer's branch. New employees receive only workspace access, not business permissions.</p>
<form class="mt-5 space-y-3 rounded border p-4" method="post" action="/management/staff">@csrf
    <h2 class="font-semibold">Register employee</h2>
    <label class="block">Full name <input class="block rounded border p-2" name="name" maxlength="120" required></label>
    <label class="block">Username <input class="block rounded border p-2" name="username" maxlength="32" required></label>
    <label class="block">Primary role <select class="block rounded border p-2" name="role" required>
        @foreach (['staff','manager','cashier','accountant','digiter'] as $role)<option value="{{ $role }}">{{ ucfirst($role) }}</option>@endforeach
    </select></label>
    <label class="block">Fresh authenticator code <input class="block rounded border p-2" name="code" inputmode="numeric" pattern="[0-9]{6}" required autocomplete="off"></label>
    <button class="rounded border px-4 py-2">Create pending account</button>
</form>
<div class="scz-admin-table mt-5">
    <h2 class="font-semibold">Registered employees ({{ count($staff) }})</h2>
    <div data-scz-table-filter></div>
    <div class="scz-table-scroll"><table><thead><tr><th scope="col">Employee</th><th scope="col">Username</th><th scope="col">Role</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead><tbody>
@foreach ($staff as $employee)
    <tr data-scz-row="{{ $employee->name }} {{ $employee->username }} {{ $employee->role_code }} {{ $employee->status }}"><td>{{ $employee->name }}</td><td>{{ $employee->username }}</td><td>{{ ucfirst($employee->role_code) }}</td><td><span class="scz-admin-status" data-status="{{ $employee->status }}">{{ ucfirst($employee->status) }}</span></td><td>
    @if ($employee->role_code === 'director')
        <span>Protected</span>
    @else
    <details><summary>Manage employee</summary>
        @if ($employee->role_code !== 'director' && in_array($employee->status, ['pending','active','suspended'], true))
            @php($action = match($employee->status) {'pending'=>'reinvite','active'=>'suspend',default=>'restore'})
            <form class="mt-3 space-y-2" method="post" action="/management/staff/{{ $employee->id }}/{{ $action }}">@csrf
                <label class="block">Fresh authenticator code <input class="block rounded border p-2" name="code" inputmode="numeric" pattern="[0-9]{6}" required autocomplete="off"></label>
                <button class="rounded border px-4 py-2">{{ ucfirst($action) }}</button>
            </form>
        @endif
        @if ($employee->role_code !== 'director' && $employee->status === 'active')
            <form class="mt-4 space-y-2 border-t pt-3" method="post" action="/management/staff/{{ $employee->id }}/recover">@csrf
                <p>After verifying the employee in person: invalidate their password, MFA and sessions and issue a new private activation invitation. Existing access exceptions remain unchanged.</p>
                <label class="block"><input type="checkbox" name="confirmed" value="yes" required> Employee identity verified; authorize recovery</label>
                <label class="block">Fresh authenticator code <input class="block rounded border p-2" name="code" inputmode="numeric" pattern="[0-9]{6}" required autocomplete="off"></label>
                <button class="rounded border px-4 py-2">Reset credentials and issue recovery invitation</button>
            </form>
        @endif
        @if ($employee->status === 'active' && count($branchOptions) > 0)
            <form class="mt-4 space-y-2 border-t pt-3" method="post" action="/management/staff/{{ $employee->id }}/branch">@csrf
                <h3>Branch membership</h3>
                <p>Assign or remove branch membership. This revokes the employee's sessions. Membership does not automatically create an explicit workspace grant. Removed branch allows are cleared; denies remain.</p>
                <label class="block">Branch <select class="block rounded border p-2" name="branch" required>
                    @foreach ($branchOptions as $branch)<option value="{{ $branch->id }}">{{ $branch->name }} @if (in_array((int) $branch->id, $employee->assigned_branches, true)) (assigned) @endif</option>@endforeach
                </select></label>
                <label class="block">Action <select class="block rounded border p-2" name="action" required><option value="add">Assign branch</option><option value="remove">Remove branch</option></select></label>
                <label class="block">Fresh authenticator code <input class="block rounded border p-2" name="code" inputmode="numeric" pattern="[0-9]{6}" required autocomplete="off"></label>
                <button class="rounded border px-4 py-2" type="submit">Update branch membership</button>
            </form>
        @endif
    </details>
    @endif
    </td></tr>
@endforeach
    </tbody></table></div>
</div>
@endsection
