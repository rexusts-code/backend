<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('settings')) {
            return;
        }

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->json('value')->nullable();
            $table->timestamps();
        });

        // Default Settings
        $defaults = [
            ['key' => 'shop_name', 'value' => json_encode('TheBarber')],
            ['key' => 'shop_address', 'value' => json_encode('Jl. Merdeka No. 123, Jakarta')],
            ['key' => 'shop_phone', 'value' => json_encode('081234567890')],
            ['key' => 'shop_email', 'value' => json_encode('info@stmikbarber.com')],
            ['key' => 'open_time', 'value' => json_encode('09:00')],
            ['key' => 'close_time', 'value' => json_encode('21:00')],
            ['key' => 'qris_enabled', 'value' => json_encode(true)],
            ['key' => 'cash_enabled', 'value' => json_encode(true)],
            ['key' => 'notif_booking', 'value' => json_encode(true)],
            ['key' => 'notif_payment', 'value' => json_encode(true)],
            ['key' => 'manual_banks', 'value' => json_encode([])],
            ['key' => 'manual_wallets', 'value' => json_encode([])],
        ];

        foreach ($defaults as $d) {
            DB::table('settings')->insert(array_merge($d, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
