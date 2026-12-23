<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A day whose prayer times were set by hand instead of calculated.
 *
 * @property int $id
 * @property string $date Local date, `Y-m-d`
 * @property string $zuhr Local time, `H:i`
 * @property string $asr Local time, `H:i`
 */
#[Fillable(['date', 'zuhr', 'asr'])]
class PrayerTime extends Model
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['zuhr', 'asr'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}
