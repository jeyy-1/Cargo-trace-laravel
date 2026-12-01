@extends('layouts.app')

@section('title', 'Notifications')
@section('subtitle', 'Shipment alerts and operational updates')

@section('content')
    <div class="space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-slate-900">Notifications</h1>
                <p class="mt-0.5 text-sm text-slate-500">{{ $unreadCount }} unread · {{ $notifications->total() }} total</p>
            </div>
            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="btn btn-secondary">Mark all as read</button>
                </form>
            @endif
        </div>

        <div class="card divide-y divide-slate-100">
            @forelse ($notifications as $notification)
                <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-start sm:justify-between {{ $notification->read_at ? '' : 'bg-sky-50/50' }}">
                    <div class="flex min-w-0 gap-3">
                        <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full {{ $notification->iconClasses() }}">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/></svg>
                        </span>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-sm font-semibold text-slate-900">{{ $notification->title }}</p>
                                @if (! $notification->read_at)
                                    <span class="badge bg-sky-100 text-sky-700 ring-sky-200">New</span>
                                @endif
                            </div>
                            <p class="mt-1 text-xs leading-relaxed text-slate-600">{{ $notification->message }}</p>
                            <p class="mt-1.5 text-[11px] text-slate-400">
                                {{ $notification->created_at?->format('d M Y H:i') }} · {{ $notification->created_at?->diffForHumans() }}
                                @if ($notification->shipment_id)
                                    · <a href="{{ route('shipments.show', $notification->shipment_id) }}" class="text-sky-700 hover:underline">Open shipment</a>
                                @endif
                            </p>
                        </div>
                    </div>

                    @if (! $notification->read_at)
                        <form method="POST" action="{{ route('notifications.read', $notification) }}" class="shrink-0">
                            @csrf
                            <button type="submit" class="btn btn-secondary btn-sm">Mark read</button>
                        </form>
                    @endif
                </div>
            @empty
                <div class="empty-state">
                    <p class="text-sm font-semibold text-slate-700">No notifications</p>
                    <p class="text-xs text-slate-500">Shipment updates and exception alerts will appear here.</p>
                </div>
            @endforelse
        </div>

        @if ($notifications->hasPages())
            <div class="card flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs text-slate-500">Showing {{ $notifications->firstItem() }}–{{ $notifications->lastItem() }} of {{ $notifications->total() }}</p>
                {{ $notifications->links() }}
            </div>
        @endif
    </div>
@endsection
