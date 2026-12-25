<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});
Route::get('/tenant-check', fn (\Illuminate\Http\Request $r) => ['tenant_id' => $r->attributes->get('tenant_id')])
    ->middleware('resolve.tenant');


use App\Http\Controllers\PublicAppointmentActionController;
Route::get('/appointments/{id}/confirm-link', [PublicAppointmentActionController::class, 'confirm'])->name('appointments.public.confirm');
Route::get('/appointments/{id}/cancel-link', [PublicAppointmentActionController::class, 'cancel'])->name('appointments.public.cancel');
