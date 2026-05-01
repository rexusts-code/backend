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
            ['key' => 'shop_tagline', 'value' => json_encode('Professional Haircut & Styling')],
            ['key' => 'shop_description', 'value' => json_encode('Selamat datang di standar baru perawatan pria. Kami memadukan tradisi klasik dengan teknik modern untuk menciptakan mahakarya pada setiap potongan rambut Anda.')],
            ['key' => 'shop_since', 'value' => json_encode('2024')],
            ['key' => 'shop_address', 'value' => json_encode('Jl. Merdeka No. 123, Jakarta')],
            ['key' => 'shop_phone', 'value' => json_encode('081234567890')],
            ['key' => 'shop_email', 'value' => json_encode('info@thebarber.com')],
            ['key' => 'open_time', 'value' => json_encode('09:00')],
            ['key' => 'close_time', 'value' => json_encode('21:00')],
            ['key' => 'map_url', 'value' => json_encode('https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3966.216393475!2d106.8247073!3d-6.2351447!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zNsKwMTQnMDYuNSJTIDEwNsKwNDknMjkuMCJF!5e0!3m2!1sen!2sid!4v1620000000000!5m2!1sen!2sid')],
            ['key' => 'social_instagram', 'value' => json_encode('')],
            ['key' => 'social_facebook', 'value' => json_encode('')],
            ['key' => 'social_twitter', 'value' => json_encode('')],
            ['key' => 'social_tiktok', 'value' => json_encode('')],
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
