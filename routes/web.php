<?php

declare(strict_types=1);

use App\Http\Controllers\SystemController;
use Illuminate\Support\Facades\Route;

Route::get('/', SystemController::class);
