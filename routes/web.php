<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('editor');
});

Route::get('/editor', function () {
    return view('editor');
});
