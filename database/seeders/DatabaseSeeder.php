<?php

namespace Database\Seeders;

use App\Models\Barber;
use App\Models\Service;
use App\Models\User;
use App\Models\Voucher;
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
            ['email' => 'admin@stmik.com'],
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
                ['email' => strtolower(str_replace([' ', '\''], ['.', ''], $b['name'])).'@stmik.com'],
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
            ['email' => 'user@stmik.com'],
            [
                'name' => 'Bima Sakti',
                'password' => 'password123',
                'role' => 'user',
                'email_verified_at' => now(),
            ]
        );
    }
}
