@php
    $useOld = $location === null || (int) old('_edit_id') === $location->id;
    $value = fn (string $field, mixed $default = null) => $useOld
        ? old($field, $location?->{$field} ?? $default)
        : ($location?->{$field} ?? $default);
@endphp

<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <label class="label label-required">Location name</label>
        <input type="text" name="name" value="{{ $value('name') }}" class="input @error('name') input-error @enderror" placeholder="e.g. Port of Rotterdam" required>
        @error('name')<p class="error-text">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="label label-required">Code</label>
        <input type="text" name="code" value="{{ $value('code') }}" class="input font-mono uppercase @error('code') input-error @enderror" placeholder="NLRTM" required>
        @error('code')<p class="error-text">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="label label-required">Type</label>
        <select name="type" class="select @error('type') input-error @enderror" required>
            @foreach (\App\Models\Location::TYPES as $type)
                <option value="{{ $type }}" @selected($value('type', 'port') === $type)>{{ ucfirst($type) }}</option>
            @endforeach
        </select>
        @error('type')<p class="error-text">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="label">Timezone</label>
        <input type="text" name="timezone" value="{{ $value('timezone') }}" class="input @error('timezone') input-error @enderror" placeholder="Asia/Jakarta">
        @error('timezone')<p class="error-text">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="label label-required">City</label>
        <input type="text" name="city" value="{{ $value('city') }}" class="input @error('city') input-error @enderror" required>
        @error('city')<p class="error-text">{{ $message }}</p>@enderror
    </div>

    <div class="grid grid-cols-3 gap-3">
        <div class="col-span-2">
            <label class="label label-required">Country</label>
            <input type="text" name="country" value="{{ $value('country') }}" class="input @error('country') input-error @enderror" required>
            @error('country')<p class="error-text">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label label-required">ISO</label>
            <input type="text" name="country_code" value="{{ $value('country_code') }}" maxlength="2" class="input font-mono uppercase @error('country_code') input-error @enderror" placeholder="NL" required>
            @error('country_code')<p class="error-text">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="sm:col-span-2 rounded-xl bg-slate-50 p-3 ring-1 ring-inset ring-slate-200">
        <p class="text-xs font-semibold text-slate-700">Look up coordinates with OpenStreetMap</p>
        <div class="mt-2 flex flex-col gap-2 sm:flex-row">
            <input type="text" data-geocode-query class="input flex-1" placeholder="Search place, e.g. Port of Algeciras, Spain">
            <button type="button" class="btn btn-secondary btn-sm sm:w-auto" data-geocode="{{ route('locations.geocode') }}">
                Find coordinates
            </button>
        </div>
        <p data-geocode-status class="mt-1 text-xs text-slate-500">Coordinates are optional but required for the shipment map.</p>
    </div>

    <div>
        <label class="label">Latitude</label>
        <input type="number" step="0.0000001" min="-90" max="90" name="latitude" value="{{ $value('latitude') }}" class="input @error('latitude') input-error @enderror" placeholder="36.1408">
        @error('latitude')<p class="error-text">{{ $message }}</p>@enderror
    </div>

    <div>
        <label class="label">Longitude</label>
        <input type="number" step="0.0000001" min="-180" max="180" name="longitude" value="{{ $value('longitude') }}" class="input @error('longitude') input-error @enderror" placeholder="-5.3536">
        @error('longitude')<p class="error-text">{{ $message }}</p>@enderror
    </div>
</div>
