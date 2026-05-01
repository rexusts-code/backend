<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Voucher;
use Illuminate\Http\Request;

class VoucherController extends Controller
{
    public function index()
    {
        return Voucher::query()
            ->where('is_active', true)
            ->orderByDesc('id')
            ->get();
    }

    public function myVouchers(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Tidak terotentikasi.'], 401);
        }

        return $user->vouchers()->orderByDesc('user_vouchers.id')->get();
    }

    public function check(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string'],
            'total_amount' => ['required', 'integer', 'min:0'],
        ]);

        $voucher = Voucher::where('code', $data['code'])->where('is_active', true)->first();
        if (! $voucher) {
            return response()->json(['valid' => false, 'discount_amount' => 0, 'message' => 'Voucher tidak ditemukan.']);
        }
        if ($voucher->valid_from && now()->toDateString() < $voucher->valid_from->toDateString()) {
            return response()->json(['valid' => false, 'discount_amount' => 0, 'message' => 'Voucher belum aktif.']);
        }
        if ($voucher->valid_until && now()->toDateString() > $voucher->valid_until->toDateString()) {
            return response()->json(['valid' => false, 'discount_amount' => 0, 'message' => 'Voucher sudah kadaluarsa.']);
        }
        if ($voucher->usage_limit !== null && $voucher->used_count >= $voucher->usage_limit) {
            return response()->json(['valid' => false, 'discount_amount' => 0, 'message' => 'Kuota voucher habis.']);
        }

        $discount = $this->calculateDiscount($voucher, (int) $data['total_amount']);

        return response()->json(['valid' => $discount > 0, 'discount_amount' => $discount]);
    }

    public function claim(string $code, Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Tidak terotentikasi.'], 401);
        }

        $voucher = Voucher::where('code', $code)->where('is_active', true)->first();
        if (!$voucher) {
            return response()->json(['message' => 'Voucher tidak ditemukan atau sudah tidak aktif.'], 404);
        }

        $user->vouchers()->syncWithoutDetaching([$voucher->id => ['claimed_at' => now()]]);

        return response()->json(['message' => 'Claimed']);
    }

    public function apply(string $code, Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Tidak terotentikasi.'], 401);
        }

        $data = $request->validate(['booking_id' => ['required', 'integer', 'exists:bookings,id']]);
        $booking = Booking::findOrFail($data['booking_id']);
        if ($booking->user_id !== $user->id && $user->role !== 'admin') {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $voucher = Voucher::where('code', $code)->where('is_active', true)->first();
        if (!$voucher) {
            return response()->json(['message' => 'Voucher tidak ditemukan atau sudah tidak aktif.'], 404);
        }
        $discount = $this->calculateDiscount($voucher, (float) $booking->total_price);

        $booking->discount = $discount;
        $booking->final_price = max(0, (float) $booking->total_price - $discount);
        $booking->save();

        $user->vouchers()->syncWithoutDetaching([$voucher->id => ['used_at' => now()]]);

        return response()->json(['discount_amount' => (float) $discount, 'final_amount' => (float) $booking->final_price]);
    }

    private function calculateDiscount(Voucher $voucher, float $total): float
    {
        if ($total < (int) $voucher->min_purchase) {
            return 0.0;
        }
        $discount = 0.0;
        if ($voucher->discount_type === 'percentage') {
            $discount = floor($total * ((int) $voucher->discount_value) / 100);
            if ($voucher->max_discount) {
                $discount = min($discount, (float) $voucher->max_discount);
            }
        } else {
            $discount = (float) $voucher->discount_value;
        }

        return max(0.0, min($discount, $total));
    }
}
