<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderStatusController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

// Public auth routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

// Authenticated routes
Route::middleware(['auth', 'session.fresh'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Dashboard & export
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/export', [ExportController::class, 'dashboardProjects'])->name('dashboard.export');

    // Projects (viewable by owner or admin)
    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('/projects/export', [ExportController::class, 'projects'])->name('projects.export');

    // Admin-only project mutations
    Route::middleware('admin')->group(function () {
        Route::get('/projects/create', [ProjectController::class, 'create'])->name('projects.create');
        Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
        Route::get('/projects/{project}/edit', [ProjectController::class, 'edit'])->name('projects.edit');
        Route::put('/projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
        Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');
        Route::post('/projects/{project}/stage', [ProjectController::class, 'updateStage'])->name('projects.stage');
    });

    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');

    // Order status & receipt confirmation
    Route::get('/order-status', [OrderStatusController::class, 'index'])->name('order-status.index');
    Route::post('/order-status/confirm', [OrderStatusController::class, 'confirmReceipt'])->name('order-status.confirm');

    // Payments & proofs
    Route::get('/pelunasan', [PaymentController::class, 'pelunasan'])->name('pelunasan.index');
    Route::get('/projects/{project}/upload-proof', [PaymentController::class, 'showUpload'])->name('payments.upload.form');
    Route::post('/projects/{project}/upload-proof', [PaymentController::class, 'upload'])->name('payments.upload');
    Route::get('/payments/{payment}/proof', [PaymentController::class, 'streamProof'])->name('payments.proof');

    // PDF documents (Quotation / Invoice)
    Route::get('/projects/{project}/document/{type}', [DocumentController::class, 'generate'])
        ->whereIn('type', ['quotation', 'invoice'])
        ->name('documents.generate');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications', [NotificationController::class, 'handleAction'])->name('notifications.action');
    Route::get('/notifications/{notification}/goto', [NotificationController::class, 'goto'])->name('notifications.goto');

    // Profile
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');
    Route::post('/profile', [ProfileController::class, 'updateProfile'])->name('profile.update');
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Admin-only routes
    Route::middleware('admin')->group(function () {
        // Payment verification
        Route::get('/payments/{payment}/verify', [PaymentController::class, 'showVerify'])->name('payments.verify.form');
        Route::post('/payments/{payment}/verify', [PaymentController::class, 'verify'])->name('payments.verify');

        // Master Customer
        Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::post('/customers', [CustomerController::class, 'save'])->name('customers.save');
        Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');

        // Users management
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/export', [ExportController::class, 'users'])->name('users.export');
        Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        // Settings
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
    });
});
