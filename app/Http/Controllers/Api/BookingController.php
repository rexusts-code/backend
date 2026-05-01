<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingHistory;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BookingController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $user = request()->user();
        if (! $user) {
            return response()->json(['message' => 'Tidak terotentikasi.'], 401);
        }

        $q = Booking::with(['barber', 'service', 'payment'])
            ->orderByDesc('id');

        if ($user->role === 'barber') {
            $q->whereHas('barber', fn ($b) => $b->where('user_id', $user->id));
        } elseif ($user->role !== 'admin') {
            $q->where('user_id', $user->id);
        }

        return $q->get();
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Tidak terotentikasi.'], 401);
        }

        $data = $request->validate([
            'barber_id' => ['required', 'integer', 'exists:barbers,id'],
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'booking_date' => ['required', 'date'],
            'booking_time' => ['required'],
            'notes' => ['nullable', 'string'],
        ]);

        // Check availability
        if ($this->isSlotOccupied($data['barber_id'], $data['booking_date'], $data['booking_time'])) {
            return response()->json(['message' => 'Slot waktu ini sudah dipesan. Silakan pilih waktu lain.'], 422);
        }

        $service = Service::findOrFail($data['service_id']);
        $total = (float) $service->price;

        $booking = Booking::create([
            'booking_code' => strtoupper(Str::random(8)),
            'user_id' => $user->id,
            'barber_id' => $data['barber_id'],
            'service_id' => $data['service_id'],
            'booking_date' => $data['booking_date'],
            'booking_time' => $data['booking_time'],
            'status' => 'pending',
            'notes' => $data['notes'] ?? null,
            'total_price' => $total,
            'discount' => 0,
            'final_price' => $total,
        ]);

        BookingHistory::create([
            'booking_id' => $booking->id,
            'user_id' => $user->id,
            'action' => 'create',
            'new_status' => 'pending',
        ]);

        return Booking::with(['barber', 'service', 'payment'])->findOrFail($booking->id);
    }

    public function occupiedSlots(Request $request)
    {
        $request->validate([
            'barber_id' => ['required', 'integer', 'exists:barbers,id'],
            'date' => ['required', 'date'],
        ]);

        $times = Booking::where('barber_id', $request->barber_id)
            ->where('booking_date', $request->date)
            ->whereNotIn('status', ['cancelled', 'failed', 'completed'])
            ->pluck('booking_time')
            ->map(fn($t) => substr((string)$t, 0, 5))
            ->values()
            ->toArray();

        return response()->json($times);
    }


    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $user = request()->user();
        if (! $user) {
            return response()->json(['message' => 'Tidak terotentikasi.'], 401);
        }

        $booking = Booking::with(['user', 'barber', 'service', 'payment', 'histories'])->findOrFail($id);
        if ($user->role !== 'admin' && $booking->user_id !== $user->id && $booking->barber?->user_id !== $user->id) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        return $booking;
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Tidak terotentikasi.'], 401);
        }

        $booking = Booking::findOrFail($id);
        if ($user->role !== 'admin' && $booking->user_id !== $user->id) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $data = $request->validate([
            'status' => ['sometimes', 'string'],
            'date' => ['sometimes', 'date'], // accepted as alias
            'time' => ['sometimes'], // accepted as alias
            'booking_date' => ['sometimes', 'date'],
            'booking_time' => ['sometimes'],
            'notes' => ['sometimes', 'nullable', 'string'],
        ]);

        if (array_key_exists('date', $data) && ! array_key_exists('booking_date', $data)) {
            $data['booking_date'] = $data['date'];
        }
        if (array_key_exists('time', $data) && ! array_key_exists('booking_time', $data)) {
            $data['booking_time'] = $data['time'];
        }
        unset($data['date'], $data['time']);

        $old = $booking->status;
        
        // Check availability if date/time changes
        if (array_key_exists('booking_date', $data) || array_key_exists('booking_time', $data)) {
            $checkDate = $data['booking_date'] ?? $booking->booking_date->format('Y-m-d');
            $checkTime = $data['booking_time'] ?? $booking->booking_time;
            
            if ($this->isSlotOccupied($booking->barber_id, $checkDate, $checkTime, $booking->id)) {
                return response()->json(['message' => 'Slot waktu baru sudah dipesan.'], 422);
            }
        }

        $booking->fill($data)->save();

        if (array_key_exists('status', $data)) {
            BookingHistory::create([
                'booking_id' => $booking->id,
                'user_id' => $user->id,
                'action' => 'status_update',
                'old_status' => $old,
                'new_status' => $booking->status,
            ]);
        }

        return Booking::with(['barber', 'service', 'payment'])->findOrFail($booking->id);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $user = request()->user();
        if (! $user) {
            return response()->json(['message' => 'Tidak terotentikasi.'], 401);
        }

        $booking = Booking::findOrFail($id);
        if ($user->role !== 'admin' && $booking->user_id !== $user->id) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $booking->delete();

        return response()->json(['message' => 'Berhasil dihapus']);
    }

    public function cancel(string $id, Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Tidak terotentikasi.'], 401);
        }

        $booking = Booking::findOrFail($id);
        if ($user->role !== 'admin' && $booking->user_id !== $user->id) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $old = $booking->status;
        $booking->status = 'cancelled';
        $booking->save();

        BookingHistory::create([
            'booking_id' => $booking->id,
            'user_id' => $user->id,
            'action' => 'cancel',
            'old_status' => $old,
            'new_status' => 'cancelled',
        ]);

        return response()->json($booking);
    }

    public function updateStatus(string $id, string $status, Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Tidak terotentikasi.'], 401);
        }

        $booking = Booking::findOrFail($id);
        if ($user->role === 'barber' && $booking->barber?->user_id !== $user->id) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $old = $booking->status;
        $booking->status = $status;
        $booking->save();

        BookingHistory::create([
            'booking_id' => $booking->id,
            'user_id' => $user->id,
            'action' => 'status_update',
            'old_status' => $old,
            'new_status' => $status,
        ]);

        return response()->json($booking);
    }

    public function history(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Tidak terotentikasi.'], 401);
        }

        return Booking::with(['barber', 'service', 'payment'])
            ->where('user_id', $user->id)
            ->whereIn('status', ['completed', 'cancelled'])
            ->orderByDesc('id')
            ->get();
    }

    private function isSlotOccupied(int $barberId, string $date, string $time, ?int $excludeBookingId = null): bool
    {
        $q = Booking::where('barber_id', $barberId)
            ->where('booking_date', $date)
            // Use LIKE for time to match HH:MM regardless of HH:MM:SS in DB
            ->where('booking_time', 'like', $time . '%')
            ->whereNotIn('status', ['cancelled', 'failed', 'completed']);

        if ($excludeBookingId) {
            $q->where('id', '!=', $excludeBookingId);
        }

        return $q->exists();
    }
}
