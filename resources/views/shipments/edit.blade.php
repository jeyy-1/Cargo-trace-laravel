@extends('layouts.app')

@section('title', 'Edit shipment')
@section('subtitle', $shipment->shipment_number)

@section('content')
    <form method="POST" action="{{ route('shipments.update', $shipment) }}" class="space-y-5">
        @csrf
        @method('PUT')

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="font-mono text-xl font-bold tracking-tight text-slate-900">{{ $shipment->shipment_number }}</h1>
                    <span class="badge {{ $shipment->current_status->badgeClasses() }}">{{ $shipment->current_status->label() }}</span>
                </div>
                <p class="mt-0.5 text-sm text-slate-500">Update routing, cargo and schedule. Status is managed through tracking events only.</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('shipments.show', $shipment) }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Save changes</button>
            </div>
        </div>

        <div class="grid gap-5 xl:grid-cols-3">
            <div class="space-y-5 xl:col-span-2">
                <div class="card">
                    <div class="card-header">
                        <h2 class="text-sm font-semibold text-slate-900">Parties &amp; routing</h2>
                    </div>
                    <div class="grid gap-4 px-5 py-5 sm:grid-cols-2">
                        <div>
                            <label for="customer_id" class="label label-required">Customer</label>
                            <select id="customer_id" name="customer_id" class="select @error('customer_id') input-error @enderror" required>
                                @foreach ($customers as $customer)
                                    <option value="{{ $customer->id }}" @selected((string) old('customer_id', $shipment->customer_id) === (string) $customer->id)>
                                        {{ $customer->name }}{{ $customer->company ? ' · '.$customer->company : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('customer_id')<p class="error-text">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="carrier_id" class="label label-required">Carrier</label>
                            <select id="carrier_id" name="carrier_id" class="select @error('carrier_id') input-error @enderror" required>
                                @foreach ($carriers as $carrier)
                                    <option value="{{ $carrier->id }}" @selected((string) old('carrier_id', $shipment->carrier_id) === (string) $carrier->id)>
                                        {{ $carrier->name }} ({{ $carrier->code }}){{ $carrier->is_active ? '' : ' — inactive' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('carrier_id')<p class="error-text">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="origin_location_id" class="label label-required">Origin location</label>
                            <select id="origin_location_id" name="origin_location_id" class="select @error('origin_location_id') input-error @enderror" required>
                                @foreach ($locations as $location)
                                    <option value="{{ $location->id }}" @selected((string) old('origin_location_id', $shipment->origin_location_id) === (string) $location->id)>
                                        {{ $location->name }} — {{ $location->city }}, {{ $location->country }}
                                    </option>
                                @endforeach
                            </select>
                            @error('origin_location_id')<p class="error-text">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="destination_location_id" class="label label-required">Destination location</label>
                            <select id="destination_location_id" name="destination_location_id" class="select @error('destination_location_id') input-error @enderror" required>
                                @foreach ($locations as $location)
                                    <option value="{{ $location->id }}" @selected((string) old('destination_location_id', $shipment->destination_location_id) === (string) $location->id)>
                                        {{ $location->name }} — {{ $location->city }}, {{ $location->country }}
                                    </option>
                                @endforeach
                            </select>
                            @error('destination_location_id')<p class="error-text">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h2 class="text-sm font-semibold text-slate-900">Cargo details</h2>
                    </div>
                    <div class="grid gap-4 px-5 py-5 sm:grid-cols-2">
                        <div>
                            <label for="cargo_type" class="label label-required">Cargo type</label>
                            <select id="cargo_type" name="cargo_type" class="select @error('cargo_type') input-error @enderror" required>
                                @foreach (config('cargotrace.cargo_types') as $value => $label)
                                    <option value="{{ $value }}" @selected(old('cargo_type', $shipment->cargo_type) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('cargo_type')<p class="error-text">{{ $message }}</p>@enderror
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label for="weight_kg" class="label label-required">Total weight (kg)</label>
                                <input id="weight_kg" name="weight_kg" type="number" step="0.01" min="0.01"
                                    value="{{ old('weight_kg', $shipment->weight_kg) }}" class="input @error('weight_kg') input-error @enderror">
                                @error('weight_kg')<p class="error-text">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="volume_cbm" class="label">Volume (CBM)</label>
                                <input id="volume_cbm" name="volume_cbm" type="number" step="0.001" min="0"
                                    value="{{ old('volume_cbm', $shipment->volume_cbm) }}" class="input @error('volume_cbm') input-error @enderror">
                                @error('volume_cbm')<p class="error-text">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        <div class="sm:col-span-2">
                            <label for="notes" class="label">Operational notes</label>
                            <textarea id="notes" name="notes" rows="3" class="textarea @error('notes') input-error @enderror">{{ old('notes', $shipment->notes) }}</textarea>
                            @error('notes')<p class="error-text">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <div>
                            <h2 class="text-sm font-semibold text-slate-900">Cargo items</h2>
                            <p class="text-xs text-slate-500">Saving replaces the item list with the rows below.</p>
                        </div>
                        <button type="button" id="add-item" class="btn btn-secondary btn-sm">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 4.5v15m7.5-7.5h-15"/></svg>
                            Add item
                        </button>
                    </div>
                    <div class="space-y-3 px-5 py-5">
                        @if ($errors->has('items'))
                            <p class="error-text">{{ $errors->first('items') }}</p>
                        @endif

                        @php
                            $existingItems = old('items', $shipment->items->map(fn ($item) => [
                                'description' => $item->description,
                                'quantity' => $item->quantity,
                                'weight_kg' => $item->weight_kg,
                                'declared_value_usd' => $item->declared_value_usd,
                            ])->all());
                        @endphp

                        <div id="item-rows" class="space-y-3">
                            @foreach ($existingItems as $rowIndex => $row)
                                @include('shipments._item-row', ['index' => $rowIndex, 'item' => $row])
                            @endforeach
                        </div>

                        <template id="item-row-template">
                            @include('shipments._item-row', ['index' => '__INDEX__', 'item' => []])
                        </template>
                    </div>
                </div>
            </div>

            <div class="space-y-5">
                <div class="card">
                    <div class="card-header">
                        <h2 class="text-sm font-semibold text-slate-900">Schedule</h2>
                    </div>
                    <div class="space-y-4 px-5 py-5">
                        <div>
                            <label for="expected_departure" class="label label-required">Expected departure</label>
                            <input id="expected_departure" name="expected_departure" type="datetime-local"
                                value="{{ old('expected_departure', $shipment->expected_departure?->format('Y-m-d\TH:i')) }}"
                                class="input @error('expected_departure') input-error @enderror" required>
                            @error('expected_departure')<p class="error-text">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="expected_arrival" class="label label-required">Expected arrival</label>
                            <input id="expected_arrival" name="expected_arrival" type="datetime-local"
                                value="{{ old('expected_arrival', $shipment->expected_arrival?->format('Y-m-d\TH:i')) }}"
                                class="input @error('expected_arrival') input-error @enderror" required>
                            @error('expected_arrival')<p class="error-text">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="estimated_arrival" class="label">Estimated arrival (ETA)</label>
                            <input id="estimated_arrival" name="estimated_arrival" type="datetime-local"
                                value="{{ old('estimated_arrival', $shipment->estimated_arrival?->format('Y-m-d\TH:i')) }}"
                                class="input @error('estimated_arrival') input-error @enderror">
                            @error('estimated_arrival')<p class="error-text">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h2 class="text-sm font-semibold text-slate-900">Status</h2>
                    </div>
                    <div class="space-y-3 px-5 py-5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs text-slate-500">Current status</span>
                            <span class="badge {{ $shipment->current_status->badgeClasses() }}">{{ $shipment->current_status->label() }}</span>
                        </div>
                        <p class="rounded-xl bg-amber-50 px-3 py-2.5 text-xs leading-relaxed text-amber-800 ring-1 ring-inset ring-amber-200">
                            Status cannot be edited directly. Add a tracking event on the shipment detail page to move it to the next lifecycle step.
                        </p>
                        <a href="{{ route('shipments.show', $shipment) }}" class="btn btn-secondary btn-sm w-full">Open tracking workspace</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
