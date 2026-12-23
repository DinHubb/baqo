<?php

namespace App\Services;

use App\Models\PrayerTime;
use Carbon\CarbonImmutable;

class PrayerTimeService
{
    public function __construct(private readonly PrayerTimeCalculator $calculator) {}

    /**
     * Times for consecutive days: set by hand where they exist, calculated otherwise.
     *
     * @return array<int, array{date: string, zuhr: string, asr: string, calculated: array{zuhr: string, asr: string}, is_custom: bool}>
     */
    public function days(CarbonImmutable $from, int $count): array
    {
        $dates = array_map(fn (int $offset): string => $from->addDays($offset)->format('Y-m-d'), range(0, $count - 1));
        $custom = PrayerTime::query()->whereIn('date', $dates)->get()->keyBy('date');

        return array_map(function (string $date) use ($custom): array {
            $calculated = $this->calculator->calculate($this->localDay($date));
            $day = $custom->get($date);

            return [
                'date' => $date,
                'zuhr' => $day->zuhr ?? $calculated['zuhr'],
                'asr' => $day->asr ?? $calculated['asr'],
                'calculated' => $calculated,
                'is_custom' => $day !== null,
            ];
        }, $dates);
    }

    /**
     * Prayers of today and tomorrow that a janaza can follow, as exact moments.
     *
     * @return array<int, array{id: string, day: string, prayer: string, at: string}>
     */
    public function upcoming(): array
    {
        $prayers = [];

        foreach ($this->days($this->today(), 2) as $index => $day) {
            foreach (['zuhr', 'asr'] as $prayer) {
                $prayers[] = [
                    'id' => "{$day['date']}-{$prayer}",
                    'day' => $index === 0 ? 'today' : 'tomorrow',
                    'prayer' => $prayer,
                    'at' => $this->localDay($day['date'])->setTimeFromTimeString($day[$prayer])->toIso8601String(),
                ];
            }
        }

        return $prayers;
    }

    public function today(): CarbonImmutable
    {
        return CarbonImmutable::now(config('janaza.timezone'))->startOfDay();
    }

    private function localDay(string $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date, config('janaza.timezone'));
    }
}
