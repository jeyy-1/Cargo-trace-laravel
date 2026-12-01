@extends('layouts.app')

@section('title', 'Dashboard')
@section('subtitle', auth()->user()->isCustomer() ? 'Your shipment overview' : 'Network operations overview')

@inject('etaService', 'App\Services\EtaService')

@section('content')
    @php
        $onTimeRate = $stats['on_time_rate'];
    @endphp

    <div class="space-y-5">
        {{-- Hero --}}
        <section class="relative overflow-hidden rounded-2xl bg-slate-900 px-6 py-6 text-white shadow-sm sm:px-8">
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_85%_10%,rgba(14,165,233,0.30),transparent_45%),radial-gradient(circle_at_10%_90%,rgba(99,102,241,0.25),transparent_45%)]"></div>
            <div class="relative flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-sky-300">{{ $today->format('l, d F Y') }}</p>
                    <h1 class="mt-2 text-2xl font-bold tracking-tight">Welcome back, {{ \Illuminate\Support\Str::of($user->name)->explode(' ')->first() }}.</h1>
                    <p class="mt-1 max-w-xl text-sm text-slate-300">
                        @if ($user->isCustomer())
                            Track your cargo across Southeast Asia and Europe, and follow every exception until it is resolved.
                        @else
                            Monitor {{ $stats['total'] }} shipments on the Southeast Asia &rarr; Europe network, with {{ $stats['open_exceptions'] }} open exception(s) needing attention.
                        @endif
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="badge bg-white/10 text-white ring-white/20">{{ $user->role->label() }}</span>
                    @if ($user->isStaff())
                        <a href="{{ route('shipments.create') }}" class="btn btn-primary btn-sm">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 4.5v15m7.5-7.5h-15"/></svg>
                            New shipment
                        </a>
                    @endif
                    <a href="{{ route('shipments.index') }}" class="btn btn-sm bg-white/10 text-white ring-1 ring-inset ring-white/20 hover:bg-white/15">View shipments</a>
                </div>
            </div>
        </section>

        {{-- Stat cards --}}
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="stat-card">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total shipments</p>
                        <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900">{{ number_format($stats['total']) }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $stats['delivered'] }} delivered · {{ $stats['in_transit'] }} in transit</p>
                    </div>
                    <span class="stat-icon bg-sky-50 text-sky-600 ring-sky-100">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M21 7.5 12 2.25 3 7.5m18 0-9 5.25m9-5.25v9L12 21.75M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9"/></svg>
                    </span>
                </div>
            </div>

            <div class="stat-card">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">In transit</p>
                        <p class="mt-2 text-3xl font-bold tracking-tight text-amber-600">{{ number_format($stats['in_transit']) }}</p>
                        <p class="mt-1 text-xs text-slate-500">Moving between hub locations</p>
                    </div>
                    <span class="stat-icon bg-amber-50 text-amber-600 ring-amber-100">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375A1.125 1.125 0 0 1 2.25 17.625V6.75A1.125 1.125 0 0 1 3.375 5.625h11.25A1.125 1.125 0 0 1 15.75 6.75v10.875m0 0h2.25a1.125 1.125 0 0 0 1.125-1.125v-4.5l-3.375-3.375"/></svg>
                    </span>
                </div>
            </div>

            <div class="stat-card">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Delayed</p>
                        <p class="mt-2 text-3xl font-bold tracking-tight text-rose-600">{{ number_format($stats['delayed']) }}</p>
                        <p class="mt-1 text-xs text-slate-500">ETA or actual arrival beyond plan</p>
                    </div>
                    <span class="stat-icon bg-rose-50 text-rose-600 ring-rose-100">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                    </span>
                </div>
            </div>

            <div class="stat-card">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Open exceptions</p>
                        <p class="mt-2 text-3xl font-bold tracking-tight text-orange-600">{{ number_format($stats['open_exceptions']) }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $stats['exception_rate'] }}% of all shipments</p>
                    </div>
                    <span class="stat-icon bg-orange-50 text-orange-600 ring-orange-100">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/></svg>
                    </span>
                </div>
            </div>
        </section>

        {{-- KPI strip --}}
        <section class="card">
            <div class="grid divide-y divide-slate-100 sm:grid-cols-3 sm:divide-x sm:divide-y-0">
                <div class="px-5 py-4">
                    <p class="text-xs font-medium text-slate-500">On-time delivery rate</p>
                    <div class="mt-1 flex items-end gap-2">
                        <p class="text-2xl font-bold tracking-tight text-slate-900">{{ $onTimeRate === null ? '—' : $onTimeRate.'%' }}</p>
                        <p class="pb-1 text-[11px] text-slate-400">within {{ (int) config('cargotrace.delay.ontime_threshold_hours') }}h tolerance</p>
                    </div>
                </div>
                <div class="px-5 py-4">
                    <p class="text-xs font-medium text-slate-500">Average delay</p>
                    <div class="mt-1 flex items-end gap-2">
                        <p class="text-2xl font-bold tracking-tight text-slate-900">{{ $stats['avg_delay_hours'] }} h</p>
                        <p class="pb-1 text-[11px] text-slate-400">across delayed shipments</p>
                    </div>
                </div>
                <div class="px-5 py-4">
                    <p class="text-xs font-medium text-slate-500">Closed exceptions</p>
                    <div class="mt-1 flex items-end gap-2">
                        <p class="text-2xl font-bold tracking-tight text-slate-900">{{ max($stats['total'] - $stats['open_exceptions'], 0) }}</p>
                        <p class="pb-1 text-[11px] text-slate-400">shipments without an open case</p>
                    </div>
                </div>
            </div>
        </section>

        {{-- Live network map --}}
        <section class="card overflow-hidden">
            <div class="card-header flex-wrap gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-sm font-semibold text-slate-900">Live network map</h2>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-[0.14em] text-emerald-700 ring-1 ring-inset ring-emerald-200">
                            <span class="relative flex h-1.5 w-1.5">
                                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                                <span class="relative inline-flex h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                            </span>
                            Live
                        </span>
                    </div>
                    <p class="text-xs text-slate-500">Active cargo between origin, last known position and destination.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="chip">{{ $networkMap['stats']['active'] }} active routes</span>
                    <span class="chip">{{ $networkMap['stats']['in_transit'] }} in transit</span>
                    @if ($networkMap['stats']['delayed'] > 0)
                        <span class="badge bg-rose-50 text-rose-700 ring-rose-200">{{ $networkMap['stats']['delayed'] }} delayed</span>
                    @endif
                    <a href="{{ route('shipments.index') }}" class="text-xs font-semibold text-sky-700 hover:text-sky-800">Open register</a>
                </div>
            </div>

            @if (count($networkMap['shipments']) > 0)
                <div class="relative">
                    <div id="network-map" class="ct-map ct-map-network"></div>

                    <div class="pointer-events-none absolute bottom-3 left-3 z-[1000] flex flex-wrap items-center gap-x-3 gap-y-1 rounded-xl bg-white/90 px-3 py-2 text-[11px] font-medium text-slate-600 shadow-sm ring-1 ring-inset ring-slate-200 backdrop-blur">
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-teal-600 ring-2 ring-white"></span>Origin</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full ring-2 ring-white" style="background: conic-gradient(#94a3b8, #0ea5e9, #8b5cf6, #f59e0b, #10b981, #94a3b8)"></span>Position &middot; status</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-indigo-600 ring-2 ring-white"></span>Destination</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-0 w-4 border-t-2 border-dashed border-sky-400"></span>Planned route</span>
                    </div>
                </div>
            @else
                <div class="empty-state py-14">
                    <p class="text-sm font-semibold text-slate-700">No active shipments to plot yet</p>
                    <p class="text-xs text-slate-500">Booked shipments with mapped locations will appear here automatically.</p>
                </div>
            @endif
        </section>

        {{-- Charts --}}
        <section class="grid gap-5 xl:grid-cols-3">
            <div class="card xl:col-span-2">
                <div class="card-header">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900">Shipment intake</h2>
                        <p class="text-xs text-slate-500">New records in the last 14 days</p>
                    </div>
                    <span class="chip">14 days</span>
                </div>
                <div class="relative h-64 px-3 py-4">
                    <canvas id="trend-chart" aria-label="Shipment intake trend"></canvas>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900">Status mix</h2>
                        <p class="text-xs text-slate-500">Current lifecycle distribution</p>
                    </div>
                </div>
                <div class="relative h-64 px-4 py-4">
                    <canvas id="status-chart" aria-label="Shipment status distribution"></canvas>
                </div>
            </div>
        </section>

        <section class="grid gap-5 xl:grid-cols-3">
            @if ($user->isStaff())
                <div class="card">
                    <div class="card-header">
                        <div>
                            <h2 class="text-sm font-semibold text-slate-900">Carrier workload</h2>
                            <p class="text-xs text-slate-500">Shipments per carrier</p>
                        </div>
                        <a href="{{ route('carriers.index') }}" class="text-xs font-semibold text-sky-700 hover:text-sky-800">Manage</a>
                    </div>
                    <div class="relative h-72 px-4 py-4">
                        <canvas id="carrier-chart" aria-label="Shipments per carrier"></canvas>
                    </div>
                </div>
            @else
                <div class="card">
                    <div class="card-header">
                        <div>
                            <h2 class="text-sm font-semibold text-slate-900">Your delivery performance</h2>
                            <p class="text-xs text-slate-500">Based on delivered shipments</p>
                        </div>
                    </div>
                    <div class="space-y-4 px-5 py-5">
                        <div>
                            <div class="flex items-center justify-between text-xs text-slate-500">
                                <span>On-time share</span>
                                <span class="font-semibold text-slate-800">{{ $onTimeRate === null ? 'No deliveries yet' : $onTimeRate.'%' }}</span>
                            </div>
                            <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full bg-gradient-to-r from-sky-500 to-emerald-500" style="width: {{ $onTimeRate ?? 0 }}%"></div>
                            </div>
                        </div>
                        <div class="rounded-xl bg-slate-50 px-4 py-3 text-xs leading-relaxed text-slate-600 ring-1 ring-inset ring-slate-100">
                            A shipment counts as on time when it is delivered within
                            <strong class="text-slate-800">{{ (int) config('cargotrace.delay.ontime_threshold_hours') }} hours</strong>
                            of the expected arrival. Delays beyond that window are flagged automatically.
                        </div>
                        <a href="{{ route('shipments.index', ['delay' => 'delayed']) }}" class="btn btn-secondary btn-sm w-full">Review delayed shipments</a>
                    </div>
                </div>
            @endif

            <div class="card xl:col-span-2">
                <div class="card-header">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900">Recently updated shipments</h2>
                        <p class="text-xs text-slate-500">The latest activity across your scope</p>
                    </div>
                    <a href="{{ route('shipments.index') }}" class="text-xs font-semibold text-sky-700 hover:text-sky-800">View all</a>
                </div>

                <div class="overflow-x-auto">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Shipment</th>
                                <th>Route</th>
                                @if ($user->isStaff())
                                    <th>Customer</th>
                                @endif
                                <th>Status</th>
                                <th>ETA</th>
                                <th>Updated</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentShipments as $shipment)
                                @php($delay = $etaService->analyze($shipment))
                                <tr>
                                    <td>
                                        <a href="{{ route('shipments.show', $shipment) }}" class="link font-mono text-xs">{{ $shipment->shipment_number }}</a>
                                    </td>
                                    <td class="text-xs text-slate-600">
                                        {{ $shipment->origin?->code }} <span class="text-slate-300">&rarr;</span> {{ $shipment->destination?->code }}
                                    </td>
                                    @if ($user->isStaff())
                                        <td class="max-w-[180px] truncate text-xs text-slate-600">{{ $shipment->customer?->company ?? $shipment->customer?->name }}</td>
                                    @endif
                                    <td>
                                        <span class="badge {{ $shipment->current_status->badgeClasses() }}">{{ $shipment->current_status->label() }}</span>
                                    </td>
                                    <td>
                                        <span class="badge {{ $delay['tier']->badgeClasses() }}">{{ $delay['tier']->label() }}</span>
                                    </td>
                                    <td class="text-xs text-slate-500">{{ $shipment->updated_at?->diffForHumans() }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $user->isStaff() ? 6 : 5 }}">
                                        <div class="empty-state">
                                            <p class="text-sm font-semibold text-slate-700">No shipments yet</p>
                                            <p class="text-xs text-slate-500">New shipments will appear here as soon as they are created.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        {{-- Exceptions --}}
        <section class="card">
            <div class="card-header">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">Open exceptions</h2>
                    <p class="text-xs text-slate-500">Cases that still require investigation or resolution</p>
                </div>
                <a href="{{ route('exceptions.index') }}" class="text-xs font-semibold text-sky-700 hover:text-sky-800">All exceptions</a>
            </div>

            <div class="divide-y divide-slate-100">
                @forelse ($recentExceptions as $exception)
                    <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="badge {{ $exception->severity->badgeClasses() }}">{{ $exception->severity->label() }}</span>
                                <span class="text-sm font-semibold text-slate-800">{{ $exception->type->label() }}</span>
                                <a href="{{ route('shipments.show', $exception->shipment) }}" class="font-mono text-xs text-sky-700 hover:underline">{{ $exception->shipment?->shipment_number }}</a>
                            </div>
                            <p class="mt-1 line-clamp-1 text-xs text-slate-500">{{ $exception->description }}</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-3 text-xs text-slate-500">
                            <span class="badge {{ $exception->status->badgeClasses() }}">{{ $exception->status->label() }}</span>
                            <span>{{ $exception->detected_at?->diffForHumans() }}</span>
                        </div>
                    </div>
                @empty
                    <div class="empty-state">
                        <p class="text-sm font-semibold text-slate-700">No open exceptions</p>
                        <p class="text-xs text-slate-500">Every reported issue has been resolved.</p>
                    </div>
                @endforelse
            </div>
        </section>
    </div>

    <script type="application/json" id="network-map-data">{!! json_encode($networkMap, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
    <script type="application/json" id="trend-chart-data">{!! json_encode($trendChart, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
    <script type="application/json" id="status-chart-data">{!! json_encode($statusChart, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
    <script type="application/json" id="carrier-chart-data">{!! json_encode($carrierChart, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const parse = (id) => JSON.parse(document.getElementById(id).textContent);

            if (document.getElementById('network-map')) {
                window.CargoTrace.networkMap('network-map', parse('network-map-data'));
            }

            const trend = parse('trend-chart-data');
            window.CargoTrace.chart('trend-chart', {
                type: 'line',
                data: {
                    labels: trend.labels,
                    datasets: [{
                        label: 'Shipments created',
                        data: trend.values,
                        borderColor: '#0ea5e9',
                        backgroundColor: 'rgba(14, 165, 233, 0.12)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.35,
                        pointRadius: 3,
                        pointHoverRadius: 5,
                        pointBackgroundColor: '#0284c7',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 2,
                    }],
                },
                options: {
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { grid: { display: false }, border: { display: false }, ticks: { maxTicksLimit: 7 } },
                        y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' }, border: { display: false } },
                    },
                },
            });

            const status = parse('status-chart-data');
            window.CargoTrace.chart('status-chart', {
                type: 'doughnut',
                data: {
                    labels: status.labels,
                    datasets: [{
                        data: status.values,
                        backgroundColor: status.colors,
                        borderWidth: 3,
                        borderColor: '#ffffff',
                        hoverOffset: 6,
                    }],
                },
                options: {
                    maintainAspectRatio: false,
                    cutout: '68%',
                    plugins: {
                        legend: { position: 'bottom', labels: { padding: 12 } },
                    },
                },
            });

            const carrierCanvas = document.getElementById('carrier-chart');
            if (carrierCanvas) {
                const carrier = parse('carrier-chart-data');
                window.CargoTrace.chart('carrier-chart', {
                    type: 'bar',
                    data: {
                        labels: carrier.labels,
                        datasets: [{
                            data: carrier.values,
                            backgroundColor: ['#0ea5e9', '#6366f1', '#14b8a6', '#f59e0b', '#f43f5e', '#8b5cf6'],
                            borderRadius: 8,
                            barThickness: 18,
                        }],
                    },
                    options: {
                        indexAxis: 'y',
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            x: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' }, border: { display: false } },
                            y: { grid: { display: false }, border: { display: false } },
                        },
                    },
                });
            }
        });
    </script>
@endpush
