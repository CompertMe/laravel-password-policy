<?php

declare(strict_types=1);

use CompertMe\LaravelPasswordPolicy\LiveCheckController;
use Illuminate\Support\Facades\Route;

Route::post('password-policy/check', LiveCheckController::class)
    ->middleware(['web', 'throttle:password-policy'])
    ->name('password-policy.check');
