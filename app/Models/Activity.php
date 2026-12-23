<?php

namespace App\Models;

use Spatie\Activitylog\Models\Activity as BaseActivity;

/**
 * An audit log entry.
 */
class Activity extends BaseActivity
{
    /**
     * Snapshot the names, so entries stay readable after a user is renamed or deleted.
     */
    protected static function booted(): void
    {
        static::creating(function (self $activity): void {
            $activity->properties = collect($activity->properties)->merge([
                'causer_name' => $activity->causer?->getAttribute('name'),
                'subject_name' => $activity->subject?->getAttribute('name'),
            ]);
        });
    }
}
