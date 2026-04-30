<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Barber extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'email',
        'phone',
        'nickname',
        'specialty',
        'experience',
        'bio',
        'image',
        'is_available',
        'rating',
        'review_count',
        'total_cuts',
        'commission',
    ];

    protected $appends = [
        'slug',
    ];

    protected $casts = [
        'is_available' => 'boolean',
        'experience' => 'integer',
        'review_count' => 'integer',
        'total_cuts' => 'integer',
        'rating' => 'float',
        'commission' => 'float',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(BarberSchedule::class);
    }

    public function portfolio(): HasMany
    {
        return $this->hasMany(BarberPortfolio::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function getSlugAttribute(): string
    {
        return Str::slug($this->name);
    }
}
