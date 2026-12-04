<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});
Route::get('/tenant-check', fn (\Illuminate\Http\Request $r) => ['tenant_id' => $r->attributes->get('tenant_id')])
    ->middleware('resolve.tenant');

