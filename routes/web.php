<?php

use App\Http\Controllers\PublicAppointmentActionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/appointments/action/{token}', [PublicAppointmentActionController::class, 'show'])->name('appointments.public.action.show');
Route::post('/appointments/action/{token}', [PublicAppointmentActionController::class, 'submit'])->name('appointments.public.action.submit');