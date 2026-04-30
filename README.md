# Backend (Laravel 12) — Vercel

Folder ini adalah backend untuk frontend di `../frontend`.

## API Endpoints (Postman Reference)

Gunakan `http://127.0.0.1:8000/api` sebagai base URL. Semua endpoint yang berada di bawah middleware `auth:sanctum` memerlukan Bearer Token (didapat setelah login).

### 1. Authentication & Profile
| Method | Endpoint | Description |
| :--- | :--- | :--- |
| POST | `/register` | Register akun baru |
| POST | `/login` | Login user |
| POST | `/logout` | Logout (Auth Required) |
| POST | `/google` | Login via Google |
| POST | `/google-register` | Register via Google |
| GET | `/me` | Get profile detail (Auth Required) |
| PUT | `/me` | Update profile (Auth Required) |
| PUT | `/profile/password` | Change password (Auth Required) |
| POST | `/forgot-password` | Request reset password link |
| POST | `/reset-password` | Reset password |
| GET | `/verify-email` | Verify email token |
| DELETE | `/users/account` | Delete account (Auth Required) |

### 2. Public Endpoints
| Method | Endpoint | Description |
| :--- | :--- | :--- |
| GET | `/settings` | Get global settings |
| GET | `/services` | List semua layanan |
| GET | `/services/{id}` | Detail layanan |
| GET | `/barbers` | List semua barber |
| GET | `/barbers/{id}` | Detail barber |
| GET | `/barbers/{barberId}/schedule` | Cek jadwal barber |
| GET | `/barbers/{barberId}/reviews` | Lihat review barber |

### 3. Bookings (Auth Required)
| Method | Endpoint | Description |
| :--- | :--- | :--- |
| GET | `/bookings` | List booking user |
| POST | `/bookings` | Buat booking baru |
| GET | `/bookings/{id}` | Detail booking |
| PUT | `/bookings/{id}` | Update booking |
| DELETE | `/bookings/{id}` | Hapus booking |
| POST | `/bookings/{id}/cancel` | Batalkan booking |
| GET | `/history` | History booking user |
| PATCH | `/bookings/{id}/status/{status}` | Update status (Admin/Barber Only) |

### 4. Payments (Auth Required)
| Method | Endpoint | Description |
| :--- | :--- | :--- |
| GET | `/payments` | List payment user |
| GET | `/payments/pending` | Payment yang belum lunas |
| GET | `/payments/{id}` | Detail payment |
| POST | `/payments/{bookingId}` | Buat payment untuk booking |
| GET | `/payments/{bookingId}/status` | Cek status payment |
| POST | `/payments/{bookingId}/refund-info` | Submit info refund |

### 5. Vouchers (Auth Required)
| Method | Endpoint | Description |
| :--- | :--- | :--- |
| GET | `/vouchers` | List voucher tersedia |
| GET | `/vouchers/my-vouchers` | Voucher yang dimiliki user |
| POST | `/vouchers/check` | Cek validitas voucher |
| POST | `/vouchers/{code}/claim` | Claim voucher |
| POST | `/vouchers/{code}/apply` | Gunakan voucher ke booking |

### 6. Notifications & Uploads (Auth Required)
| Method | Endpoint | Description |
| :--- | :--- | :--- |
| GET | `/notifications` | List notifikasi |
| GET | `/notifications/unread` | Notifikasi belum dibaca |
| POST | `/notifications/{id}/read` | Mark as read |
| POST | `/notifications/read-all` | Mark all as read |
| POST | `/upload/image` | Upload satu gambar |
| POST | `/upload/file` | Upload satu file |
| POST | `/upload/multiple` | Upload banyak file |

### 7. Admin Panel (Prefix: `/api/admin`, Role: Admin)
| Method | Endpoint | Description |
| :--- | :--- | :--- |
| GET | `/admin/dashboard` | Statistik dashboard admin |
| GET | `/admin/users` | Kelola user |
| GET | `/admin/services` | Kelola layanan |
| GET | `/admin/barbers` | Kelola barber |
| GET | `/admin/bookings` | Kelola semua booking |
| GET | `/admin/payments` | Kelola semua pembayaran |
| POST | `/admin/payments/{id}/confirm` | Konfirmasi pembayaran |
| GET | `/admin/reports/daily` | Laporan harian |
| GET | `/admin/reports/monthly` | Laporan bulanan |
| PUT | `/admin/settings/{key}` | Update setting global |

---

## Local (dev)

1. Copy env:
   - `cp .env.example .env`
2. Set database sesuai environment kamu (PostgreSQL).
3. Jalankan:
   - `composer install`
   - `php artisan key:generate`
   - `php artisan migrate`
   - `php artisan serve`

## Deploy ke Vercel

Backend ini sudah disiapkan untuk Vercel (Serverless PHP) via:

- `api/index.php` (entrypoint Vercel)
- `vercel.json` (routing semua request ke Laravel)

### Environment variables (Vercel)

Minimal:
- `APP_KEY` (generate dari lokal: `php artisan key:generate --show`)
- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL` (URL deployment Vercel)
- `DB_CONNECTION` + credential database external (Neon/Supabase/railway/etc)

Catatan:
- Storage lokal di Vercel bersifat ephemeral. Untuk upload bukti bayar / gambar, sebaiknya pakai S3-compatible storage dan set `FILESYSTEM_DISK=s3`.

<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
# backend
