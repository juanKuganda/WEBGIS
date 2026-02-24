<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FacilityController;

Route::get('/', function () {
    return view('welcome');
});

// Gunakan prefix 'api' untuk semua rute API
Route::prefix('api')->group(function () {
    Route::get('/facilities', [FacilityController::class, 'getFacilities']);
    Route::get('/facilities/search', [
        FacilityController::class,
        'searchFacilities'
    ]);
    Route::get('/facilities/nearby', [
        FacilityController::class,
        'getNearbyFacilities'
    ]);
    Route::get('/facilities/heatmap', [
        FacilityController::class,
        'getHeatmapData'
    ]);
});