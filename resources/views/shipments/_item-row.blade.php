@php
    $index = $index ?? '__INDEX__';
    $item = $item ?? [];
@endphp

<div data-item-row class="grid gap-3 rounded-xl bg-slate-50 p-3 ring-1 ring-inset ring-slate-200 sm:grid-cols-12">
    <div class="sm:col-span-5">
        <label class="label">Description</label>
        <input type="text" name="items[{{ $index }}][description]"
            value="{{ old('items.'.$index.'.description', $item['description'] ?? '') }}"
            class="input @error('items.'.$index.'.description') input-error @enderror"
            placeholder="e.g. Pallet of LED televisions">
    </div>
    <div class="sm:col-span-2">
        <label class="label">Quantity</label>
        <input type="number" name="items[{{ $index }}][quantity]" min="1" step="1"
            value="{{ old('items.'.$index.'.quantity', $item['quantity'] ?? 1) }}"
            class="input @error('items.'.$index.'.quantity') input-error @enderror">
    </div>
    <div class="sm:col-span-2">
        <label class="label">Weight (kg)</label>
        <input type="number" name="items[{{ $index }}][weight_kg]" min="0" step="0.01"
            value="{{ old('items.'.$index.'.weight_kg', $item['weight_kg'] ?? '') }}"
            class="input @error('items.'.$index.'.weight_kg') input-error @enderror" placeholder="Optional">
    </div>
    <div class="sm:col-span-2">
        <label class="label">Declared value (USD)</label>
        <input type="number" name="items[{{ $index }}][declared_value_usd]" min="0" step="0.01"
            value="{{ old('items.'.$index.'.declared_value_usd', $item['declared_value_usd'] ?? '') }}"
            class="input @error('items.'.$index.'.declared_value_usd') input-error @enderror" placeholder="Optional">
    </div>
    <div class="flex items-end sm:col-span-1">
        <button type="button" data-remove-item class="btn-icon w-full text-rose-500 hover:bg-rose-50 hover:text-rose-600" title="Remove item" aria-label="Remove item">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673A2.25 2.25 0 0 1 15.916 21.75H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
        </button>
    </div>
</div>
