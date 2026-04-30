<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;

class AdminReportController extends Controller
{
    public function daily(?string $date = null)
    {
        $date = $date ?: now()->toDateString();

        $totalBookings = Booking::whereDate('booking_date', $date)->count();
        $completed = Booking::whereDate('booking_date', $date)->where('status', 'completed')->count();
        $cancelled = Booking::whereDate('booking_date', $date)->where('status', 'cancelled')->count();
        $revenue = Payment::where('status', 'paid')->whereDate('paid_at', $date)->sum('amount');

        return response()->json([
            'date' => $date,
            'total_bookings' => $totalBookings,
            'total_revenue' => (int) $revenue,
            'completed_bookings' => $completed,
            'cancelled_bookings' => $cancelled,
            'new_customers' => 0,
            'bookings_by_hour' => [],
            'bookings_by_barber' => [],
            'bookings_by_service' => [],
        ]);
    }

    public function monthly(?string $month = null, ?string $year = null)
    {
        $month = $month ?: (string) now()->month;
        $year = $year ?: (string) now()->year;

        $q = Booking::query()->whereYear('booking_date', $year)->whereMonth('booking_date', $month);
        $totalBookings = (clone $q)->count();
        $completed = (clone $q)->where('status', 'completed')->count();
        $cancelled = (clone $q)->where('status', 'cancelled')->count();
        $revenue = Payment::where('status', 'paid')->whereYear('paid_at', $year)->whereMonth('paid_at', $month)->sum('amount');

        $newCustomers = User::where('role', 'user')->whereYear('created_at', $year)->whereMonth('created_at', $month)->count();

        return response()->json([
            'month' => (int) $month,
            'year' => (int) $year,
            'total_bookings' => $totalBookings,
            'total_revenue' => (int) $revenue,
            'completed_bookings' => $completed,
            'cancelled_bookings' => $cancelled,
            'new_customers' => $newCustomers,
            'returning_customers' => 0,
            'total_customers' => $newCustomers,
            'daily_stats' => [],
            'top_barbers' => [],
            'top_services' => [],
        ]);
    }

    public function yearly(?string $year = null)
    {
        $year = $year ?: (string) now()->year;
        $totalBookings = Booking::whereYear('booking_date', $year)->count();
        $revenue = Payment::where('status', 'paid')->whereYear('paid_at', $year)->sum('amount');

        return response()->json([
            'year' => (int) $year,
            'total_bookings' => $totalBookings,
            'total_revenue' => (int) $revenue,
            'monthly_stats' => [],
        ]);
    }

    public function export(Request $request)
    {
        $type = (string) $request->query('report_type', 'income');
        $format = (string) $request->query('format', 'pdf');

        // Minimal export: CSV for excel, plain text for pdf-like blob
        if ($type === 'income') {
            $rows = Payment::where('status', 'paid')->orderByDesc('paid_at')->limit(500)->get(['id', 'booking_id', 'amount', 'payment_method', 'status', 'paid_at']);
            $csv = "id,booking_id,amount,payment_method,status,paid_at\n";
            foreach ($rows as $r) {
                $csv .= "{$r->id},{$r->booking_id},{$r->amount},{$r->payment_method},{$r->status},{$r->paid_at}\n";
            }

            $filename = 'report_income_'.now()->format('Ymd_His').($format === 'excel' ? '.csv' : '.txt');

            return Response::make($csv, 200, [
                'Content-Type' => $format === 'excel' ? 'text/csv' : 'text/plain',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ]);
        }

        return response()->json(['message' => 'Tipe laporan tidak didukung'], 422);
    }
}
