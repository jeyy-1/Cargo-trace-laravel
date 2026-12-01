@extends('layouts.app')

@section('title', 'Carriers')
@section('subtitle', 'Transport partners moving CargoTrace shipments')

@section('content')
    @php($isAdmin = auth()->user()->isAdmin())

    <div class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-slate-900">Carriers</h1>
                <p class="mt-0.5 text-sm text-slate-500">{{ $stats['total'] }} carrier(s) · {{ $stats['active'] }} active · {{ $stats['inactive'] }} inactive</p>
            </div>
            @if ($isAdmin)
                <button type="button" class="btn btn-primary" data-modal-open="carrier-add-modal">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 4.5v15m7.5-7.5h-15"/></svg>
                    Add carrier
                </button>
            @endif
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="stat-card">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total carriers</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ $stats['total'] }}</p>
            </div>
            <div class="stat-card">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Active</p>
                <p class="mt-2 text-2xl font-bold text-emerald-600">{{ $stats['active'] }}</p>
            </div>
            <div class="stat-card">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Inactive</p>
                <p class="mt-2 text-2xl font-bold text-slate-500">{{ $stats['inactive'] }}</p>
            </div>
        </div>

        <form method="GET" action="{{ route('carriers.index') }}" class="card flex flex-col gap-3 p-4 sm:flex-row sm:items-end">
            <div class="flex-1">
                <label for="q" class="label">Search</label>
                <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" class="input" placeholder="Carrier name or code">
            </div>
            <div class="sm:w-48">
                <label for="status" class="label">Status</label>
                <select id="status" name="status" class="select">
                    <option value="">All</option>
                    <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option>
                    <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactive</option>
                </select>
            </div>
            <button type="submit" class="btn btn-dark">Filter</button>
            <a href="{{ route('carriers.index') }}" class="btn btn-secondary">Reset</a>
        </form>

        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Carrier</th>
                            <th>Contact</th>
                            <th>Shipments</th>
                            <th>Status</th>
                            @if ($isAdmin)
                                <th class="text-right">Actions</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($carriers as $carrier)
                            <tr>
                                <td>
                                    <p class="text-sm font-semibold text-slate-800">{{ $carrier->name }}</p>
                                    <p class="font-mono text-[11px] text-slate-400">{{ $carrier->code }}</p>
                                    @if ($carrier->tracking_url)
                                        <a href="{{ $carrier->tracking_url }}" target="_blank" rel="noopener" class="text-[11px] text-sky-700 hover:underline">Carrier tracking portal</a>
                                    @endif
                                </td>
                                <td class="text-xs text-slate-600">
                                    {{ $carrier->contact_person ?? '—' }}
                                    @if ($carrier->contact_email)<p class="text-[11px] text-slate-400">{{ $carrier->contact_email }}</p>@endif
                                    @if ($carrier->contact_phone)<p class="text-[11px] text-slate-400">{{ $carrier->contact_phone }}</p>@endif
                                </td>
                                <td>
                                    <span class="chip">{{ $carrier->shipments_count }} shipment(s)</span>
                                </td>
                                <td>
                                    @if ($carrier->is_active)
                                        <span class="badge bg-emerald-50 text-emerald-700 ring-emerald-200">Active</span>
                                    @else
                                        <span class="badge bg-slate-100 text-slate-500 ring-slate-200">Inactive</span>
                                    @endif
                                </td>
                                @if ($isAdmin)
                                    <td class="text-right">
                                        <div class="flex items-center justify-end gap-1">
                                            <button type="button" class="btn btn-secondary btn-sm" data-modal-open="carrier-edit-{{ $carrier->id }}">Edit</button>
                                            <form method="POST" action="{{ route('carriers.destroy', $carrier) }}"
                                                data-confirm="Delete carrier {{ $carrier->name }}? Carriers referenced by shipments cannot be deleted.">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-ghost btn-sm text-rose-600 hover:bg-rose-50">Delete</button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $isAdmin ? 5 : 4 }}">
                                    <div class="empty-state">
                                        <p class="text-sm font-semibold text-slate-700">No carriers found</p>
                                        <p class="text-xs text-slate-500">Adjust the filters or add a new carrier.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($carriers->hasPages())
                <div class="flex flex-col gap-3 border-t border-slate-100 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-slate-500">Showing {{ $carriers->firstItem() }}–{{ $carriers->lastItem() }} of {{ $carriers->total() }}</p>
                    {{ $carriers->links() }}
                </div>
            @endif
        </div>
    </div>

    @if ($isAdmin)
        {{-- Add carrier modal --}}
        <div id="carrier-add-modal" class="modal-overlay hidden">
            <div class="modal-panel">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">Add carrier</h2>
                        <p class="mt-0.5 text-sm text-slate-500">Create a transport partner for shipments.</p>
                    </div>
                    <button type="button" class="btn-icon" data-modal-close aria-label="Close">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 18 18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('carriers.store') }}" class="mt-5 space-y-4">
                    @csrf
                    @include('carriers._form', ['carrier' => null])

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
                        <button type="submit" class="btn btn-primary">Create carrier</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Edit modals --}}
        @foreach ($carriers as $carrier)
            <div id="carrier-edit-{{ $carrier->id }}" class="modal-overlay hidden">
                <div class="modal-panel">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <h2 class="text-lg font-bold text-slate-900">Edit carrier</h2>
                            <p class="mt-0.5 text-sm text-slate-500">{{ $carrier->name }} · {{ $carrier->code }}</p>
                        </div>
                        <button type="button" class="btn-icon" data-modal-close aria-label="Close">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 18 18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <form method="POST" action="{{ route('carriers.update', $carrier) }}" class="mt-5 space-y-4">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_edit_id" value="{{ $carrier->id }}">
                        @include('carriers._form', ['carrier' => $carrier])

                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
                            <button type="submit" class="btn btn-primary">Save changes</button>
                        </div>
                    </form>
                </div>
            </div>
        @endforeach

        @if ($errors->any() && old('_edit_id'))
            <script>window.__reopenModal = 'carrier-edit-{{ (int) old('_edit_id') }}';</script>
        @elseif ($errors->any())
            <script>window.__reopenModal = 'carrier-add-modal';</script>
        @endif
    @endif
@endsection
