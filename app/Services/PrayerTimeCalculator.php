<?php

namespace App\Services;

use Carbon\CarbonImmutable;

/**
 * Prayer times from the position of the sun, accurate to a couple of minutes.
 */
class PrayerTimeCalculator
{
    private const float EARTH_TILT = 23.439;

    /**
     * @param  CarbonImmutable  $day  Any moment of the local day
     * @return array{zuhr: string, asr: string} Local times, `H:i`
     */
    public function calculate(CarbonImmutable $day): array
    {
        $midnight = $day->startOfDay();
        $utcOffset = $midnight->utcOffset() / 60;
        $latitude = deg2rad(config('janaza.latitude'));
        $noon = 12 + $utcOffset - config('janaza.longitude') / 15;

        $zuhr = $noon - $this->sunAt($midnight, $noon)['equation'];

        ['declination' => $declination, 'equation' => $equation] = $this->sunAt($midnight, $noon + 4);
        $altitude = atan(1 / (config('janaza.asr_shadow_factor') + tan(abs($latitude - $declination))));
        $hourAngle = acos((sin($altitude) - sin($latitude) * sin($declination)) / (cos($latitude) * cos($declination)));
        $asr = $noon - $equation + rad2deg($hourAngle) / 15;

        return [
            'zuhr' => $this->format($midnight, $zuhr),
            'asr' => $this->format($midnight, $asr),
        ];
    }

    /**
     * Declination in radians and the equation of time in hours.
     *
     * @return array{declination: float, equation: float}
     */
    private function sunAt(CarbonImmutable $midnight, float $hour): array
    {
        $daysSinceJ2000 = ($midnight->getTimestamp() + $hour * 3600) / 86400 - 10957.5;

        $anomaly = deg2rad(357.529 + 0.98560028 * $daysSinceJ2000);
        $meanLongitude = fmod(280.459 + 0.98564736 * $daysSinceJ2000, 360);
        $longitude = deg2rad($meanLongitude + 1.915 * sin($anomaly) + 0.020 * sin(2 * $anomaly));
        $tilt = deg2rad(self::EARTH_TILT);

        $rightAscension = rad2deg(atan2(cos($tilt) * sin($longitude), cos($longitude)));
        $difference = fmod($meanLongitude - $rightAscension + 540, 360) - 180;

        return [
            'declination' => asin(sin($tilt) * sin($longitude)),
            'equation' => $difference / 15,
        ];
    }

    private function format(CarbonImmutable $midnight, float $hours): string
    {
        return $midnight->addMinutes((int) round($hours * 60))->format('H:i');
    }
}
