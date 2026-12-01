<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#020617">
    <title>@yield('title', 'Dashboard') · CargoTrace</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-slate-100 text-slate-800 antialiased">
    @php($user = auth()->user())

    <div id="sidebar-overlay" class="fixed inset-0 z-30 hidden bg-slate-950/60 backdrop-blur-sm lg:hidden"></div>

    <aside id="app-sidebar"
        class="fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col bg-slate-950 text-slate-200 transition-transform duration-300 lg:translate-x-0">
        <div class="flex h-16 shrink-0 items-center gap-3 border-b border-white/10 px-5">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-sky-400 to-indigo-600 shadow-lg shadow-sky-900/40">
                <svg class="h-6 w-6 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 7.5 12 2.25 3 7.5m18 0-9 5.25m9-5.25v9L12 21.75M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9"/>
                </svg>
            </span>
            <div class="min-w-0">
                <p class="truncate text-base font-bold tracking-tight text-white">CargoTrace</p>
                <p class="truncate text-[11px] font-medium uppercase tracking-[0.16em] text-slate-400">Shipment visibility</p>
            </div>
            <button type="button" class="ml-auto rounded-lg p-1.5 text-slate-400 hover:bg-white/10 hover:text-white lg:hidden" data-sidebar-toggle aria-label="Close navigation">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 18 18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto px-3 pb-6">
            <p class="nav-section">Operations</p>

            <a href="{{ route('dashboard') }}" class="nav-link group {{ request()->routeIs('dashboard') ? 'nav-link-active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5M4.5 9.75V19.5a1.5 1.5 0 0 0 1.5 1.5h4.5v-6h3v6H18a1.5 1.5 0 0 0 1.5-1.5V9.75"/></svg>
                <span>Dashboard</span>
            </a>

            <a href="{{ route('shipments.index') }}" class="nav-link group {{ request()->routeIs('shipments.*') ? 'nav-link-active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375A1.125 1.125 0 0 1 2.25 17.625V6.75A1.125 1.125 0 0 1 3.375 5.625h11.25A1.125 1.125 0 0 1 15.75 6.75v10.875m0 0h1.125a1.125 1.125 0 0 0 1.125-1.125v-4.5a1.125 1.125 0 0 0-1.125-1.125H18m2.25 6.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0"/></svg>
                <span>{{ $user?->isCustomer() ? 'My Shipments' : 'Shipments' }}</span>
            </a>

            <a href="{{ route('exceptions.index') }}" class="nav-link group {{ request()->routeIs('exceptions.*') ? 'nav-link-active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/></svg>
                <span>Exceptions</span>
            </a>

            @if ($user?->isStaff())
                <p class="nav-section">Network</p>

                <a href="{{ route('carriers.index') }}" class="nav-link group {{ request()->routeIs('carriers.*') ? 'nav-link-active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21"/></svg>
                    <span>Carriers</span>
                </a>

                <a href="{{ route('locations.index') }}" class="nav-link group {{ request()->routeIs('locations.*') ? 'nav-link-active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/><path d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z"/></svg>
                    <span>Locations</span>
                </a>
            @endif

            @if ($user?->isAdmin())
                <p class="nav-section">Administration</p>

                <a href="{{ route('users.index') }}" class="nav-link group {{ request()->routeIs('users.*') ? 'nav-link-active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"/></svg>
                    <span>Users</span>
                </a>

                <a href="{{ route('audit.index') }}" class="nav-link group {{ request()->routeIs('audit.*') ? 'nav-link-active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z"/></svg>
                    <span>Audit Logs</span>
                </a>
            @endif

            <p class="nav-section">Account</p>

            <a href="{{ route('notifications.index') }}" class="nav-link group {{ request()->routeIs('notifications.*') ? 'nav-link-active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/></svg>
                <span>Notifications</span>
                @if (($layoutUnreadCount ?? 0) > 0)
                    <span class="ml-auto inline-flex min-w-[22px] items-center justify-center rounded-full bg-sky-500 px-1.5 py-0.5 text-[11px] font-bold text-white">{{ $layoutUnreadCount }}</span>
                @endif
            </a>
        </nav>

        <div class="shrink-0 border-t border-white/10 p-3">
            <div class="flex items-center gap-3 rounded-xl bg-white/5 px-3 py-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-sky-400 to-indigo-500 text-sm font-bold text-white">
                    {{ strtoupper(mb_substr($user?->name ?? 'U', 0, 1)) }}
                </span>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-white">{{ $user?->name }}</p>
                    <p class="truncate text-[11px] text-slate-400">{{ $user?->role?->label() }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-white/10 hover:text-white" title="Sign out" aria-label="Sign out">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15M12 9l-3 3m0 0 3 3m-3-3h12.75"/></svg>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <div class="flex min-h-screen flex-col lg:pl-72">
        <header class="sticky top-0 z-20 border-b border-slate-200/80 bg-white/85 backdrop-blur">
            <div class="flex h-16 items-center gap-3 px-4 sm:px-6 lg:px-8">
                <button type="button" class="btn-icon lg:hidden" data-sidebar-toggle aria-label="Open navigation">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                </button>

                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-slate-900">@yield('title', 'Dashboard')</p>
                    <p class="truncate text-xs text-slate-500">@yield('subtitle', 'CargoTrace control tower')</p>
                </div>

                <span class="badge hidden bg-slate-100 text-slate-600 ring-slate-200 sm:inline-flex">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                    {{ $user?->role?->label() }}
                </span>

                <div class="relative">
                    <button type="button" class="btn-icon relative" data-dropdown-toggle="notification-menu" aria-haspopup="true" aria-expanded="false" aria-label="Notifications">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/></svg>
                        @if (($layoutUnreadCount ?? 0) > 0)
                            <span class="absolute -right-0.5 -top-0.5 inline-flex h-4 min-w-[16px] items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] font-bold text-white">
                                {{ $layoutUnreadCount > 9 ? '9+' : $layoutUnreadCount }}
                            </span>
                        @endif
                    </button>

                    <div id="notification-menu" data-dropdown-menu class="absolute right-0 mt-2 hidden w-80 overflow-hidden rounded-2xl bg-white shadow-xl ring-1 ring-slate-200">
                        <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                            <p class="text-sm font-semibold text-slate-900">Notifications</p>
                            <span class="text-xs text-slate-500">{{ $layoutUnreadCount ?? 0 }} unread</span>
                        </div>
                        <div class="max-h-80 divide-y divide-slate-100 overflow-y-auto">
                            @forelse (($layoutNotifications ?? collect()) as $notification)
                                <a href="{{ $notification->shipment_id ? route('shipments.show', $notification->shipment_id) : route('notifications.index') }}"
                                    class="flex gap-3 px-4 py-3 transition hover:bg-slate-50 {{ $notification->read_at ? '' : 'bg-sky-50/60' }}">
                                    <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full {{ $notification->iconClasses() }}">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 9v3.75m0 3.75h.008v.008H12v-.008Z"/><circle cx="12" cy="12" r="9"/></svg>
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block truncate text-sm font-semibold text-slate-800">{{ $notification->title }}</span>
                                        <span class="mt-0.5 block text-xs leading-snug text-slate-500">{{ \Illuminate\Support\Str::limit($notification->message, 90) }}</span>
                                        <span class="mt-1 block text-[11px] text-slate-400">{{ $notification->created_at?->diffForHumans() }}</span>
                                    </span>
                                </a>
                            @empty
                                <p class="px-4 py-8 text-center text-sm text-slate-500">No notifications yet.</p>
                            @endforelse
                        </div>
                        <a href="{{ route('notifications.index') }}" class="block border-t border-slate-100 px-4 py-3 text-center text-sm font-semibold text-sky-700 hover:bg-slate-50">
                            View all notifications
                        </a>
                    </div>
                </div>

                <div class="hidden items-center gap-2 border-l border-slate-200 pl-3 md:flex">
                    <span class="flex h-8 w-8 items-center justify-center rounded-full bg-gradient-to-br from-sky-500 to-indigo-600 text-xs font-bold text-white">
                        {{ strtoupper(mb_substr($user?->name ?? 'U', 0, 1)) }}
                    </span>
                    <div class="leading-tight">
                        <p class="max-w-[140px] truncate text-xs font-semibold text-slate-800">{{ $user?->name }}</p>
                        <p class="max-w-[140px] truncate text-[11px] text-slate-500">{{ $user?->email }}</p>
                    </div>
                </div>
            </div>
        </header>

        <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
            @if (session('success'))
                <div data-flash class="mb-5 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                    <span class="flex-1">{{ session('success') }}</span>
                    <button type="button" data-dismiss class="rounded p-0.5 text-emerald-500 hover:text-emerald-700" aria-label="Dismiss">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 18 18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            @endif

            @if (session('error'))
                <div data-flash class="mb-5 flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 9v3.75m0 3.75h.008v.008H12v-.008Z"/><circle cx="12" cy="12" r="9"/></svg>
                    <span class="flex-1">{{ session('error') }}</span>
                    <button type="button" data-dismiss class="rounded p-0.5 text-rose-500 hover:text-rose-700" aria-label="Dismiss">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 18 18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            @endif

            @if ($errors->any())
                <div data-flash class="mb-5 flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-amber-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/></svg>
                    <div class="flex-1">
                        <p class="font-semibold">Please review the highlighted fields.</p>
                        <ul class="mt-1 list-inside list-disc space-y-0.5 text-xs">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <button type="button" data-dismiss class="rounded p-0.5 text-amber-600 hover:text-amber-800" aria-label="Dismiss">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 18 18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            @endif

            <div class="mx-auto w-full max-w-[1600px]">
                @yield('content')
            </div>
        </main>

        <footer class="mt-auto flex flex-col gap-1 border-t border-slate-200 px-6 py-4 text-[11px] text-slate-400 sm:flex-row sm:items-center sm:justify-between">
            <span>&copy; {{ date('Y') }} CargoTrace · Global Shipment Visibility &amp; Tracking Platform</span>
            <span>Map tiles &copy; <a href="https://www.openstreetmap.org/copyright" class="hover:text-slate-600" target="_blank" rel="noopener">OpenStreetMap</a> contributors · Weather by Open-Meteo</span>
        </footer>
    </div>

    @stack('scripts')
</body>
</html>
