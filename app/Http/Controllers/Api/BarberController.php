<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Barber;
use App\Models\Review;
use Illuminate\Http\Request;

class BarberController extends Controller
{
    public function index()
    {
        return Barber::query()
            ->orderByDesc('is_available')
            ->orderByDesc('rating')
            ->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'nickname' => ['required', 'string', 'max:255'],
            'bio' => ['nullable', 'string'],
            'experience_years' => ['nullable', 'integer', 'min:0'],
        ]);

        return Barber::create([
            'name' => $data['name'],
            'email' => $data['email'] ?? null,
            'nickname' => $data['nickname'],
            'bio' => $data['bio'] ?? null,
            'experience' => $data['experience_years'] ?? 0,
        ]);
    }

    public function show(string $id)
    {
        return Barber::with(['schedules', 'portfolio'])->findOrFail($id);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $barber = Barber::findOrFail($id);
        $data = $request->validate([
            'nickname' => ['sometimes', 'string', 'max:255'],
            'bio' => ['sometimes', 'nullable', 'string'],
            'specialty' => ['sometimes', 'nullable', 'string', 'max:255'],
            'experience_years' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'is_available' => ['sometimes', 'boolean'],
        ]);

        $map = $data;
        if (array_key_exists('experience_years', $map)) {
            $map['experience'] = $map['experience_years'];
            unset($map['experience_years']);
        }

        $barber->fill($map)->save();

        return $barber;
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        Barber::findOrFail($id)->delete();

        return response()->json(['message' => 'Berhasil dihapus']);
    }

    public function schedule(string $barberId)
    {
        $barber = Barber::with('schedules')->findOrFail($barberId);

        return response()->json($barber->schedules);
    }

    public function reviews(string $barberId)
    {
        return Review::with(['user', 'booking.service'])
            ->where('barber_id', $barberId)
            ->orderByDesc('id')
            ->get();
    }

    public function createReview(string $barberId, Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Tidak terotentikasi.'], 401);
        }

        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string'],
        ]);

        $review = Review::create([
            'barber_id' => (int) $barberId,
            'user_id' => $user->id,
            'rating' => $data['rating'],
            'comment' => $data['comment'] ?? null,
        ]);

        return response()->json($review, 201);
    }

    public function myReviews(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Tidak terotentikasi.'], 401);
        }

        return Review::with(['barber', 'booking.service'])
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->get();
    }

    public function updateSchedule(string $barberId, Request $request)
    {
        $user = $request->user();
        if ($barberId === 'me') {
            $barber = Barber::where('user_id', $user->id)->firstOrFail();
        } else {
            $barber = Barber::findOrFail($barberId);
        }

        if ($user->role !== 'admin' && $barber->user_id !== $user->id) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $data = $request->validate([
            'schedules' => ['required', 'array'],
            'schedules.*.day_of_week' => ['required', 'integer', 'min:0', 'max:6'],
            'schedules.*.start_time' => ['required_if:schedules.*.is_off,false'],
            'schedules.*.end_time' => ['required_if:schedules.*.is_off,false'],
            'schedules.*.is_off' => ['required', 'boolean'],
        ]);

        foreach ($data['schedules'] as $s) {
            $barber->schedules()->updateOrCreate(
                ['day_of_week' => $s['day_of_week']],
                [
                    'start_time' => $s['start_time'] ?? null,
                    'end_time' => $s['end_time'] ?? null,
                    'is_off' => $s['is_off'],
                ]
            );
        }

        return response()->json(['message' => 'Jadwal berhasil diperbarui', 'data' => $barber->load('schedules')]);
    }

    public function earnings(Request $request)
    {
        $user = $request->user();
        $barber = Barber::where('user_id', $user->id)->firstOrFail();

        $bookings = Booking::with(['user', 'service'])
            ->where('barber_id', $barber->id)
            ->where('status', 'completed')
            ->orderByDesc('id')
            ->get();

        $totalRevenue = $bookings->sum('final_price');
        $commissionRate = ($barber->commission ?? 10) / 100; // Assuming stored as percentage (e.g. 10.00)
        $totalCommission = $totalRevenue * $commissionRate;

        return response()->json([
            'summary' => [
                'total_revenue' => $totalRevenue,
                'total_commission' => $totalCommission,
                'commission_rate' => $commissionRate,
                'total_jobs' => $bookings->count(),
                'avg_per_job' => $bookings->count() > 0 ? $totalRevenue / $bookings->count() : 0,
            ],
            'bookings' => $bookings->map(function ($b) use ($commissionRate) {
                return [
                    'id' => $b->id,
                    'date' => $b->booking_date,
                    'customer' => $b->user?->name,
                    'service' => $b->service?->name,
                    'amount' => $b->final_price,
                    'commission' => $b->final_price * $commissionRate,
                ];
            }),
        ]);
    }
}
