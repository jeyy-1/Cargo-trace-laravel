<?php

namespace App\Models;

use App\Enums\ShipmentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Shipment extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'shipment_number',
        'customer_id',
        'carrier_id',
        'origin_location_id',
        'destination_location_id',
        'cargo_type',
        'weight_kg',
        'volume_cbm',
        'expected_departure',
        'expected_arrival',
        'estimated_arrival',
        'actual_arrival',
        'current_status',
        'current_latitude',
        'current_longitude',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'expected_departure' => 'datetime',
            'expected_arrival' => 'datetime',
            'estimated_arrival' => 'datetime',
            'actual_arrival' => 'datetime',
            'current_status' => ShipmentStatus::class,
            'weight_kg' => 'decimal:2',
            'volume_cbm' => 'decimal:3',
            'current_latitude' => 'float',
            'current_longitude' => 'float',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }

    public function origin(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'origin_location_id');
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'destination_location_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class);
    }

    /** Full history, oldest first. Events are append-only. */
    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class)->orderBy('event_time')->orderBy('id');
    }

    public function latestTrackingEvent(): HasOne
    {
        return $this->hasOne(TrackingEvent::class)->latestOfMany('event_time');
    }

    public function exceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class)->orderByDesc('detected_at');
    }

    public function openExceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class)->whereIn('status', ['OPEN', 'INVESTIGATING']);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    /**
     * Customers only ever see their own shipments. Staff see everything.
     */
    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if ($user === null) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isCustomer()) {
            return $query->where('customer_id', $user->id);
        }

        return $query;
    }

    /**
     * A shipment is delayed when its effective arrival (actual, else
     * estimated, else now) is later than the expected arrival.
     */
    public function scopeDelayed(Builder $query): Builder
    {
        return $query->whereRaw('COALESCE(actual_arrival, estimated_arrival, NOW()) > expected_arrival');
    }

    public function scopeOnTime(Builder $query): Builder
    {
        return $query->whereRaw('COALESCE(actual_arrival, estimated_arrival, NOW()) <= expected_arrival');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        $like = '%'.trim($term).'%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('shipment_number', 'like', $like)
                ->orWhere('cargo_type', 'like', $like)
                ->orWhereHas('customer', fn (Builder $c) => $c->where('name', 'like', $like))
                ->orWhereHas('carrier', fn (Builder $c) => $c->where('name', 'like', $like));
        });
    }

    public function isDelayed(): bool
    {
        $arrival = $this->actual_arrival ?? $this->estimated_arrival ?? now();

        return $this->expected_arrival !== null && $arrival->gt($this->expected_arrival);
    }

    public function progressPercent(): int
    {
        return (int) round($this->current_status->stepIndex() / 4 * 100);
    }

    public function routeLabel(): string
    {
        return $this->origin->city.' → '.$this->destination->city;
    }

    public function summary(): string
    {
        return $this->shipment_number.' ('.$this->routeLabel().')';
    }
}
