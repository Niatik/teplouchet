<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\NodeController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('auth/login', [AuthController::class, 'getLogin'])->name('login');
    Route::post('auth/login', [AuthController::class, 'postLogin'])->middleware('throttle:10,1');
    Route::get('auth/register', [AuthController::class, 'getRegister']);
    Route::post('auth/register', [AuthController::class, 'postRegister']);

    Route::get('password/email', [PasswordController::class, 'getEmail']);
    Route::post('password/email', [PasswordController::class, 'postEmail'])->middleware('throttle:5,1');
    Route::get('password/reset/{token}', [PasswordController::class, 'getReset'])->name('password.reset');
    Route::post('password/reset', [PasswordController::class, 'postReset']);
});

Route::get('auth/logout', [AuthController::class, 'getLogout']);

Route::middleware('auth')->group(function () {
    Route::get('/', [NodeController::class, 'index']);
    Route::get('nodes', [NodeController::class, 'index'])->name('nodes.index');
    Route::get('nodes/{node}', [NodeController::class, 'show'])->name('nodes.show');
    Route::get('nodes/{node}/dailyreadings', [NodeController::class, 'getDailyReadings'])->name('nodes.dailyreadings');
    Route::get('nodes/{node}/hourlyreadings', [NodeController::class, 'getHourlyReadings'])->name('nodes.hourlyreadings');
    Route::post('nodes/{node}/hourlyreadings', [NodeController::class, 'updateHourlyRange']);
    Route::post('nodes/{node}/dailyreadings', [NodeController::class, 'updateDailyRange']);
    Route::post('nodes/{node}/dailyreport', [NodeController::class, 'dailyReport']);
    Route::post('nodes/{node}/hourlyreport', [NodeController::class, 'hourlyReport']);
    Route::get('profile', [ProfileController::class, 'getProfile']);
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\UserController::class, 'index']);

    Route::get('users/{user}/log', [Admin\UserController::class, 'getLog'])->name('users.log');
    Route::resource('users', Admin\UserController::class);
    Route::resource('employees', Admin\EmployeeController::class);

    Route::resource('users.nodes', Admin\NodeUserController::class)->only(['store', 'destroy']);
    Route::resource('employees.nodes', Admin\NodeEmployeeController::class)->only(['store', 'destroy']);

    Route::get('nodes/{node}/dailyreadings', [Admin\NodeController::class, 'getDailyReadings'])->name('nodes.dailyreadings');
    Route::get('nodes/{node}/hourlyreadings', [Admin\NodeController::class, 'getHourlyReadings'])->name('nodes.hourlyreadings');
    Route::post('nodes/{node}', [Admin\NodeController::class, 'updateRange']);
    Route::resource('nodes', Admin\NodeController::class)->only(['index', 'edit', 'update', 'show', 'destroy']);
    Route::resource('nodes.users', Admin\UserNodeController::class)->only(['store', 'destroy']);

    Route::post('reading/ignore', [Admin\NodeController::class, 'updateIgnore']);
    Route::get('modems', [Admin\ModemController::class, 'index'])->name('modems.index');
});
