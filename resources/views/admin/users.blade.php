@extends('layouts.app')
@section('title', 'Users')

@section('content')
<div class="page-head">
    <div>
        <h1>All users</h1>
        <p class="sub">Manage user roles, suspend or unsuspend accounts, or permanently delete users.</p>
    </div>
    <div class="row">
        <a class="btn btn-secondary" href="{{ route('admin.analytics') }}"><x-icon name="chart"/> Platform analytics</a>
        <a class="btn btn-secondary" href="{{ route('admin.roles') }}"><x-icon name="shield"/> Roles &amp; permissions</a>
    </div>
</div>

<div class="card">
    <div class="tabs">
        <a class="tab {{ ! $role && ! ($status ?? null) ? 'active' : '' }}" href="{{ route('admin.users') }}">All</a>
        @foreach (\App\Models\User::ROLES as $r)
            <a class="tab {{ $role === $r ? 'active' : '' }}" href="{{ route('admin.users', ['role' => $r]) }}">{{ ucfirst($r) }}s</a>
        @endforeach
        <a class="tab {{ ($status ?? null) === 'suspended' ? 'active' : '' }}" href="{{ route('admin.users', ['status' => 'suspended']) }}">Suspended</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Verified</th><th>Status</th><th>Change role</th><th>Account actions</th></tr></thead>
            <tbody>
            @foreach ($users as $u)
                <tr>
                    <td>{{ $u->id }}</td>
                    <td><strong>{{ $u->name }}</strong></td>
                    <td>{{ $u->email }}</td>
                    <td><span class="badge">{{ ucfirst($u->role) }}</span></td>
                    <td>{{ $u->email_verified_at ? 'Yes' : 'No' }}</td>
                    <td>
                        @if (! $u->is_active) <span class="badge badge-red">Suspended</span>
                        @elseif ($u->deactivated_at) <span class="badge badge-gray">Deactivated</span>
                        @else <span class="badge badge-green">Active</span> @endif
                    </td>
                    <td>
                        @if ($u->id === auth()->id())
                            <span class="muted small">You</span>
                        @elseif ($u->role === 'collaborator')
                            <span class="muted small">Managed by seller</span>
                        @else
                            <form method="POST" action="{{ route('admin.users.role', $u) }}" class="row" style="flex-wrap:nowrap">
                                @csrf @method('PUT')
                                <select name="role" style="width:auto;padding:6px 8px">
                                    @foreach (['seller', 'designer', 'admin'] as $r) <option value="{{ $r }}" @selected($u->role === $r)>{{ ucfirst($r) }}</option> @endforeach
                                </select>
                                <button class="btn btn-secondary btn-sm" type="submit">Save</button>
                            </form>
                        @endif
                    </td>
                    <td class="nowrap">
                        @if ($u->id === auth()->id())
                            <span class="muted small">—</span>
                        @else
                            @if ($u->is_active)
                                <form method="POST" action="{{ route('admin.users.suspend', $u) }}" class="inline" data-confirm="Suspend {{ $u->name }}?">
                                    @csrf
                                    <button class="btn btn-secondary btn-sm" type="submit">Suspend</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('admin.users.unsuspend', $u) }}" class="inline">
                                    @csrf
                                    <button class="btn btn-sm" type="submit">Unsuspend</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('admin.users.destroy', $u) }}" class="inline" data-confirm="Permanently delete {{ $u->name }} and all their workspace data?">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt">{{ $users->links('partials.pagination') }}</div>
</div>
@endsection
