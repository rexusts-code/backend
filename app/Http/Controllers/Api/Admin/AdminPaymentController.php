<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;

class AdminPaymentController extends Controller
{
    public function index()
    {
        return Payment::with(['booking.service', 'booking.user'])->orderByDesc('id')->get();
    }


    public function confirm(string $id)
    {
        $p = Payment::findOrFail($id);
        $p->status = 'paid';
        $p->paid_at = now();
        $p->save();

        return response()->json($p);
    }

    public function reject(string $id)
    {
        $p = Payment::findOrFail($id);
        $p->status = 'failed';
        $p->save();

        return response()->json($p);
    }

    public function refund(string $id)
    {
        $p = Payment::findOrFail($id);
        $p->status = 'refunded';
        $p->refunded_at = now();
        $p->save();

        return response()->json($p);
    }
}
