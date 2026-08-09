<?php

namespace App\Services;

use App\Models\Company;
use App\Models\LocationPoint;
use App\Models\VisitEvent;
use App\Models\VisitSession;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class VisitSessionService
{
    public function __construct(
        private readonly GeoService $geo,
    ) {}

    public function start(Company $company, Request $request): VisitSession
    {
        $session = VisitSession::create([
            'company_id' => $company->id,
            'session_token' => (string) Str::uuid(),
            'status' => VisitSession::STATUS_GPS_PENDING,
            'source' => $request->input('source', 'web'),
            'device_type' => $this->detectDevice($request),
            'user_agent' => substr((string) $request->userAgent(), 0, 1000),
            'started_at' => now(),
        ]);

        $this->recordEvent($session, 'cta_click');
        $this->recordEvent($session, 'started');

        return $session;
    }

    public function updateLocation(
        VisitSession $session,
        float $latitude,
        float $longitude,
        array $extras = [],
        ?string $eventType = 'position_updated',
    ): array {
        $company = $session->company;

        $routeDistance = isset($extras['distance_remaining_m'])
            ? (int) $extras['distance_remaining_m']
            : $this->geo->distanceMeters(
                $latitude,
                $longitude,
                (float) $company->latitude,
                (float) $company->longitude,
            );

        $eta = isset($extras['eta_seconds'])
            ? (int) $extras['eta_seconds']
            : $this->geo->etaSeconds($routeDistance);

        $updates = [
            'last_lat' => $latitude,
            'last_lng' => $longitude,
            'last_accuracy' => $extras['accuracy'] ?? null,
            'last_speed' => $extras['speed'] ?? null,
            'last_heading' => $extras['heading'] ?? null,
            'off_route' => (bool) ($extras['off_route'] ?? false),
            'eta_seconds' => $eta,
            'distance_remaining_m' => $routeDistance,
        ];

        if ($session->start_lat === null) {
            $updates['start_lat'] = $latitude;
            $updates['start_lng'] = $longitude;
            $updates['origin_lat'] = $latitude;
            $updates['origin_lng'] = $longitude;
            $updates['distance_m_initial'] = $routeDistance;
            $updates['eta_seconds_initial'] = $eta;
            $updates['status'] = VisitSession::STATUS_EN_ROUTE;
        }

        $proximity = $this->proximityZone($routeDistance, $company->arrival_radius_m);
        $arrived = false;

        if (! in_array($session->status, [VisitSession::STATUS_ARRIVED, VisitSession::STATUS_ENDED], true)) {
            if ($proximity === 'arrived') {
                $updates['status'] = VisitSession::STATUS_ARRIVED;
                $updates['arrived_at'] = $session->arrived_at ?? now();
                $arrived = true;
            } elseif ($proximity === 'approaching' || $proximity === 'near') {
                $updates['status'] = VisitSession::STATUS_NEAR_ARRIVAL;
            } elseif ($session->status === VisitSession::STATUS_GPS_PENDING) {
                $updates['status'] = VisitSession::STATUS_EN_ROUTE;
            }
        }

        $session->update($updates);

        if (! empty($extras['store_point'])) {
            LocationPoint::create([
                'visit_session_id' => $session->id,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'accuracy' => $extras['accuracy'] ?? null,
                'speed' => $extras['speed'] ?? null,
                'heading' => $extras['heading'] ?? null,
                'recorded_at' => $extras['timestamp'] ?? (int) (microtime(true) * 1000),
                'created_at' => now(),
            ]);
        }

        $this->recordEvent($session, $eventType ?? 'position_updated', $latitude, $longitude, [
            'distance_m' => $routeDistance,
            'eta_seconds' => $eta,
            'proximity' => $proximity,
            'off_route' => (bool) ($extras['off_route'] ?? false),
        ]);

        if ($session->wasChanged('status') && $session->status === VisitSession::STATUS_EN_ROUTE) {
            $this->recordEvent($session, 'route_calculated', $latitude, $longitude, [
                'distance_m' => $routeDistance,
                'eta_seconds' => $eta,
            ]);
        }

        if ($session->status === VisitSession::STATUS_NEAR_ARRIVAL && $session->wasChanged('status')) {
            $this->recordEvent($session, 'near_arrival', $latitude, $longitude, [
                'distance_m' => $routeDistance,
            ]);
        }

        if ($arrived) {
            $this->recordEvent($session, 'arrived', $latitude, $longitude, [
                'distance_m' => $routeDistance,
            ]);
        }

        return [
            'session' => $session->fresh(),
            'distance_m' => $routeDistance,
            'eta_seconds' => $eta,
            'near_arrival' => in_array($proximity, ['near', 'approaching', 'arrived'], true),
            'arrived' => $arrived || $session->status === VisitSession::STATUS_ARRIVED,
            'proximity' => $proximity,
        ];
    }

    public function markGpsDenied(VisitSession $session): VisitSession
    {
        $session->update(['status' => VisitSession::STATUS_GPS_DENIED]);
        $this->recordEvent($session, 'gps_denied');

        return $session->fresh();
    }

    public function markGpsAllowed(VisitSession $session, float $latitude, float $longitude, array $extras = []): array
    {
        $this->recordEvent($session, 'gps_allowed', $latitude, $longitude);

        return $this->updateLocation($session, $latitude, $longitude, $extras, 'position_updated');
    }

    public function markArrived(VisitSession $session, ?float $latitude = null, ?float $longitude = null): VisitSession
    {
        $started = $session->started_at ?? $session->created_at;
        $arrivedAt = now();

        $session->update([
            'status' => VisitSession::STATUS_ARRIVED,
            'arrived_at' => $arrivedAt,
            'last_lat' => $latitude ?? $session->last_lat,
            'last_lng' => $longitude ?? $session->last_lng,
            'distance_remaining_m' => 0,
            'eta_seconds' => 0,
            'duration_seconds' => $started ? $started->diffInSeconds($arrivedAt) : null,
        ]);

        $this->recordEvent($session, 'arrived', $latitude, $longitude);

        return $session->fresh();
    }

    public function recordSecondaryEvent(
        VisitSession $session,
        string $type,
        ?float $latitude = null,
        ?float $longitude = null,
        array $meta = [],
    ): VisitEvent {
        return $this->recordEvent($session, $type, $latitude, $longitude, $meta);
    }

    public function findByToken(string $token): ?VisitSession
    {
        return VisitSession::query()
            ->where('session_token', $token)
            ->with('company.settings')
            ->first();
    }

    /** @return 'en_route'|'approaching'|'near'|'arrived' */
    private function proximityZone(int $distanceMeters, int $arrivalRadius): string
    {
        if ($distanceMeters <= 30) {
            return 'arrived';
        }
        if ($distanceMeters <= max(100, $arrivalRadius)) {
            return 'near';
        }
        if ($distanceMeters <= 500) {
            return 'approaching';
        }

        return 'en_route';
    }

    private function recordEvent(
        VisitSession $session,
        string $type,
        ?float $latitude = null,
        ?float $longitude = null,
        array $meta = [],
    ): VisitEvent {
        return VisitEvent::create([
            'visit_session_id' => $session->id,
            'type' => $type,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'meta' => $meta ?: null,
            'created_at' => now(),
        ]);
    }

    private function detectDevice(Request $request): string
    {
        $ua = strtolower((string) $request->userAgent());

        if (str_contains($ua, 'mobile') || str_contains($ua, 'android') || str_contains($ua, 'iphone')) {
            return 'mobile';
        }

        return 'desktop';
    }
}
