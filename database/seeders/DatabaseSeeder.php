<?php

namespace Database\Seeders;

use App\Models\Barber;
use App\Models\Service;
use App\Models\User;
use App\Models\Voucher;
use App\Models\Setting;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Admin User
        User::updateOrCreate(
            ['email' => 'admin@thebarber.com'],
            [
                'name' => 'Super Admin',
                'password' => 'admin123',
                'role' => 'admin',
                'email_verified_at' => now(),
            ]
        );

        // 2. Barbers
        $barbersData = [
            [
                'name' => 'Ahmad \'The Maestro\' Sulaiman',
                'nickname' => 'Master Sulaiman',
                'specialty' => 'Classic Executive Cut',
                'experience' => 12,
                'bio' => 'Spesialis potongan gaya klasik eksekutif dengan teknik pemotongan presisi tinggi.',
            ],
            [
                'name' => 'Rian \'Fade King\' Wijaya',
                'nickname' => 'Rian Fade',
                'specialty' => 'Modern Skin Fade',
                'experience' => 7,
                'bio' => 'Spesialis teknik skin fade dengan tingkat presisi sempurna, memberikan transisi yang halus dan tampilan gaya rambut yang tajam serta modern.',
            ],
            [
                'name' => 'Denny \'Blade\' Ramadhan',
                'nickname' => 'Denny Blade',
                'specialty' => 'Traditional Shaving',
                'experience' => 9,
                'bio' => 'Pakar ritual cukur tradisional yang memadukan teknik pisau lipat klasik dengan kenyamanan maksimal untuk pengalaman grooming yang mewah.',
            ],
        ];

        foreach ($barbersData as $b) {
            $user = User::updateOrCreate(
                ['email' => strtolower(str_replace([' ', '\''], ['.', ''], $b['name'])).'@thebarber.com'],
                [
                    'name' => $b['name'],
                    'password' => Hash::make('password123'),
                    'role' => 'barber',
                    'email_verified_at' => now(),
                ]
            );

            Barber::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'name' => $b['name'],
                    'email' => $user->email,
                    'nickname' => $b['nickname'],
                    'specialty' => $b['specialty'],
                    'experience' => $b['experience'],
                    'bio' => $b['bio'],
                    'is_available' => true,
                    'rating' => 4.9,
                ]
            );
        }

        // 3. Services
        $services = [
            [
                'name' => 'The Signature Cut',
                'price' => 150000,
                'duration' => 60,
                'description' => 'Layanan potong rambut eksklusif meliputi konsultasi gaya, pijat relaksasi, serta finishing menggunakan produk styling premium.',
            ],
            [
                'name' => 'Royal Beard Grooming',
                'price' => 100000,
                'duration' => 45,
                'description' => 'Perawatan jenggot yang mewah menggunakan ritual handuk panas (hot towel) dan minyak perawatan khusus untuk hasil lembut dan rapi.',
            ],
            [
                'name' => 'Elite Hair Treatment',
                'price' => 200000,
                'duration' => 75,
                'description' => 'Perawatan rambut mendalam dengan nutrisi terbaik dan terapi uap untuk menyehatkan kulit kepala dan menguatkan akar rambut.',
            ],
            [
                'name' => 'Executive Shave',
                'price' => 120000,
                'duration' => 50,
                'description' => 'Pengalaman mencukur bersih ala gentleman menggunakan teknik tradisional dengan pisau tajam dan kompres hangat yang menenangkan.',
            ],
        ];

        foreach ($services as $s) {
            Service::updateOrCreate(['name' => $s['name']], [
                'description' => $s['description'],
                'price' => $s['price'],
                'duration' => $s['duration'],
                'is_active' => true,
            ]);
        }

        // 4. Vouchers
        Voucher::updateOrCreate(['code' => 'BARU'], [
            'discount_type' => 'fixed',
            'discount_value' => 25000,
            'min_purchase' => 100000,
            'is_active' => true,
        ]);

        Voucher::updateOrCreate(['code' => 'HEMAT20'], [
            'discount_type' => 'percentage',
            'discount_value' => 20,
            'max_discount' => 15000,
            'is_active' => true,
        ]);

        // 5. Test Customer
        User::updateOrCreate(
            ['email' => 'user@thebarber.com'],
            [
                'name' => 'Bima Sakti',
                'password' => 'password123',
                'role' => 'user',
                'email_verified_at' => now(),
            ]
        );

        // 6. Application Settings
        $settings = [
            'shop_name' => 'TheBarber',
            'shop_tagline' => 'Professional Haircut & Styling',
            'shop_description' => 'Premium barbershop experience with professional barbers',
            'shop_phone' => '+62 812 3456 7890',
            'shop_email' => 'info@thebarber.com',
            'shop_address' => 'Jl. Merdeka No. 123, Jakarta',
            'open_time' => '09:00',
            'close_time' => '21:00',
            'max_future_days' => 30,
            'min_booking_hours' => 2,
            'cancellation_hours' => 24,
            'payment_expiry_minutes' => 15,
            'currency' => 'IDR',
            'language' => 'id',
            'date_format' => 'DD MMMM YYYY',
            'time_format' => 'HH:mm',
            // Default Visual Assets (Unsplash)
            'hero_image' => 'https://images.unsplash.com/photo-1585747860019-8901a5c88014?w=1920&q=80',
            'services_bg' => 'https://images.unsplash.com/photo-1503951914875-452162b0f3f1?w=1920&q=80',
            'barbers_bg' => 'https://images.unsplash.com/photo-1621605815971-fbc98d665033?w=1920&q=80',
            'promo_bg' => 'https://images.unsplash.com/photo-1599351431202-1e0f0137899a?w=1920&q=80',
            'contact_bg' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=1920&q=80',
            'about_bg' => 'https://images.unsplash.com/photo-1622286342621-4bd786c2447c?w=1920&q=80',
            'auth_bg' => 'https://images.unsplash.com/photo-1596214510298-786d7a43d340?w=1920&q=80',
        ];

        foreach ($settings as $key => $value) {
            Setting::updateOrCreate(['key' => $key], [
                'value' => $value,
                'type' => is_numeric($value) ? 'number' : 'string',
            ]);
        }
    }
}
