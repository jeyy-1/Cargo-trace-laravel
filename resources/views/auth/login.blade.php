<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-950">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#020617">
    <title>Sign in · CargoTrace</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-slate-950 text-slate-100 antialiased">
    <div class="grid min-h-screen lg:grid-cols-2">
        {{-- Brand / story panel --}}
        <div class="relative hidden overflow-hidden bg-slate-950 lg:flex lg:flex-col lg:justify-between">
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_20%_15%,rgba(14,165,233,0.25),transparent_45%),radial-gradient(circle_at_85%_70%,rgba(99,102,241,0.25),transparent_50%)]"></div>
            <div class="absolute inset-0 opacity-[0.07]" style="background-image: linear-gradient(rgba(255,255,255,.8) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.8) 1px, transparent 1px); background-size: 48px 48px;"></div>

            <div class="relative px-12 pt-12">
                <div class="flex items-center gap-3">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-gradient-to-br from-sky-400 to-indigo-600 shadow-lg shadow-sky-900/50">
                        <svg class="h-6 w-6 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 7.5 12 2.25 3 7.5m18 0-9 5.25m9-5.25v9L12 21.75M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9"/>
                        </svg>
                    </span>
                    <div>
                        <p class="text-lg font-bold tracking-tight text-white">CargoTrace</p>
                        <p class="text-[11px] font-medium uppercase tracking-[0.18em] text-slate-400">Global Shipment Visibility</p>
                    </div>
                </div>

                <h1 class="mt-16 max-w-md text-3xl font-bold leading-tight tracking-tight text-white">
                    One control tower for every container, port and delay.
                </h1>
                <p class="mt-4 max-w-md text-sm leading-relaxed text-slate-400">
                    Follow shipments from Southeast Asia to Europe in real time, detect exceptions early and keep every customer informed.
                </p>

                <div class="mt-10 flex flex-wrap gap-2">
                    <span class="rounded-full bg-white/5 px-3 py-1.5 text-xs font-medium text-sky-200 ring-1 ring-inset ring-sky-400/20">Live tracking</span>
                    <span class="rounded-full bg-white/5 px-3 py-1.5 text-xs font-medium text-indigo-200 ring-1 ring-inset ring-indigo-400/20">ETA intelligence</span>
                    <span class="rounded-full bg-white/5 px-3 py-1.5 text-xs font-medium text-emerald-200 ring-1 ring-inset ring-emerald-400/20">Exception management</span>
                    <span class="rounded-full bg-white/5 px-3 py-1.5 text-xs font-medium text-amber-200 ring-1 ring-inset ring-amber-400/20">Audit trail</span>
                </div>
            </div>

            <div class="relative px-12 pb-12">
                <div class="relative overflow-hidden rounded-2xl bg-white/[0.04] p-6 ring-1 ring-inset ring-white/10">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.18em] text-slate-400">Live network snapshot</p>
                    <svg viewBox="0 0 520 150" class="mt-4 w-full" fill="none" role="img" aria-label="Illustration of a shipping route from Jakarta to Rotterdam">
                        <path d="M20 120 C 130 130, 150 40, 250 60 S 400 40, 500 30" stroke="#38bdf8" stroke-width="2" stroke-dasharray="6 8" opacity="0.8"/>
                        <circle cx="20" cy="120" r="6" fill="#34d399"/>
                        <circle cx="250" cy="60" r="5" fill="#f59e0b"/>
                        <circle cx="500" cy="30" r="6" fill="#818cf8"/>
                        <text x="8" y="145" fill="#94a3b8" font-size="10" font-family="ui-sans-serif, system-ui">Jakarta</text>
                        <text x="232" y="85" fill="#94a3b8" font-size="10" font-family="ui-sans-serif, system-ui">Suez</text>
                        <text x="460" y="18" fill="#94a3b8" font-size="10" font-family="ui-sans-serif, system-ui">Rotterdam</text>
                    </svg>
                    <div class="mt-4 grid grid-cols-3 gap-3 text-center">
                        <div class="rounded-xl bg-white/5 py-3 ring-1 ring-inset ring-white/10">
                            <p class="text-lg font-bold text-white">26</p>
                            <p class="text-[10px] uppercase tracking-wide text-slate-400">Shipments</p>
                        </div>
                        <div class="rounded-xl bg-white/5 py-3 ring-1 ring-inset ring-white/10">
                            <p class="text-lg font-bold text-white">4</p>
                            <p class="text-[10px] uppercase tracking-wide text-slate-400">Carriers</p>
                        </div>
                        <div class="rounded-xl bg-white/5 py-3 ring-1 ring-inset ring-white/10">
                            <p class="text-lg font-bold text-white">16</p>
                            <p class="text-[10px] uppercase tracking-wide text-slate-400">Locations</p>
                        </div>
                    </div>
                </div>
                <p class="mt-5 text-[11px] text-slate-500">Map tiles &copy; OpenStreetMap contributors · Weather by Open-Meteo</p>
            </div>
        </div>

        {{-- Login panel --}}
        <div class="flex items-center justify-center px-4 py-10 sm:px-8">
            <div class="w-full max-w-md">
                <div class="mb-8 flex items-center gap-3 lg:hidden">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-sky-400 to-indigo-600">
                        <svg class="h-5 w-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 7.5 12 2.25 3 7.5m18 0-9 5.25m9-5.25v9L12 21.75M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9"/>
                        </svg>
                    </span>
                    <div>
                        <p class="text-base font-bold text-white">CargoTrace</p>
                        <p class="text-[10px] uppercase tracking-[0.18em] text-slate-400">Shipment visibility</p>
                    </div>
                </div>

                <div class="rounded-2xl bg-white p-6 text-slate-800 shadow-2xl ring-1 ring-white/10 sm:p-8">
                    <h2 class="text-xl font-bold tracking-tight text-slate-900">Sign in to your workspace</h2>
                    <p class="mt-1 text-sm text-slate-500">Use your CargoTrace account. Access is scoped by role.</p>

                    @if (session('status'))
                        <div class="mt-4 rounded-xl border border-sky-200 bg-sky-50 px-3 py-2 text-sm text-sky-800">{{ session('status') }}</div>
                    @endif

                    @if ($errors->any())
                        <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-800">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login.attempt') }}" class="mt-6 space-y-4">
                        @csrf

                        <div>
                            <label for="email" class="label @error('email') text-rose-600 @enderror">Email address</label>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                                class="input @error('email') input-error @enderror" placeholder="you@company.test">
                            @error('email')
                                <p class="error-text">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <div class="flex items-center justify-between">
                                <label for="password" class="label @error('password') text-rose-600 @enderror">Password</label>
                                <span class="text-[11px] text-slate-400">Demo password: <code class="rounded bg-slate-100 px-1 py-0.5 font-mono text-[11px] text-slate-600">password</code></span>
                            </div>
                            <input id="password" name="password" type="password" required autocomplete="current-password"
                                class="input @error('password') input-error @enderror" placeholder="Enter your password">
                            @error('password')
                                <p class="error-text">{{ $message }}</p>
                            @enderror
                        </div>

                        <label class="flex items-center gap-2 text-sm text-slate-600">
                            <input type="checkbox" name="remember" value="1" class="checkbox">
                            Keep me signed in on this device
                        </label>

                        <button type="submit" class="btn btn-primary w-full">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9"/></svg>
                            Sign in
                        </button>
                    </form>

                    <div class="mt-6 border-t border-slate-100 pt-5">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Demo accounts · all use password "password"</p>
                        <div class="mt-3 space-y-2">
                            @foreach ([
                                ['role' => 'Administrator', 'email' => 'admin@cargotrace.test', 'name' => 'Ayu Kartika', 'classes' => 'bg-indigo-50 text-indigo-700 ring-indigo-200'],
                                ['role' => 'Logistics Operator', 'email' => 'operator@cargotrace.test', 'name' => 'Budi Santoso', 'classes' => 'bg-sky-50 text-sky-700 ring-sky-200'],
                                ['role' => 'Customer', 'email' => 'customer@cargotrace.test', 'name' => 'Andi Wijaya', 'classes' => 'bg-slate-100 text-slate-600 ring-slate-200'],
                            ] as $demo)
                                <button type="button" data-demo-email="{{ $demo['email'] }}" data-demo-password="password"
                                    class="flex w-full items-center justify-between gap-3 rounded-xl bg-slate-50 px-3 py-2.5 text-left ring-1 ring-inset ring-slate-200 transition hover:bg-slate-100">
                                    <span class="min-w-0">
                                        <span class="block text-xs font-semibold text-slate-800">{{ $demo['name'] }}</span>
                                        <span class="block truncate text-[11px] text-slate-500">{{ $demo['email'] }}</span>
                                    </span>
                                    <span class="badge shrink-0 {{ $demo['classes'] }}">{{ $demo['role'] }}</span>
                                </button>
                            @endforeach
                        </div>
                        <p class="mt-3 text-[11px] leading-relaxed text-slate-400">Click a demo account to fill the form automatically.</p>
                    </div>
                </div>

                <p class="mt-6 text-center text-[11px] text-slate-500">
                    CargoTrace UAS · Global Shipment Visibility &amp; Tracking Platform
                </p>
            </div>
        </div>
    </div>

    @if (session('success'))
        <div data-flash class="fixed bottom-5 left-1/2 z-50 -translate-x-1/2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-medium text-white shadow-lg">
            {{ session('success') }}
        </div>
    @endif

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('[data-demo-email]').forEach(function (button) {
                button.addEventListener('click', function () {
                    var email = document.getElementById('email');
                    var password = document.getElementById('password');
                    email.value = button.dataset.demoEmail;
                    password.value = button.dataset.demoPassword || 'password';
                    email.classList.remove('input-error');
                    password.classList.remove('input-error');
                    password.focus();
                });
            });
        });
    </script>
</body>
</html>
