<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;

class AdminDashboardController extends Controller
{
    public function index()
    {
        return response()->json([
            'data' => [
                'stats' => [
                    'total_users' => User::where('role', 'user')->count(),
                    'total_bookings' => Booking::count(),
                    'total_revenue' => Payment::where('status', 'paid')->sum('amount'),
                    'total_services' => Service::where('is_active', true)->count(),
                ],
                'recent_bookings' => Booking::with(['user', 'service', 'barber'])
                    ->orderBy('created_at', 'desc')
                    ->limit(5)
                    ->get(),
            ],
        ]);
    }

    public function revenueChart(?string $period = null)
    {
        $days = $period === 'year' ? 365 : ($period === 'month' ? 30 : 7);
        $start = now()->subDays($days)->toDateString();

        $rows = Payment::query()
            ->selectRaw('DATE(created_at) as date, SUM(amount) as revenue, COUNT(*) as count')
            ->where('status', 'paid')
            ->whereDate('created_at', '>=', $start)
            ->groupByRaw('DATE(created_at)')
            ->orderBy('date')
            ->get();

        return response()->json($rows);
    }
}
