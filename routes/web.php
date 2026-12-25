<?php

use App\Http\Controllers\GameController;
use Illuminate\Support\Facades\Route;

Route::view('/','app')->name('home');
Route::post('/api/sessions',[GameController::class,'start'])->middleware('throttle:30,1');
Route::put('/api/sessions/{id}/answer',[GameController::class,'answer'])->middleware('throttle:120,1');
Route::post('/api/sessions/{id}/finish',[GameController::class,'finish'])->middleware('throttle:10,1');
Route::get('/api/sessions/{id}/result',[GameController::class,'result']);
