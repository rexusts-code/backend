<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingHistory;
use Illuminate\Http\Request;

class AdminBookingController extends Controller
{
    public function index(Request $request)
    {
        $q = Booking::with(['user', 'barber', 'service', 'payment'])->orderByDesc('id');
        if ($request->filled('status')) {
            $q->where('status', $request->string('status')->toString());
        }
        if ($request->filled('date_from')) {
            $q->whereDate('booking_date', '>=', $request->string('date_from')->toString());
        }
        if ($request->filled('date_to')) {
            $q->whereDate('booking_date', '<=', $request->string('date_to')->toString());
        }

        return $q->paginate(20);
    }

    public function show(string $id)
    {
        return Booking::with(['user', 'barber', 'service', 'payment', 'histories'])->findOrFail($id);
    }

    public function updateStatus(string $bookingId, string $status, Request $request)
    {
        $booking = Booking::findOrFail($bookingId);
        $old = $booking->status;
        $booking->status = $status;
        if ($request->filled('cancel_reason')) {
            $booking->cancel_reason = $request->string('cancel_reason')->toString();
        }
        $booking->save();

        BookingHistory::create([
            'booking_id' => $booking->id,
            'user_id' => $request->user()?->id,
            'action' => 'admin_status_update',
            'old_status' => $old,
            'new_status' => $status,
            'reason' => $booking->cancel_reason,
        ]);

        return response()->json($booking);
    }

    public function destroy(string $id)
    {
        Booking::findOrFail($id)->delete();

        return response()->json(['message' => 'Berhasil dihapus']);
    }
}
