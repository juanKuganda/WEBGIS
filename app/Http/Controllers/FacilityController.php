<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Log;

class FacilityController extends Controller
{
    public function getNearestFacility(Request $request)
    {
        $userLat = $request->input('lat', -0.9022401987632533);
        $userLng = $request->input('lng', 119.8830655466631);
        $type = $request->input('type', '');

        $query = DB::table('palbis');
        
        if (!empty($type)) {
            $query->where('type', $type);
        }
        
        // Use the Haversine formula to calculate distance
        $query->selectRaw('*, (
            6371 * acos(
                cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) + 
                sin(radians(?)) * sin(radians(latitude))
            )
        ) AS distance', [$userLat, $userLng, $userLat]);
        
        $query->orderBy('distance', 'asc');
        $query->limit(1);
        
        $nearest = $query->first();
        
        if (!$nearest) {
            return response()->json(['message' => 'No facilities found'], 404);
        }
        
        // Convert to UTF-8
        $nearest = array_map(fn($value) => is_string($value) ?
            mb_convert_encoding($value, 'UTF-8', 'auto') : $value, (array) $nearest);
        
        return response()->json($nearest, 200, [], JSON_UNESCAPED_UNICODE);
    }
    
    public function getFacilities()
    {
        $facilities = DB::table('palbis')->get();
        // Konversi semua data ke UTF-8 sebelum dikirimkan
        $facilities = $facilities->map(function ($item) {
            return array_map(fn($value) => is_string($value) ?
                mb_convert_encoding($value, 'UTF-8', 'auto') : $value, (array) $item);
        });
        return response()->json(
            $facilities,
            200,
            [],
            JSON_UNESCAPED_UNICODE
        );
    }
    public function searchFacilities(Request $request)
    {
        $query = DB::table('palbis');
        if ($request->has('name')) {
            $query->where('name', 'like', '%' . $request->name . '%');
        }
        if ($request->has('type') && !empty($request->type)) {
            $query->where('type', $request->type);
        }
        $results = $query->get();
        // Convert ke UTF-8 sebelum dikirimkan ke JSON
        $results = $results->map(function ($item) {
            return array_map(fn($value) => is_string($value) ?
                mb_convert_encoding($value, 'UTF-8', 'auto') : $value, (array) $item);
        });
        return response()->json($results, 200, [], JSON_UNESCAPED_UNICODE);
    }

    public function getHeatmapData()
    {
        $facilities = DB::table('palbis')->select(
            'latitude',
            'longitude'
        )->get();
        $heatmapData = $facilities->map(function ($facility) {
            return [$facility->latitude, $facility->longitude, 1.0];
        });
        return response()->json($heatmapData);
    }
}
