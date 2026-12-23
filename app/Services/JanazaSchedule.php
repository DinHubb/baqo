<?php

namespace App\Services;

use App\Enums\JanazaPrayer;
use App\Models\Cemetery;
use App\Models\Mosque;
use Carbon\CarbonImmutable;

class JanazaSchedule
{
    public function __construct(private readonly PrayerTimeService $prayerTimes) {}

    /**
     * The janaza for a slot chosen on the site, or null when the slot has passed or the crew cannot make it.
     *
     * @return array{at: CarbonImmutable, prayer: JanazaPrayer}|null
     */
    public function find(string $slot, Mosque $mosque, Cemetery $cemetery, int $floor, bool $hasLift): ?array
    {
        $prayer = array_find($this->prayerTimes->upcoming(), fn (array $prayer): bool => $prayer['id'] === $slot);

        if ($prayer === null) {
            return null;
        }

        $at = CarbonImmutable::parse($prayer['at'])->utc()->addMinutes($mosque->janaza_offset_minutes);
        $earliest = CarbonImmutable::now()->addMinutes($this->reserveMinutes($cemetery, $floor, $hasLift));

        return $at->greaterThanOrEqualTo($earliest)
            ? ['at' => $at, 'prayer' => JanazaPrayer::from($prayer['prayer'])]
            : null;
    }

    private function reserveMinutes(Cemetery $cemetery, int $floor, bool $hasLift): int
    {
        $reserve = config('janaza.reserve_minutes');
        $needsExtra = ($floor >= $reserve['high_floor'] && ! $hasLift)
            || in_array($cemetery->zone, $reserve['remote_zones'], true);

        return $reserve['base'] + ($needsExtra ? $reserve['extra'] : 0);
    }
}
