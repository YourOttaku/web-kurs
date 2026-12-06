<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

use App\Http\Controllers\FridgeController;

Route::get('/fridge', [FridgeController::class, 'index'])->name('fridge.index');
Route::get('/fridge/results', [FridgeController::class, 'results'])->name('fridge.results');
