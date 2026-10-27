<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});


require __DIR__ . '/auth.php';
require __DIR__ . '/cart.php';
require __DIR__ . '/seller.php';
require __DIR__ . '/profile.php';
require __DIR__ . '/delivery.php';
require __DIR__ . '/payment.php';
require __DIR__ . '/admin.php';
