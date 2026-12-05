<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Analytics\AnalyticsRecorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The app posts the same funnel events the web storefront records. */
class AnalyticsController extends Controller
{
    public function store(Request $request, AnalyticsRecorder $recorder): JsonResponse
    {
        $data = $request->validate([
            'events' => ['required', 'array', 'max:50'],
            'events.*.name' => ['required', 'string', 'max:64'],
            'events.*.product_id' => ['nullable', 'integer'],
            'events.*.recommendation_set_id' => ['nullable', 'integer'],
            'events.*.properties' => ['nullable', 'array'],
        ]);

        foreach ($data['events'] as $event) {
            $recorder->record($event['name'], [
                'session_id' => $request->header('X-Naqsha-Session'),
                'product_id' => $event['product_id'] ?? null,
                'recommendation_set_id' => $event['recommendation_set_id'] ?? null,
                'properties' => $event['properties'] ?? null,
                'channel' => 'app',
            ]);
        }

        return response()->json(['recorded' => count($data['events'])], 202);
    }
}
