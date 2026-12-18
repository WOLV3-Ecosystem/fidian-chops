<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\PasswordController;
use App\Http\Controllers\Admin\PasswordResetController;
use App\Http\Controllers\Admin\SecurityController;
use App\Http\Controllers\Admin\TwoFactorChallengeController;
use App\Livewire\Admin\AuditLog;
use App\Livewire\Admin\BranchMenu;
use App\Livewire\Admin\BranchSettings;
use App\Livewire\Admin\OrderBoard;
use App\Livewire\Admin\Reports;
use App\Livewire\Admin\Staff;
use Illuminate\Support\Facades\Route;

// The public website (server-rendered Blade pages; the basket, menu and checkout are Livewire).
Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/menu', [PageController::class, 'menu'])->name('menu');
Route::get('/branches', [PageController::class, 'branches'])->name('branches');
Route::get('/services', [PageController::class, 'services'])->name('services');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');

Route::prefix('admin')->name('admin.')->group(function () {
    // No public registration route exists: accounts are created only by a Super Admin or a Branch Manager.
    Route::middleware('guest')->group(function () {
        Route::get('login', [LoginController::class, 'show'])->name('login');
        Route::post('login', [LoginController::class, 'store'])->name('login.store');
        Route::get('two-factor', [TwoFactorChallengeController::class, 'show'])->name('two-factor.challenge');
        Route::post('two-factor', [TwoFactorChallengeController::class, 'store'])->name('two-factor.verify');
        Route::get('forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
        Route::post('forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
        Route::get('reset-password/{token}', [PasswordResetController::class, 'form'])->name('password.reset');
        Route::post('reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:10,1')->name('password.store');
    });

    Route::middleware(['auth', 'active', 'two-factor'])->group(function () {
        Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::get('password', [PasswordController::class, 'edit'])->name('password');
        Route::put('password', [PasswordController::class, 'update'])->name('password.update');
        Route::get('security', [SecurityController::class, 'show'])->name('security');
        Route::post('security/start', [SecurityController::class, 'start'])->name('security.start');
        Route::post('security/confirm', [SecurityController::class, 'confirm'])->middleware('throttle:10,1')->name('security.confirm');
        Route::post('security/recovery-codes', [SecurityController::class, 'regenerate'])->name('security.recovery');
        Route::delete('security', [SecurityController::class, 'disable'])->name('security.disable');

        Route::get('orders', OrderBoard::class)->middleware('can:orders.view')->name('orders');
        Route::get('menu', BranchMenu::class)->name('menu');                       // checked again inside the component
        Route::get('branch', BranchSettings::class)->name('branch');              // checked again inside the component
        Route::get('staff', Staff::class)->name('staff');                          // checked again inside the component
        Route::get('reports', Reports::class)->name('reports');                    // checked again inside the component
        Route::get('audit', AuditLog::class)->middleware('can:audit.view')->name('audit');
    });
});

// "Order from this branch" buttons (a form post, so it also works before any script has loaded).
Route::post('/branch/{slug}', function (string $slug) {
    abort_unless(\App\Support\CurrentBranch::set($slug), 404);

    return redirect()->route('menu');
})->middleware('throttle:60,1')->name('branch.choose');
