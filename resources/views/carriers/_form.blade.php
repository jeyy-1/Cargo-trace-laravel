@php
    $useOld = $carrier === null || (int) old('_edit_id') === $carrier->id;
    $value = fn (string $field, mixed $default = null) => $useOld
        ? old($field, $carrier?->{$field} ?? $default)
        : ($carrier?->{$field} ?? $default);
    $isActive = $useOld ? (bool) old('is_active', $carrier?->is_active ?? true) : (bool) $carrier->is_active;
@endphp

<div class="grid gap-4 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label class="label label-required">Carrier name</label>
        <input type="text" name="name" value="{{ $value('name') }}" class="input @error('name') input-error @enderror" placeholder="e.g. Nusantara Ocean Lines" required>
        @error('name')<p class="error-text">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="label label-required">Code</label>
        <input type="text" name="code" value="{{ $value('code') }}" class="input font-mono @error('code') input-error @enderror" placeholder="NOL" required>
        <p class="help-text">Letters, numbers, dashes and underscores only.</p>
        @error('code')<p class="error-text">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="label">Contact person</label>
        <input type="text" name="contact_person" value="{{ $value('contact_person') }}" class="input @error('contact_person') input-error @enderror">
        @error('contact_person')<p class="error-text">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="label">Contact email</label>
        <input type="email" name="contact_email" value="{{ $value('contact_email') }}" class="input @error('contact_email') input-error @enderror">
        @error('contact_email')<p class="error-text">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="label">Contact phone</label>
        <input type="text" name="contact_phone" value="{{ $value('contact_phone') }}" class="input @error('contact_phone') input-error @enderror">
        @error('contact_phone')<p class="error-text">{{ $message }}</p>@enderror
    </div>

    <div class="sm:col-span-2">
        <label class="label">Tracking URL</label>
        <input type="url" name="tracking_url" value="{{ $value('tracking_url') }}" class="input @error('tracking_url') input-error @enderror" placeholder="https://carrier.example/track">
        @error('tracking_url')<p class="error-text">{{ $message }}</p>@enderror
    </div>

    <label class="flex items-center gap-2 text-sm text-slate-700 sm:col-span-2">
        <input type="checkbox" name="is_active" value="1" class="checkbox" @checked($isActive)>
        Carrier is active and selectable for new shipments
    </label>
</div>
