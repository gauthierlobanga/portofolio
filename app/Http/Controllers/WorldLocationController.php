<?php

namespace App\Http\Controllers;

use App\Services\WorldLocationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WorldLocationController extends Controller
{
    public function cities(Request $request, WorldLocationService $locations): JsonResponse
    {
        $country = trim((string) $request->query('country', ''));
        $search = trim((string) $request->query('q', ''));

        if ($country === '') {
            return response()->json(['cities' => []]);
        }

        return response()->json([
            'cities' => $locations->citiesForCountry($country, $search, 60),
        ]);
    }
}
