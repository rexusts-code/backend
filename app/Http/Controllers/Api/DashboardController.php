<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;

class DashboardController extends Controller
{
    public function user()
    {
        $user = request()->user();
        if (! $user) {
            return response()->json(['message' => 'Tidak terotentikasi.'], 401);
        }

        return response()->json([
            'upcoming' => Booking::with(['barber', 'service', 'payment'])
                ->where('user_id', $user->id)
                ->whereIn('status', ['pending', 'confirmed', 'in_progress'])
                ->orderBy('booking_date')->orderBy('booking_time')->get(),
            'stats' => [
                'total_bookings' => Booking::where('user_id', $user->id)->count(),
                'total_spent' => Payment::where('user_id', $user->id)->where('status', 'paid')->sum('amount'),
            ],
        ]);
    }

    public function barber()
    {
        $user = request()->user();
        if (! $user) {
            return response()->json(['message' => 'Tidak terotentikasi.'], 401);
        }

        return response()->json([
            'today' => Booking::with(['user', 'service', 'payment'])
                ->whereHas('barber', fn ($b) => $b->where('user_id', $user->id))
                ->whereDate('booking_date', now()->toDateString())
                ->orderBy('booking_time')
                ->get(),
        ]);
    }
}
