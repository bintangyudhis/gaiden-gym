<?php

use App\Http\Controllers\Api\AuthTokenController;
use App\Http\Controllers\Api\CheckInController;
use App\Http\Controllers\Api\ClassBookingController;
use App\Http\Controllers\Api\ClosureDayController;
use App\Http\Controllers\Api\CouponController;
use App\Http\Controllers\Api\EquipmentController;
use App\Http\Controllers\Api\GymClassController;
use App\Http\Controllers\Api\MeController;
use App\Http\Controllers\Api\MemberMeasurementController;
use App\Http\Controllers\Api\MemberPayController;
use App\Http\Controllers\Api\MemberPaymentController;
use App\Http\Controllers\Api\MidtransNotificationController;
use App\Http\Controllers\Api\PersonalTrainingController;
use App\Http\Controllers\Api\TrainerController;
use App\Http\Controllers\Api\MemberHistoryController;
use App\Http\Controllers\Api\PackageController;
use App\Http\Controllers\Api\PaymentWebhookController;
use Illuminate\Support\Facades\Route;

Route::middleware(['throttle:10,1', 'throttle:login-email'])->post('/v1/auth/token', [AuthTokenController::class, 'store']);
Route::middleware('throttle:60,1')->post('/v1/payments/webhook', [PaymentWebhookController::class, 'store']);
Route::middleware('throttle:120,1')->post('/v1/payments/midtrans/notification', [MidtransNotificationController::class, 'store']);
Route::middleware('throttle:120,1')->group(function () {
    Route::get('/v1/packages', [PackageController::class, 'index']);
    Route::get('/v1/classes', [GymClassController::class, 'index']);
    Route::get('/v1/trainers', [TrainerController::class, 'index']);
    Route::get('/v1/equipment', [EquipmentController::class, 'index']);
    Route::get('/v1/closure-days', [ClosureDayController::class, 'index']);
});

Route::middleware('auth:sanctum')->prefix('v1')->group(function () {
    Route::delete('/auth/token', [AuthTokenController::class, 'destroy']);
    Route::get('/me/payments', [MemberPaymentController::class, 'index']);
    Route::get('/me/measurements', [MemberMeasurementController::class, 'index']);
    Route::middleware('throttle:20,1')->post('/me/measurements', [MemberMeasurementController::class, 'store']);
    Route::delete('/me/measurements/{measurement}', [MemberMeasurementController::class, 'destroy']);
    Route::get('/me/pt-sessions', [PersonalTrainingController::class, 'index']);
    Route::middleware('throttle:20,1')->post('/me/pt-sessions', [PersonalTrainingController::class, 'store']);
    Route::delete('/me/pt-sessions/{session}', [PersonalTrainingController::class, 'destroy']);
    Route::get('/me/invoices', [MemberHistoryController::class, 'invoices']);
    Route::middleware('throttle:20,1')->post('/me/invoices/{invoice}/pay', [MemberPayController::class, 'store']);
    Route::get('/me/check-ins', [MemberHistoryController::class, 'checkIns']);
    Route::get('/me', [MeController::class, 'show']);
    Route::middleware('throttle:30,1')->post('/check-in/kode', [CheckInController::class, 'storeByCode']);
    Route::middleware('throttle:10,1')->post('/coupons/check', [CouponController::class, 'check']);
    Route::post('/check-in', [CheckInController::class, 'store']);
    Route::get('/bookings', [ClassBookingController::class, 'index']);
    Route::middleware('throttle:20,1')->post('/bookings', [ClassBookingController::class, 'store']);
    Route::delete('/bookings/{booking}', [ClassBookingController::class, 'destroy']);
    Route::post('/check-out', [CheckInController::class, 'checkout']);
});
