<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('index');
});


Route::get('/check', function () {
    return view('check');
});

require __DIR__ . '/auth.php';
