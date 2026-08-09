<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Services\VisitSessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VisitApiController extends Controller
{
    public function __construct(
        private readonly VisitSessionService $visits,
    ) {}

    public function start(Request $request): JsonResponse
    {
        $data = $request->validate([
            'source' => ['nullable', 'string', 'max:32'],
        ]);

        $company = Company::query()
            ->where('slug', 'efc-go')
            ->where('is_active', true)
            ->firstOrFail();

        $session = $this->visits->start($company, $request->merge($data));

        return response()->json([
            'session_token' => $session->session_token,
            'status' => $session->status,
        ]);
    }

    public function location(Request $request): JsonResponse
    {
        $data = $request->validate([
            'session_token' => ['required', 'uuid'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'gps_just_allowed' => ['sometimes', 'boolean'],
            'accuracy' => ['nullable', 'numeric'],
            'speed' => ['nullable', 'numeric'],
            'heading' => ['nullable', 'numeric'],
            'timestamp' => ['nullable', 'numeric'],
            'eta_seconds' => ['nullable', 'integer', 'min:0'],
            'distance_remaining_m' => ['nullable', 'integer', 'min:0'],
            'off_route' => ['sometimes', 'boolean'],
            'store_point' => ['sometimes', 'boolean'],
        ]);

        $session = $this->visits->findByToken($data['session_token']);

        if (! $session) {
            return response()->json(['message' => 'Session introuvable.'], 404);
        }

        $extras = [
            'accuracy' => $data['accuracy'] ?? null,
            'speed' => $data['speed'] ?? null,
            'heading' => $data['heading'] ?? null,
            'timestamp' => isset($data['timestamp']) ? (int) $data['timestamp'] : null,
            'eta_seconds' => $data['eta_seconds'] ?? null,
            'distance_remaining_m' => $data['distance_remaining_m'] ?? null,
            'off_route' => $data['off_route'] ?? false,
            'store_point' => $data['store_point'] ?? true,
        ];

        $result = ! empty($data['gps_just_allowed'])
            ? $this->visits->markGpsAllowed($session, (float) $data['latitude'], (float) $data['longitude'], $extras)
            : $this->visits->updateLocation($session, (float) $data['latitude'], (float) $data['longitude'], $extras);

        return response()->json([
            'status' => $result['session']->status,
            'distance_m' => $result['distance_m'],
            'eta_seconds' => $result['eta_seconds'],
            'near_arrival' => $result['near_arrival'],
            'arrived' => $result['arrived'],
            'proximity' => $result['proximity'],
        ]);
    }

    public function arrived(Request $request): JsonResponse
    {
        $data = $request->validate([
            'session_token' => ['required', 'uuid'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $session = $this->visits->findByToken($data['session_token']);

        if (! $session) {
            return response()->json(['message' => 'Session introuvable.'], 404);
        }

        $session = $this->visits->markArrived(
            $session,
            isset($data['latitude']) ? (float) $data['latitude'] : null,
            isset($data['longitude']) ? (float) $data['longitude'] : null,
        );

        return response()->json([
            'status' => $session->status,
            'arrived_at' => $session->arrived_at,
        ]);
    }

    public function event(Request $request): JsonResponse
    {
        $data = $request->validate([
            'session_token' => ['required', 'uuid'],
            'type' => ['required', 'string', 'in:open_maps,call_click,gps_denied,ended,rerouted'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'meta' => ['nullable', 'array'],
        ]);

        $session = $this->visits->findByToken($data['session_token']);

        if (! $session) {
            return response()->json(['message' => 'Session introuvable.'], 404);
        }

        if ($data['type'] === 'gps_denied') {
            $session = $this->visits->markGpsDenied($session);
        } else {
            $this->visits->recordSecondaryEvent(
                $session,
                $data['type'],
                isset($data['latitude']) ? (float) $data['latitude'] : null,
                isset($data['longitude']) ? (float) $data['longitude'] : null,
                $data['meta'] ?? [],
            );
        }

        return response()->json([
            'status' => $session->status,
            'ok' => true,
        ]);
    }

    public function session(string $token): JsonResponse
    {
        $session = $this->visits->findByToken($token);

        if (! $session) {
            return response()->json(['message' => 'Session introuvable.'], 404);
        }

        return response()->json([
            'session_token' => $session->session_token,
            'status' => $session->status,
            'distance_m_initial' => $session->distance_m_initial,
            'eta_seconds_initial' => $session->eta_seconds_initial,
            'eta_seconds' => $session->eta_seconds,
            'distance_remaining_m' => $session->distance_remaining_m,
            'last_lat' => $session->last_lat,
            'last_lng' => $session->last_lng,
            'last_heading' => $session->last_heading,
            'off_route' => $session->off_route,
            'company' => $session->company->toPublicArray(),
        ]);
    }
}
