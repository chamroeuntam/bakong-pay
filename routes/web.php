<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PaymentController;

Route::get('/pay', [PaymentController::class,'create'])->name('pay.create');
Route::get('/pay/{invoice}', [PaymentController::class,'view'])->name('pay.view');
Route::get('/pay-check/{invoice}', [PaymentController::class,'check'])->name('pay.check');
Route::get('/pay/{invoice}/success', [PaymentController::class, 'success'])->name('pay.success');
// Developer/testing endpoint to simulate a payment (marks pending -> paid if not expired)
Route::post('/pay/{invoice}/simulate-pay', [PaymentController::class, 'simulate'])->name('pay.simulate');


