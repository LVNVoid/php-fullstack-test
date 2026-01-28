<?php

use App\Http\Controllers\ClientController;
use Illuminate\Support\Facades\Route;

// Create
Route::post('/clients', [ClientController::class, 'store']);
// Get by slug
Route::get('/clients/{slug}', [ClientController::class, 'show']);
// Edit
Route::put('/clients/{id}', [ClientController::class, 'update']);
// Delete
Route::delete('/clients/{id}', [ClientController::class, 'destroy']);
