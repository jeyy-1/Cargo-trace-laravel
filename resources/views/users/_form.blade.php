@php
    $isEdit = $account !== null;
    $isActive = $errors->any() ? (bool) old('is_active') : ($account?->is_active ?? true);
@endphp

<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <label for="name" class="label label-required">Full name</label>
        <input id="name" type="text" name="name" value="{{ old('name', $account?->name) }}" class="input @error('name') input-error @enderror" required>
        @error('name')<p class="error-text">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="email" class="label label-required">Email address</label>
        <input id="email" type="email" name="email" value="{{ old('email', $account?->email) }}" class="input @error('email') input-error @enderror" required>
        @error('email')<p class="error-text">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="role" class="label label-required">Role</label>
        <select id="role" name="role" class="select @error('role') input-error @enderror" required>
            @foreach ($roles as $role)
                <option value="{{ $role->value }}" @selected(old('role', $account?->role?->value) === $role->value)>{{ $role->label() }}</option>
            @endforeach
        </select>
        @error('role')<p class="error-text">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="company" class="label">Company</label>
        <input id="company" type="text" name="company" value="{{ old('company', $account?->company) }}" class="input @error('company') input-error @enderror" placeholder="For customers, e.g. PT Archipelago Electronics">
        @error('company')<p class="error-text">{{ $message }}</p>@enderror
    </div>

    <div>
        <label for="phone" class="label">Phone</label>
        <input id="phone" type="text" name="phone" value="{{ old('phone', $account?->phone) }}" class="input @error('phone') input-error @enderror">
        @error('phone')<p class="error-text">{{ $message }}</p>@enderror
    </div>

    <div class="sm:col-span-2 grid gap-4 sm:grid-cols-2">
        <div>
            <label for="password" class="label {{ $isEdit ? '' : 'label-required' }}">Password</label>
            <input id="password" type="password" name="password" class="input @error('password') input-error @enderror" autocomplete="new-password" @if (! $isEdit) required @endif>
            <p class="help-text">{{ $isEdit ? 'Leave blank to keep the current password.' : 'Minimum 8 characters with letters and numbers.' }}</p>
            @error('password')<p class="error-text">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password_confirmation" class="label {{ $isEdit ? '' : 'label-required' }}">Confirm password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" class="input" autocomplete="new-password" @if (! $isEdit) required @endif>
        </div>
    </div>

    <label class="flex items-center gap-2 text-sm text-slate-700 sm:col-span-2">
        <input type="checkbox" name="is_active" value="1" class="checkbox" @checked($isActive)>
        Account is active and may sign in
    </label>
</div>
