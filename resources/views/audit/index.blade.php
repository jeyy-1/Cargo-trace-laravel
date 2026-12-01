@extends('layouts.app')

@section('title', 'Audit logs')
@section('subtitle', 'Immutable trail of system activity')

@section('content')
    @php
        $actionBadge = function (string $action): string {
            return match (true) {
                str_contains($action, 'created'), str_contains($action, 'opened') => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
                str_contains($action, 'deleted') => 'bg-rose-50 text-rose-700 ring-rose-200',
                str_contains($action, 'updated') => 'bg-sky-50 text-sky-700 ring-sky-200',
                str_contains($action, 'tracking') => 'bg-amber-50 text-amber-800 ring-amber-200',
                str_contains($action, 'exception') => 'bg-orange-50 text-orange-700 ring-orange-200',
                str_contains($action, 'auth') => 'bg-violet-50 text-violet-700 ring-violet-200',
                default => 'bg-slate-100 text-slate-600 ring-slate-200',
            };
        };
    @endphp

    <div class="space-y-5">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900">Audit logs</h1>
            <p class="mt-0.5 text-sm text-slate-500">{{ number_format($logs->total()) }} recorded action(s) · newest first</p>
        </div>

        <form method="GET" action="{{ route('audit.index') }}" class="card p-4">
            <div class="grid gap-3 lg:grid-cols-12">
                <div class="lg:col-span-3">
                    <label for="q" class="label">Search description</label>
                    <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" class="input" placeholder="e.g. SHP-202611">
                </div>
                <div class="lg:col-span-2">
                    <label for="action" class="label">Action</label>
                    <select id="action" name="action" class="select">
                        <option value="">All actions</option>
                        @foreach ($actions as $action)
                            <option value="{{ $action }}" @selected(($filters['action'] ?? '') === $action)>{{ $action }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-2">
                    <label for="entity_type" class="label">Entity</label>
                    <select id="entity_type" name="entity_type" class="select">
                        <option value="">All entities</option>
                        @foreach ($entityTypes as $entityType)
                            <option value="{{ $entityType }}" @selected(($filters['entity_type'] ?? '') === $entityType)>{{ class_basename($entityType) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-2">
                    <label for="user_id" class="label">User</label>
                    <select id="user_id" name="user_id" class="select">
                        <option value="">All users</option>
                        @foreach ($users as $auditUser)
                            <option value="{{ $auditUser->id }}" @selected((string) ($filters['user_id'] ?? '') === (string) $auditUser->id)>{{ $auditUser->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-1">
                    <label for="from" class="label">From</label>
                    <input id="from" name="from" type="date" value="{{ $filters['from'] ?? '' }}" class="input">
                </div>
                <div class="lg:col-span-1">
                    <label for="to" class="label">To</label>
                    <input id="to" name="to" type="date" value="{{ $filters['to'] ?? '' }}" class="input">
                </div>
                <div class="flex items-end gap-2 lg:col-span-1">
                    <button type="submit" class="btn btn-dark w-full">Filter</button>
                </div>
                <div class="flex items-end lg:col-span-12">
                    <a href="{{ route('audit.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800">Reset filters</a>
                </div>
            </div>
        </form>

        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>User</th>
                            <th>Action</th>
                            <th>Description</th>
                            <th>Entity</th>
                            <th>IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($logs as $log)
                            <tr class="align-top">
                                <td class="text-xs text-slate-500">
                                    {{ $log->created_at?->format('d M Y') }}
                                    <p class="text-[11px] text-slate-400">{{ $log->created_at?->format('H:i:s') }}</p>
                                </td>
                                <td class="text-xs">
                                    @if ($log->user)
                                        <p class="font-semibold text-slate-700">{{ $log->user->name }}</p>
                                        <p class="text-[11px] text-slate-400">{{ $log->user->role?->label() }}</p>
                                    @else
                                        <span class="text-slate-400">System</span>
                                    @endif
                                </td>
                                <td><span class="badge {{ $actionBadge($log->action) }}">{{ $log->action }}</span></td>
                                <td class="max-w-[360px] whitespace-normal text-xs text-slate-600">
                                    {{ $log->description }}
                                    @if ($log->old_values || $log->new_values)
                                        <details class="mt-1">
                                            <summary class="cursor-pointer text-[11px] font-semibold text-sky-700">View changes</summary>
                                            <div class="mt-1 grid gap-2 rounded-lg bg-slate-50 p-2 text-[10px] ring-1 ring-inset ring-slate-200">
                                                @if ($log->old_values)
                                                    <div>
                                                        <p class="font-semibold text-slate-500">Before</p>
                                                        <pre class="overflow-x-auto whitespace-pre-wrap break-all text-slate-600">{{ json_encode($log->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                                    </div>
                                                @endif
                                                @if ($log->new_values)
                                                    <div>
                                                        <p class="font-semibold text-slate-500">After</p>
                                                        <pre class="overflow-x-auto whitespace-pre-wrap break-all text-slate-600">{{ json_encode($log->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                                    </div>
                                                @endif
                                            </div>
                                        </details>
                                    @endif
                                </td>
                                <td class="text-xs text-slate-500">
                                    @if ($log->entity_type)
                                        {{ class_basename($log->entity_type) }}
                                        @if ($log->entity_id)
                                            <span class="font-mono text-[11px] text-slate-400">#{{ $log->entity_id }}</span>
                                        @endif
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="font-mono text-[11px] text-slate-400">{{ $log->ip_address ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <div class="empty-state">
                                        <p class="text-sm font-semibold text-slate-700">No audit entries</p>
                                        <p class="text-xs text-slate-500">Actions will be recorded here as users operate the system.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($logs->hasPages())
                <div class="flex flex-col gap-3 border-t border-slate-100 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-slate-500">Showing {{ $logs->firstItem() }}–{{ $logs->lastItem() }} of {{ $logs->total() }}</p>
                    {{ $logs->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
