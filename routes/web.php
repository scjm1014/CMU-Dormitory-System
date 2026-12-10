<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\ApplicationFormController;
use App\Http\Controllers\DiversityProfileController;
use App\Http\Controllers\DormitoryApplicationController;
use App\Http\Controllers\DormitoryInventoryController;
use App\Http\Controllers\DormitoryReportController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PortalNotificationController;
use App\Http\Controllers\ResidentConcernController;
use App\Http\Controllers\RoomAssignmentController;
use App\Http\Controllers\RoommateMatchingController;
use App\Http\Controllers\UserManagementController;
use App\Http\Middleware\EnsureActiveAccount;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

Route::middleware('guest')->group(function () {
    Route::view('/login', 'account.login')->name('login');
    Route::post('/login', [AccountController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
    Route::view('/register', 'account.register')->name('register');
    Route::post('/register', [AccountController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
    Route::view('/forgot-password', 'account.forgot-password')->name('password.request');
    Route::post('/forgot-password', [AccountController::class, 'sendPasswordResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::view('/reset-password/{token}', 'account.reset-password')->name('password.reset');
    Route::post('/reset-password', [AccountController::class, 'resetPassword'])->middleware('throttle:10,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AccountController::class, 'logout'])->name('logout');

    Route::middleware(EnsureActiveAccount::class)->group(function () {
        Route::get('/dashboard', [AccountController::class, 'dashboard'])->name('dashboard');
        Route::get('/profile', [AccountController::class, 'profile'])->name('profile.edit');
        Route::patch('/profile', [AccountController::class, 'updateProfile'])->name('profile.update');
        Route::put('/profile/password', [AccountController::class, 'updatePassword'])->name('profile.password');
        Route::put('/profile/optional-background', [DiversityProfileController::class, 'update'])->name('profile.diversity');

        Route::get('/applications', [DormitoryApplicationController::class, 'index'])->name('applications.index');
        Route::middleware('can:apply-for-housing')->group(function () {
            Route::get('/applications/new', [DormitoryApplicationController::class, 'create'])->name('applications.create');
            Route::post('/applications', [DormitoryApplicationController::class, 'store'])->name('applications.store');
        });
        Route::get('/applications/{application}', [DormitoryApplicationController::class, 'show'])->name('applications.show');
        Route::get('/applications/{application}/attachments/{question}', [DormitoryApplicationController::class, 'attachment'])->name('applications.attachment');
        Route::get('/my-room', [RoomAssignmentController::class, 'mine'])->name('assignments.mine');
        Route::get('/bills', [PaymentController::class, 'index'])->name('bills.index');
        Route::get('/bills/{bill}', [PaymentController::class, 'show'])->name('bills.show');
        Route::get('/bills/{bill}/reference-qr', [PaymentController::class, 'referenceQr'])->name('bills.qr');
        Route::get('/bills/{bill}/payment-method/{method}', [PaymentController::class, 'methodImage'])->name('bills.methods.image');
        Route::post('/bills/{bill}/payment', [PaymentController::class, 'submit'])->name('bills.payments.submit');
        Route::get('/payment-proofs/{payment}', [PaymentController::class, 'proof'])->name('payments.proof');
        Route::get('/notifications', [PortalNotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/{notification}', [PortalNotificationController::class, 'open'])->name('notifications.open');
        Route::get('/announcements', [PortalNotificationController::class, 'announcements'])->name('announcements.index');
        Route::middleware('can:view-concerns')->group(function () {
            Route::get('/concerns', [ResidentConcernController::class, 'index'])->name('concerns.index');
            Route::middleware('can:submit-concerns')->group(function () {
                Route::get('/concerns/new', [ResidentConcernController::class, 'create'])->name('concerns.create');
                Route::post('/concerns', [ResidentConcernController::class, 'store'])->name('concerns.store');
            });
            Route::get('/concerns/{concern}', [ResidentConcernController::class, 'show'])->name('concerns.show');
            Route::get('/concerns/{concern}/photo', [ResidentConcernController::class, 'photo'])->name('concerns.photo');
        });

        Route::prefix('manage')->name('manage.')->middleware('can:manage-users')->group(function () {
            Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
            Route::patch('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
        });

        Route::prefix('manage')->name('manage.')->middleware('can:manage-dormitory')->group(function () {
            Route::get('/dashboard', [DormitoryInventoryController::class, 'dashboard'])->name('dashboard');
            Route::get('/dormitories', [DormitoryInventoryController::class, 'index'])->name('dormitories.index');
            Route::post('/dormitories', [DormitoryInventoryController::class, 'store'])->name('dormitories.store');
            Route::get('/dormitories/{dormitory}', [DormitoryInventoryController::class, 'show'])->name('dormitories.show');
            Route::get('/dormitories/{dormitory}/image', [DormitoryInventoryController::class, 'image'])->name('dormitories.image');
            Route::patch('/dormitories/{dormitory}', [DormitoryInventoryController::class, 'update'])->name('dormitories.update');
            Route::post('/dormitories/{dormitory}/rooms', [DormitoryInventoryController::class, 'storeRoom'])->name('rooms.store');
            Route::patch('/rooms/{room}', [DormitoryInventoryController::class, 'updateRoom'])->name('rooms.update');
            Route::post('/rooms/{room}/beds', [DormitoryInventoryController::class, 'storeBed'])->name('beds.store');
            Route::patch('/beds/{bed}', [DormitoryInventoryController::class, 'updateBed'])->name('beds.update');
            Route::get('/assignments', [RoomAssignmentController::class, 'index'])->name('assignments.index');
            Route::get('/assignments/history', [RoomAssignmentController::class, 'history'])->name('assignments.history');
            Route::get('/assignments/rooms/{room}/compare', [RoommateMatchingController::class, 'group'])->name('assignments.compare');
            Route::post('/assignments', [RoomAssignmentController::class, 'store'])->name('assignments.store');
            Route::patch('/assignments/{assignment}/release', [RoomAssignmentController::class, 'release'])->name('assignments.release');
            Route::get('/roommate-matching', [RoommateMatchingController::class, 'index'])->name('matching.index');
            Route::post('/roommate-matching', [RoommateMatchingController::class, 'store'])->name('matching.store');
            Route::get('/roommate-matching/{run}', [RoommateMatchingController::class, 'show'])->name('matching.show');
            Route::patch('/roommate-matching/{run}', [RoommateMatchingController::class, 'review'])->name('matching.review');
            Route::post('/bills', [PaymentController::class, 'createBill'])->name('bills.store');
            Route::patch('/bills/{bill}', [PaymentController::class, 'updateBill'])->name('bills.update');
            Route::post('/bills/{bill}/cashier', [PaymentController::class, 'cashier'])->name('bills.cashier');
            Route::post('/bills/{bill}/reminder', [PaymentController::class, 'remind'])->name('bills.remind');
            Route::patch('/payments/{payment}', [PaymentController::class, 'review'])->name('payments.review');
            Route::get('/payment-methods', [PaymentController::class, 'methods'])->name('payment-methods.index');
            Route::put('/payment-methods/{method}', [PaymentController::class, 'saveMethod'])->name('payment-methods.update');
            Route::post('/announcements', [PortalNotificationController::class, 'publish'])->name('announcements.publish');
            Route::patch('/concerns/{concern}', [ResidentConcernController::class, 'update'])->name('concerns.update');
            Route::get('/reports', [DormitoryReportController::class, 'index'])->name('reports.index');
            Route::get('/applications', [DormitoryApplicationController::class, 'reviewQueue'])->name('applications.index');
            Route::patch('/applications/{application}', [DormitoryApplicationController::class, 'decide'])->name('applications.decide');
            Route::get('/application-form', [ApplicationFormController::class, 'edit'])->name('form.edit');
            Route::put('/application-form', [ApplicationFormController::class, 'save'])->name('form.save');
            Route::get('/application-form/preview', [ApplicationFormController::class, 'preview'])->name('form.preview');
            Route::post('/application-form/publish', [ApplicationFormController::class, 'publish'])->name('form.publish');
        });
    });
});
