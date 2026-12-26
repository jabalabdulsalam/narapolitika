<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\PublicWidgetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WidgetController extends Controller
{
    /**
     * Prayer times, weather, exchange rates, and gold for the home page widgets; unknown cities fall back to the default.
     */
    public function __invoke(Request $request, PublicWidgetService $widgets): JsonResponse
    {
        $city = $request->string('kota')->limit(50, '')->toString();

        return response()->json($widgets->forCity($city))->header('Cache-Control', 'public, max-age=300');
    }
}
