<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    protected $fillable = [
        'booking_code',
        'user_id',
        'barber_id',
        'service_id',
        'booking_date',
        'booking_time',
        'status',
        'cancel_reason',
        'notes',
        'total_price',
        'discount',
        'final_price',
        'rating',
    ];

    protected $casts = [
        'booking_date' => 'date:Y-m-d',
        'booking_time' => 'string',
        'total_price' => 'float',
        'discount' => 'float',
        'final_price' => 'float',
        'rating' => 'integer',
    ];

    protected $appends = [
        // compatibility for frontend (sometimes uses date/time)
        'date',
        'time',
        'start_time',
        // compatibility for frontend totals
        'total_amount',
        'discount_amount',
        'final_amount',
    ];

    public function getDateAttribute(): ?string
    {
        return $this->booking_date?->format('Y-m-d');
    }

    public function getTimeAttribute(): ?string
    {
        return $this->booking_time ? substr((string) $this->booking_time, 0, 5) : null;
    }

    public function getStartTimeAttribute(): ?string
    {
        return $this->getTimeAttribute();
    }

    public function getTotalAmountAttribute(): float
    {
        return (float) ($this->total_price ?? 0);
    }

    public function getDiscountAmountAttribute(): float
    {
        return (float) ($this->discount ?? 0);
    }

    public function getFinalAmountAttribute(): float
    {
        return (float) ($this->final_price ?? 0);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function barber(): BelongsTo
    {
        return $this->belongsTo(Barber::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(BookingHistory::class);
    }
}
