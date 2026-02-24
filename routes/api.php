<?php

use App\Http\Controllers\FacilityController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/facilities', [FacilityController::class, 'getFacilities']);
Route::get('/facilities/search', [
    FacilityController::class,
    'searchFacilities'
]);
Route::get('/facilities/nearest', [
    FacilityController::class,
    'getNearestFacility'
]);
Route::get('/facilities/heatmap', [
    FacilityController::class,
    'getHeatmapData'
]);

