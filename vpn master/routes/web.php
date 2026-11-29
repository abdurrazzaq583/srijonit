<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\VpnAccountController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::get('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/accounts', [VpnAccountController::class, 'index'])->name('accounts.index');
    Route::get('/accounts/create', [VpnAccountController::class, 'create'])->name('accounts.create');
    Route::post('/accounts', [VpnAccountController::class, 'store'])->name('accounts.store');
    Route::get('/accounts/{account}/edit', [VpnAccountController::class, 'edit'])->name('accounts.edit');
    Route::put('/accounts/{account}', [VpnAccountController::class, 'update'])->name('accounts.update');
    Route::delete('/accounts/{account}', [VpnAccountController::class, 'destroy'])->name('accounts.destroy');
    Route::post('/accounts/{account}/toggle', [VpnAccountController::class, 'toggle'])->name('accounts.toggle');
    Route::post('/accounts/{account}/assign', [VpnAccountController::class, 'assign'])->name('accounts.assign');
    Route::post('/accounts/{account}/field', [VpnAccountController::class, 'updateField'])->name('accounts.field');

    Route::post('/sync', [VpnAccountController::class, 'sync'])->name('accounts.sync');
    Route::get('/export', [VpnAccountController::class, 'export'])->name('accounts.export');
    Route::get('/template', [VpnAccountController::class, 'template'])->name('accounts.template');
    Route::post('/import', [VpnAccountController::class, 'import'])->name('accounts.import');

    Route::get('/settings', [SettingController::class, 'index'])->name('settings');
Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
    Route::post('/settings/test', [SettingController::class, 'test'])->name('settings.test');
});