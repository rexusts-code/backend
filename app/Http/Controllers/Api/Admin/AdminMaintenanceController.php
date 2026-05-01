<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class AdminMaintenanceController extends Controller
{
    public function backup()
    {
        try {
            $tables = DB::select("SELECT table_name FROM information_schema.tables WHERE table_schema = 'public'");
            $sql = "-- TheBarber Shop Backup\n-- Date: ".now()."\n\n";

            foreach ($tables as $t) {
                $tableName = $t->table_name;

                // Get Create Table (simplified for PostgreSQL)
                $sql .= "-- Table: $tableName\n";

                // Get Data
                $rows = DB::table($tableName)->get();
                foreach ($rows as $row) {
                    $keys = array_keys((array) $row);
                    $values = array_map(function ($v) {
                        if (is_null($v)) {
                            return 'NULL';
                        }

                        return "'".str_replace("'", "''", $v)."'";
                    }, (array) $row);

                    $sql .= "INSERT INTO $tableName (".implode(', ', $keys).') VALUES ('.implode(', ', $values).");\n";
                }
                $sql .= "\n";
            }

            return response($sql)
                ->header('Content-Type', 'application/sql')
                ->header('Content-Disposition', 'attachment; filename="backup.sql"');
        } catch (\Exception $e) {
            return response()->json(['message' => 'Gagal membuat backup: '.$e->getMessage()], 500);
        }
    }

    public function truncate(string $type)
    {
        $map = [
            'bookings' => ['booking_histories', 'payments', 'bookings'],
            'services' => ['services'],
            'barbers' => ['barber_schedules', 'barber_portfolios', 'reviews', 'barbers'],
            'vouchers' => ['voucher_user', 'vouchers'],
            'notifications' => ['notifications'],
            'all' => ['booking_histories', 'payments', 'bookings', 'barber_schedules', 'barber_portfolios', 'reviews', 'barbers', 'voucher_user', 'vouchers', 'notifications', 'services', 'incomes', 'settings'],
        ];

        if (! array_key_exists($type, $map)) {
            return response()->json(['message' => 'Tipe tidak valid'], 422);
        }

        DB::transaction(function () use ($map, $type) {
            foreach ($map[$type] as $table) {
                // Use raw statement for CASCADE support (standard in most DBs like PostgreSQL)
                // This ensures related data is also cleared or the truncate doesn't fail due to FKs
                DB::statement("TRUNCATE TABLE $table CASCADE");
            }
        });

        return response()->json(['message' => 'OK']);
    }
}
