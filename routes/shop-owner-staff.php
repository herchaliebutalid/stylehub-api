<?php

use App\Http\Controllers\Api\V1\ShopOwner\StaffController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/shop-owner/staff')
    ->middleware([
        'auth:sanctum',
        'account.active',
        'shop-owner.approved',
        'throttle:60,1',
    ])
    ->group(function (): void {

        Route::get('/', [
            StaffController::class,
            'index',
        ])->name('api.v1.shop-owner.staff.index');

        Route::post('/', [
            StaffController::class,
            'store',
        ])->name('api.v1.shop-owner.staff.store');

        Route::put('/{staff}', [
            StaffController::class,
            'update',
        ])
            ->whereNumber('staff')
            ->name('api.v1.shop-owner.staff.update');

        Route::delete('/{staff}', [
            StaffController::class,
            'destroy',
        ])
            ->whereNumber('staff')
            ->name('api.v1.shop-owner.staff.destroy');
    });