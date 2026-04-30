<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Voucher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Tidak terotentikasi.'], 401);
        }

        return Payment::with('booking.service')
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->get();
    }

    public function show(string $id, Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Tidak terotentikasi.'], 401);
        }

        $payment = Payment::with('booking.service')->findOrFail($id);
        if ($user->role !== 'admin' && $payment->user_id !== $user->id) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        return $payment;
    }

    public function createForBooking(string $bookingId, Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Tidak terotentikasi.'], 401);
        }

        $booking = Booking::with('service')->findOrFail($bookingId);
        if ($booking->user_id !== $user->id && $user->role !== 'admin') {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $data = $request->validate([
            'method' => ['required', 'string'],
            'type' => ['nullable', 'string'],
            'voucher_code' => ['nullable', 'string'],
            'evidence' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ]);

        return DB::transaction(function () use ($booking, $data, $request) {
            $discount = 0.0;
            if (! empty($data['voucher_code'])) {
                $voucher = Voucher::where('code', $data['voucher_code'])->where('is_active', true)->first();
                if ($voucher) {
                    $discount = $this->calculateDiscount($voucher, (float) $booking->total_price);
                }
            }

            $final = max(0, (float) $booking->total_price - $discount);
            $booking->discount = $discount;
            $booking->final_price = $final;
            $booking->save();

            $proofPath = null;
            if ($request->hasFile('evidence')) {
                $proofPath = $request->file('evidence')->store('payment-proofs', ['disk' => 'public']);
            }

            $payment = Payment::updateOrCreate(
                ['booking_id' => $booking->id],
                [
                    'user_id' => $booking->user_id,
                    'amount' => (int) round($final),
                    'payment_method' => $data['method'],
                    'status' => 'pending',
                    'payment_proof' => $proofPath ? $this->fileUrl($proofPath) : null,
                ]
            );

            return response()->json($payment, 201);
        });
    }

    public function status(string $bookingId, Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Tidak terotentikasi.'], 401);
        }

        $payment = Payment::where('booking_id', $bookingId)->first();

        return response()->json([
            'status' => $payment?->status ?? 'unpaid',
            'payment' => $payment,
        ]);
    }

    public function pending(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Tidak terotentikasi.'], 401);
        }

        return Payment::with('booking.service')
            ->where('user_id', $user->id)
            ->where('status', 'pending')
            ->orderByDesc('id')
            ->get();
    }

    public function confirm(string $id)
    {
        $payment = Payment::findOrFail($id);
        $payment->status = 'paid';
        $payment->paid_at = now();
        $payment->save();

        return response()->json($payment);
    }

    public function reject(string $id)
    {
        $payment = Payment::findOrFail($id);
        $payment->status = 'failed';
        $payment->save();

        return response()->json($payment);
    }

    public function refund(string $id)
    {
        $payment = Payment::findOrFail($id);
        $payment->status = 'refunded';
        $payment->refunded_at = now();
        $payment->save();

        return response()->json($payment);
    }

    public function submitRefundInfo(string $bookingId, Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Tidak terotentikasi.'], 401);
        }

        $data = $request->validate([
            'refund_bank_name' => ['required', 'string'],
            'refund_account_number' => ['required', 'string'],
            'refund_account_name' => ['required', 'string'],
        ]);

        $payment = Payment::where('booking_id', $bookingId)->firstOrFail();
        if ($user->role !== 'admin' && $payment->user_id !== $user->id) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $payment->fill($data)->save();

        return response()->json($payment);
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

    private function fileUrl(string $path): string
    {
        // For local disk, Storage::url requires public disk. We return a relative path fallback.
        try {
            return Storage::url($path);
        } catch (\Throwable) {
            return '/storage/'.$path;
        }
    }
}
