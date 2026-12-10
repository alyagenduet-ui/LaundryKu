<?php
use App\Http\Controllers\{AuthController, LaundryController, OrderController, PaymentController};
use Illuminate\Support\Facades\Route;

// Tes koneksi
Route::get('/ping', fn () => ['status' => 'ok', 'pesan' => 'Backend LaundryKu hidup']);

// Publik
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::get('/laundries', [LaundryController::class, 'index']);
Route::get('/laundries/nearby', [LaundryController::class, 'nearby']);
Route::post('/midtrans/notification', [PaymentController::class, 'notification']);

// Wajib login
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/orders/{order}/invoice', [OrderController::class, 'invoice']);

    Route::middleware('role:pelanggan')->group(function () {
        Route::post('/orders', [OrderController::class, 'store']);
        Route::post('/orders/{order}/bayar', [PaymentController::class, 'pay']);
        Route::post('/orders/{order}/cek-pembayaran', [PaymentController::class, 'verify']);
    });

    Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus'])->middleware('role:pegawai,kurir');

    Route::middleware('role:pegawai')->group(function () {
        Route::patch('/orders/{order}/kurir', [OrderController::class, 'assignCourier']);
        Route::get('/couriers', [OrderController::class, 'couriers']);
    });
});
