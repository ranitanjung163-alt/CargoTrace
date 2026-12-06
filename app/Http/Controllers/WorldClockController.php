<?php

namespace App\Http\Controllers;

use App\Services\WorldClockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorldClockController extends Controller
{
    public function __construct(
        protected WorldClockService $worldClockService
    ) {}

    /**
     * Display the Worldwide Clock & Global Timezones dashboard.
     */
    public function index(Request $request): View
    {
        $query = $request->input('q');
        $region = $request->input('region', 'all');

        $zones = $this->worldClockService->getAllTimezones($query, $region);
        $featured = $this->worldClockService->getFeaturedClocks();
        $regions = $this->worldClockService->getRegions();
        $countryCount = count(array_unique(array_column($zones, 'country_code')));

        return view('world_clock.index', [
            'zones' => $zones,
            'featured' => $featured,
            'regions' => $regions,
            'activeRegion' => $region,
            'search' => (string) ($query ?? ''),
            'countryCount' => $countryCount,
            'serverUtcIso' => now('UTC')->toIso8601String(),
        ]);
    }

    /**
     * Return filtered worldwide timezones as JSON.
     */
    public function zones(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'region' => ['nullable', 'string', 'max:30'],
        ]);

        $zones = $this->worldClockService->getAllTimezones(
            $validated['q'] ?? null,
            $validated['region'] ?? 'all'
        );

        return response()->json([
            'status' => 'available',
            'server_utc' => now('UTC')->toIso8601String(),
            'total_zones' => count($zones),
            'total_countries' => count(array_unique(array_column($zones, 'country_code'))),
            'zones' => $zones,
        ]);
    }

    /**
     * Convert a specific date/time from one country/timezone to another.
     */
    public function convert(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'datetime' => ['required', 'date'],
            'from_timezone' => ['required', 'string', 'timezone'],
            'to_timezone' => ['required', 'string', 'timezone'],
        ]);

        $result = $this->worldClockService->convertTime(
            $validated['datetime'],
            $validated['from_timezone'],
            $validated['to_timezone']
        );

        return response()->json($result);
    }
}
