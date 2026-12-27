<?php

use Illuminate\Support\Facades\Route;

// The admin page is a static shell. It logs in and loads its data through the API.
Route::view('/', 'admin');
