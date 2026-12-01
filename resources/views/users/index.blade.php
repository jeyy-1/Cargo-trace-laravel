@extends('layouts.app')

@section('title', 'Users')
@section('subtitle', 'Accounts and access control')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-slate-900">Users</h1>
                <p class="mt-0.5 text-sm text-slate-500">{{ $stats['total'] }} accounts · {{ $stats['admins'] }} admin · {{ $stats['operators'] }} operator · {{ $stats['customers'] }} customer</p>
            </div>
            <a href="{{ route('users.create') }}" class="btn btn-primary">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 4.5v15m7.5-7.5h-15"/></svg>
                New user
            </a>
        </div>

        <div class="grid gap-4 grid-cols-2 xl:grid-cols-4">
            <div class="stat-card">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">All accounts</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ $stats['total'] }}</p>
            </div>
            <div class="stat-card">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Administrators</p>
                <p class="mt-2 text-2xl font-bold text-indigo-600">{{ $stats['admins'] }}</p>
            </div>
            <div class="stat-card">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Operators</p>
                <p class="mt-2 text-2xl font-bold text-sky-600">{{ $stats['operators'] }}</p>
            </div>
            <div class="stat-card">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Customers</p>
                <p class="mt-2 text-2xl font-bold text-slate-700">{{ $stats['customers'] }}</p>
            </div>
        </div>

        <form method="GET" action="{{ route('users.index') }}" class="card flex flex-col gap-3 p-4 sm:flex-row sm:items-end">
            <div class="flex-1">
                <label for="q" class="label">Search</label>
                <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" class="input" placeholder="Name, email or company">
            </div>
            <div class="sm:w-52">
                <label for="role" class="label">Role</label>
                <select id="role" name="role" class="select">
                    <option value="">All roles</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->value }}" @selected(($filters['role'] ?? '') === $role->value)>{{ $role->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:w-40">
                <label for="status" class="label">Status</label>
                <select id="status" name="status" class="select">
                    <option value="">All</option>
                    <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option>
                    <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactive</option>
                </select>
            </div>
            <button type="submit" class="btn btn-dark">Filter</button>
            <a href="{{ route('users.index') }}" class="btn btn-secondary">Reset</a>
        </form>

        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Role</th>
                            <th>Company</th>
                            <th>Shipments</th>
                            <th>Status</th>
                            <th>Last login</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $account)
                            <tr>
                                <td>
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-sky-500 to-indigo-600 text-xs font-bold text-white">
                                            {{ strtoupper(mb_substr($account->name, 0, 1)) }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-semibold text-slate-800">{{ $account->name }}</p>
                                            <p class="truncate text-[11px] text-slate-400">{{ $account->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge {{ $account->role->badgeClasses() }}">{{ $account->role->label() }}</span></td>
                                <td class="max-w-[180px] truncate text-xs text-slate-600">{{ $account->company ?? '—' }}</td>
                                <td class="text-xs text-slate-600">
                                    @if ($account->isCustomer())
                                        {{ $account->shipments_count }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>
                                    @if ($account->is_active)
                                        <span class="badge bg-emerald-50 text-emerald-700 ring-emerald-200">Active</span>
                                    @else
                                        <span class="badge bg-slate-100 text-slate-500 ring-slate-200">Inactive</span>
                                    @endif
                                </td>
                                <td class="text-xs text-slate-500">{{ $account->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                                <td class="text-right">
                                    <div class="flex items-center justify-end gap-1">
                                        <a href="{{ route('users.edit', $account) }}" class="btn btn-secondary btn-sm">Edit</a>
                                        @if (! $account->is(auth()->user()))
                                            <form method="POST" action="{{ route('users.destroy', $account) }}"
                                                data-confirm="Delete account {{ $account->email }}? Customers with shipments cannot be deleted.">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-ghost btn-sm text-rose-600 hover:bg-rose-50">Delete</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">
                                    <div class="empty-state">
                                        <p class="text-sm font-semibold text-slate-700">No users found</p>
                                        <p class="text-xs text-slate-500">Adjust the filters or create a new account.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($users->hasPages())
                <div class="flex flex-col gap-3 border-t border-slate-100 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-slate-500">Showing {{ $users->firstItem() }}–{{ $users->lastItem() }} of {{ $users->total() }}</p>
                    {{ $users->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
