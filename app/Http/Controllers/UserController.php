<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::enum(UserRole::class)],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);

        $users = User::query()
            ->withCount('shipments')
            ->when($filters['q'] ?? null, function ($query, $term) {
                $like = '%'.$term.'%';
                $query->where(fn ($q) => $q->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('company', 'like', $like));
            })
            ->when($filters['role'] ?? null, fn ($query, $role) => $query->where('role', $role))
            ->when(($filters['status'] ?? null) === 'active', fn ($query) => $query->where('is_active', true))
            ->when(($filters['status'] ?? null) === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'filters' => $filters,
            'roles' => UserRole::cases(),
            'stats' => [
                'total' => User::count(),
                'admins' => User::where('role', UserRole::ADMIN->value)->count(),
                'operators' => User::where('role', UserRole::OPERATOR->value)->count(),
                'customers' => User::where('role', UserRole::CUSTOMER->value)->count(),
            ],
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('users.create', ['roles' => UserRole::cases()]);
    }

    public function store(StoreUserRequest $request, AuditService $audit): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        $user = User::create($data);

        $audit->log($request->user(), 'user.created', $user, "Created {$user->role->label()} account {$user->email}.", null, [
            'role' => $user->role->value,
        ]);

        return redirect()->route('users.index')->with('success', "User {$user->name} created.");
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        return view('users.edit', [
            'user' => $user,
            'roles' => UserRole::cases(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user, AuditService $audit): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        if ($user->is($request->user()) && ! $data['is_active']) {
            return back()->withErrors(['is_active' => 'You cannot deactivate your own account.']);
        }

        if ($user->is($request->user()) && $data['role'] !== $user->role->value) {
            return back()->withErrors(['role' => 'You cannot change your own role.']);
        }

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $old = $user->only(['name', 'email', 'role', 'company', 'phone', 'is_active']);
        $user->update($data);

        $audit->log($request->user(), 'user.updated', $user, "Updated account {$user->email}.", $old, $user->only(['name', 'email', 'role', 'company', 'phone', 'is_active']));

        return redirect()->route('users.index')->with('success', "User {$user->name} updated.");
    }

    public function destroy(Request $request, User $user, AuditService $audit): RedirectResponse
    {
        $this->authorize('delete', $user);

        if ($user->shipments()->exists()) {
            return back()->with('error', 'This customer still owns shipments and cannot be deleted. Deactivate the account instead.');
        }

        $email = $user->email;
        $audit->log($request->user(), 'user.deleted', $user, "Deleted account {$email}.");
        $user->delete();

        return back()->with('success', "User {$email} deleted.");
    }
}
