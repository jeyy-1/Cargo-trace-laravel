@extends('layouts.app')

@section('title', 'New user')
@section('subtitle', 'Create an account and assign a role')

@section('content')
    <div class="mx-auto max-w-3xl space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-slate-900">Create user</h1>
                <p class="mt-0.5 text-sm text-slate-500">Accounts are immediately active unless the checkbox is cleared.</p>
            </div>
            <a href="{{ route('users.index') }}" class="btn btn-secondary">Back to users</a>
        </div>

        <form method="POST" action="{{ route('users.store') }}" class="card">
            @csrf
            <div class="card-header">
                <h2 class="text-sm font-semibold text-slate-900">Account details</h2>
            </div>
            <div class="px-5 py-5">
                @include('users._form', ['account' => null])
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-4">
                <a href="{{ route('users.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Create user</button>
            </div>
        </form>

        <div class="card bg-sky-50 p-5 ring-sky-100">
            <h3 class="text-sm font-semibold text-sky-900">Role capabilities</h3>
            <ul class="mt-3 space-y-1.5 text-xs leading-relaxed text-sky-900/80">
                <li><strong>Administrator</strong> — full management: users, carriers, locations, shipments, audit logs.</li>
                <li><strong>Logistics Operator</strong> — manage shipments, tracking events and exceptions.</li>
                <li><strong>Customer</strong> — view only their own shipments, timeline and exceptions.</li>
            </ul>
        </div>
    </div>
@endsection
