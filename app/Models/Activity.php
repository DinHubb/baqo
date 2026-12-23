<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Activity as BaseActivity;

/**
 * An audit log entry.
 */
class Activity extends BaseActivity
{
    /**
     * Snapshot the names, so entries stay readable after the record is renamed or deleted.
     */
    protected static function booted(): void
    {
        static::creating(function (self $activity): void {
            $activity->properties = collect($activity->properties)->merge([
                'causer_name' => self::label($activity->causer),
                'subject_name' => self::label($activity->subject),
            ]);
        });
    }

    private static function label(?Model $model): ?string
    {
        return match (true) {
            $model instanceof Application => "Заявка {$model->number}",
            $model instanceof PrayerTime => "Намазы {$model->date}",
            default => $model?->getAttribute('name'),
        };
    }
}
