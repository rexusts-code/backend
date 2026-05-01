<?php

use App\Http\Controllers\Api\Admin\AdminBarberController;
use App\Http\Controllers\Api\Admin\AdminBookingController;
use App\Http\Controllers\Api\Admin\AdminDashboardController;
use App\Http\Controllers\Api\Admin\AdminIncomeController;
use App\Http\Controllers\Api\Admin\AdminMaintenanceController;
use App\Http\Controllers\Api\Admin\AdminPaymentController;
use App\Http\Controllers\Api\Admin\AdminReportController;
use App\Http\Controllers\Api\Admin\AdminServiceController;
use App\Http\Controllers\Api\Admin\AdminSettingController;
use App\Http\Controllers\Api\Admin\AdminUserController;
use App\Http\Controllers\Api\Admin\AdminVoucherController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BarberController;
use App\Http\Controllers\Api\BarberPortfolioController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\UploadController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\VoucherController;
use Illuminate\Support\Facades\Route;

// Auth
Route::post('/register', [AuthController::class, 'register']);
Route::post('/verify-registration', [AuthController::class, 'verifyRegistration']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/google', [AuthController::class, 'google']);
Route::post('/google-register', [AuthController::class, 'googleRegister']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/verify-reset-code', [AuthController::class, 'verifyResetCode']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);
Route::get('/verify-email', [AuthController::class, 'verifyEmail']);
Route::post('/resend-verification', [AuthController::class, 'resendVerification']);
Route::post('/resend-reset-code', [AuthController::class, 'forgotPassword']); // Reuse forgotPassword for resending reset code

// Public
Route::get('/settings', [SettingController::class, 'index']);
Route::get('/services', [ServiceController::class, 'index']);
Route::get('/services/{id}', [ServiceController::class, 'show']);
Route::get('/barbers', [BarberController::class, 'index']);
Route::get('/barbers/{id}', [BarberController::class, 'show']);
Route::get('/barbers/{barberId}/schedule', [BarberController::class, 'schedule']);
Route::get('/barbers/{barberId}/reviews', [BarberController::class, 'reviews']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Profile
    Route::put('/me', [UserController::class, 'updateMe']);
    Route::put('/profile/password', [UserController::class, 'changePassword']);
    Route::delete('/users/account', [UserController::class, 'deleteAccount']);

    // Dashboards
    Route::get('/dashboard', [DashboardController::class, 'user']);
    Route::get('/barber/dashboard', [DashboardController::class, 'barber'])->middleware('role:barber,admin');

    // Bookings
    Route::get('/bookings/occupied-slots', [BookingController::class, 'occupiedSlots']);
    Route::get('/bookings', [BookingController::class, 'index']);
    Route::post('/bookings', [BookingController::class, 'store']);
    Route::get('/bookings/{id}', [BookingController::class, 'show']);
    Route::put('/bookings/{id}', [BookingController::class, 'update']);
    Route::delete('/bookings/{id}', [BookingController::class, 'destroy']);
    Route::post('/bookings/{id}/cancel', [BookingController::class, 'cancel']);
    Route::patch('/bookings/{id}/status/{status}', [BookingController::class, 'updateStatus'])->middleware('role:admin,barber');
    Route::get('/history', [BookingController::class, 'history']);


    // Payments
    Route::get('/payments', [PaymentController::class, 'index']);
    Route::get('/payments/pending', [PaymentController::class, 'pending']);
    Route::get('/payments/{id}', [PaymentController::class, 'show']);
    Route::post('/payments/{bookingId}', [PaymentController::class, 'createForBooking']);
    Route::get('/payments/{bookingId}/status', [PaymentController::class, 'status']);
    Route::post('/payments/{id}/confirm', [PaymentController::class, 'confirm'])->middleware('role:admin');
    Route::post('/payments/{id}/reject', [PaymentController::class, 'reject'])->middleware('role:admin');
    Route::post('/payments/{id}/refund', [PaymentController::class, 'refund'])->middleware('role:admin');
    Route::post('/payments/{bookingId}/refund-info', [PaymentController::class, 'submitRefundInfo']);

    // Vouchers
    Route::get('/vouchers', [VoucherController::class, 'index']);
    Route::get('/vouchers/my-vouchers', [VoucherController::class, 'myVouchers']);
    Route::post('/vouchers/check', [VoucherController::class, 'check']);
    Route::post('/vouchers/{code}/claim', [VoucherController::class, 'claim']);
    Route::post('/vouchers/{code}/apply', [VoucherController::class, 'apply']);

    // Reviews
    Route::post('/barbers/{barberId}/reviews', [BarberController::class, 'createReview']);
    Route::get('/barbers/my-reviews', [BarberController::class, 'myReviews']);

    Route::post('/barbers/{barberId}/schedule', [BarberController::class, 'updateSchedule'])->middleware('role:admin,barber');
    Route::get('/barber/earnings', [BarberController::class, 'earnings'])->middleware('role:admin,barber');

    // Portfolio
    Route::get('/barbers/{barberId}/portfolio', [BarberPortfolioController::class, 'index']);
    Route::post('/barbers/{barberId}/portfolio', [BarberPortfolioController::class, 'store'])->middleware('role:admin,barber');
    Route::delete('/barbers/portfolio/{id}', [BarberPortfolioController::class, 'destroy'])->middleware('role:admin,barber');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/unread', [NotificationController::class, 'unread']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read']);
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll']);
    Route::delete('/notifications/{id}', [NotificationController::class, 'destroy']);

    // Uploads
    Route::post('/upload/image', [UploadController::class, 'image']);
    Route::post('/upload/file', [UploadController::class, 'file']);
    Route::post('/upload/multiple', [UploadController::class, 'multiple']);

    // Admin
    Route::prefix('admin')->middleware('role:admin')->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index']);
        Route::get('/charts/revenue/{period?}', [AdminDashboardController::class, 'revenueChart']);

        Route::get('/users', [AdminUserController::class, 'index']);
        Route::post('/users', [AdminUserController::class, 'store']);
        Route::get('/users/{id}', [AdminUserController::class, 'show']);
        Route::put('/users/{id}', [AdminUserController::class, 'update']);
        Route::delete('/users/{id}', [AdminUserController::class, 'destroy']);
        Route::post('/users/{id}/block', [AdminUserController::class, 'block']);
        Route::post('/users/{id}/unblock', [AdminUserController::class, 'unblock']);

        Route::get('/services', [AdminServiceController::class, 'index']);
        Route::post('/services', [AdminServiceController::class, 'store']);
        Route::get('/services/{id}', [AdminServiceController::class, 'show']);
        Route::put('/services/{id}', [AdminServiceController::class, 'update']);
        Route::delete('/services/{id}', [AdminServiceController::class, 'destroy']);

        Route::get('/barbers', [AdminBarberController::class, 'index']);
        Route::post('/barbers', [AdminBarberController::class, 'store']);
        Route::get('/barbers/{id}', [AdminBarberController::class, 'show']);
        Route::put('/barbers/{id}', [AdminBarberController::class, 'update']);
        Route::delete('/barbers/{id}', [AdminBarberController::class, 'destroy']);
        Route::patch('/barbers/{id}/toggle', [AdminBarberController::class, 'toggle']);

        Route::get('/bookings', [AdminBookingController::class, 'index']);
        Route::get('/bookings/{id}', [AdminBookingController::class, 'show']);
        Route::patch('/bookings/{bookingId}/status/{status}', [AdminBookingController::class, 'updateStatus']);
        Route::delete('/bookings/{id}', [AdminBookingController::class, 'destroy']);

        Route::get('/payments', [AdminPaymentController::class, 'index']);
        Route::post('/payments/{id}/confirm', [AdminPaymentController::class, 'confirm']);
        Route::post('/payments/{id}/reject', [AdminPaymentController::class, 'reject']);
        Route::post('/payments/{id}/refund', [AdminPaymentController::class, 'refund']);

        Route::get('/reports/daily/{date?}', [AdminReportController::class, 'daily']);
        Route::get('/reports/monthly/{month?}/{year?}', [AdminReportController::class, 'monthly']);
        Route::get('/reports/yearly/{year?}', [AdminReportController::class, 'yearly']);
        Route::get('/reports/export', [AdminReportController::class, 'export']);

        Route::get('/incomes', [AdminIncomeController::class, 'index']);
        Route::post('/incomes', [AdminIncomeController::class, 'store']);
        Route::delete('/incomes/{id}', [AdminIncomeController::class, 'destroy']);

        Route::post('/maintenance/truncate/{type}', [AdminMaintenanceController::class, 'truncate']);
        Route::post('/backup', [AdminMaintenanceController::class, 'backup']);

        Route::get('/settings', [AdminSettingController::class, 'index']);
        Route::post('/settings/batch', [AdminSettingController::class, 'batch']);
        Route::match(['post', 'put'], '/settings/{key}', [AdminSettingController::class, 'upsert']);

        Route::get('/vouchers', [AdminVoucherController::class, 'index']);
        Route::post('/vouchers', [AdminVoucherController::class, 'store']);
        Route::get('/vouchers/{id}', [AdminVoucherController::class, 'show']);
        Route::put('/vouchers/{id}', [AdminVoucherController::class, 'update']);
        Route::delete('/vouchers/{id}', [AdminVoucherController::class, 'destroy']);
    });
});
