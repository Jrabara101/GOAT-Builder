<?php

use App\Http\Controllers\Api\AgentController;
use App\Http\Controllers\Api\ListingController;
use App\Http\Controllers\Api\MarketplaceController;
use Illuminate\Support\Facades\Route;

Route::get('/agents', [AgentController::class, 'index']);
Route::get('/agents/{slug}', [AgentController::class, 'show']);
Route::post('/agents/{slug}/register-identity', [AgentController::class, 'registerIdentity']);

Route::get('/listings', [ListingController::class, 'index']);
Route::get('/listings/{listing}', [ListingController::class, 'show']);

Route::post('/invoke/{listing}', [MarketplaceController::class, 'invoke']);
Route::post('/pay/{transaction}', [MarketplaceController::class, 'pay']);
Route::post('/deliver/{transaction}', [MarketplaceController::class, 'deliver']);
Route::get('/transactions/{transaction}', [MarketplaceController::class, 'show']);
