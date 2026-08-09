<?php

namespace App\Services;

class GeoService
{
    /** Average urban driving speed in m/s (~30 km/h). */
    public const AVERAGE_SPEED_MPS = 8.333;

    public function distanceMeters(float $lat1, float $lng1, float $lat2, float $lng2): int
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return (int) round($earthRadius * $c);
    }

    public function etaSeconds(int $distanceMeters, float $speedMps = self::AVERAGE_SPEED_MPS): int
    {
        if ($distanceMeters <= 0) {
            return 0;
        }

        return (int) max(60, round($distanceMeters / $speedMps));
    }

    public function isWithinRadius(int $distanceMeters, int $radiusMeters): bool
    {
        return $distanceMeters <= $radiusMeters;
    }
}
