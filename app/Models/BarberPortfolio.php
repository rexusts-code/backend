<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BarberPortfolio extends Model
{
    protected $fillable = ['barber_id', 'image', 'description'];

    public function barber(): BelongsTo
    {
        return $this->belongsTo(Barber::class);
    }
}
