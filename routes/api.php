<?php

use App\Http\Controllers\PostController; // Tambahkan import controller ini
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Tambahkan Route API untuk CRUD Post di bawah ini
Route::apiResource('/posts', PostController::class);