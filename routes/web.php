<?php

use App\Http\Controllers\EnquiryController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::middleware('throttle:10,1')->post('/enquiry', [EnquiryController::class, 'store'])->name('enquiry.store');
