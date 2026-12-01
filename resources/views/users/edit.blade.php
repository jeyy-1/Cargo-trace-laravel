@extends('layouts.app')

@section('title', 'Edit user')
@section('subtitle', $user->email)

@section('content')
    <div class="mx-auto max-w-3xl space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="text-xl font-bold tracking-tight text-slate-900">Edit {{ $user->name }}</h1>
                <p class="mt-0.5 text-sm text-slate-500">Last login {{ $user->last_login_at?->format('d M Y H:i') ?? 'never' }} · joined {{ $user->created_at?->format('d M Y') }}</p>
            </div>
            <a href="{{ route('users.index') }}" class="btn btn-secondary">Back to users</a>
        </div>

        @if ($user->is(auth()->user()))
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-relaxed text-amber-800">
                You are editing your own account. Changing your role or deactivating your account is blocked by the server to prevent lock-out.
            </div>
        @endif

        <form method="POST" action="{{ route('users.update', $user) }}" class="card">
            @csrf
            @method('PUT')
            <div class="card-header">
                <h2 class="text-sm font-semibold text-slate-900">Account details</h2>
                <span class="badge {{ $user->role->badgeClasses() }}">{{ $user->role->label() }}</span>
            </div>
            <div class="px-5 py-5">
                @include('users._form', ['account' => $user])
            </div>
            <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-4">
                <a href="{{ route('users.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Save changes</button>
            </div>
        </form>
    </div>
@endsection
