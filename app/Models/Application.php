<?php

namespace App\Models;

use App\Enums\AgeGroup;
use App\Enums\ApplicationSource;
use App\Enums\ApplicationStatus;
use App\Enums\Gender;
use App\Enums\JanazaPrayer;
use App\Enums\PickupLocation;
use Carbon\CarbonImmutable;
use Database\Factories\ApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * A family's request for a funeral. Status, prices and origin are set only by ApplicationService.
 *
 * @property int $id
 * @property string $public_id Link for the family
 * @property string $share_id Link for relatives
 * @property ApplicationStatus $status
 * @property ApplicationSource $source
 * @property int|null $created_by_id
 * @property string|null $deceased_name
 * @property Gender $gender
 * @property AgeGroup $age_group
 * @property CarbonImmutable|null $died_on
 * @property string|null $died_at_time
 * @property PickupLocation $pickup_location
 * @property string|null $address
 * @property float|null $latitude
 * @property float|null $longitude
 * @property int|null $floor
 * @property bool $has_lift
 * @property CarbonImmutable|null $janaza_at
 * @property JanazaPrayer|null $janaza_prayer
 * @property int|null $mosque_id
 * @property int|null $cemetery_id
 * @property bool $has_plot
 * @property int $package_id
 * @property int $package_price
 * @property int $total
 * @property string|null $wishes
 * @property string $contact_name
 * @property string $contact_phone
 * @property string|null $contact_relation
 * @property string|null $cancel_reason
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read string $number
 * @property-read Package $package
 * @property-read Mosque|null $mosque
 * @property-read Cemetery|null $cemetery
 */
#[Fillable([
    'deceased_name', 'gender', 'age_group', 'died_on', 'died_at_time',
    'pickup_location', 'address', 'latitude', 'longitude', 'floor', 'has_lift',
    'janaza_at', 'janaza_prayer', 'mosque_id', 'cemetery_id', 'has_plot',
    'package_id', 'wishes', 'contact_name', 'contact_phone', 'contact_relation',
])]
class Application extends Model
{
    /** @use HasFactory<ApplicationFactory> */
    use HasFactory, LogsActivity;

    /**
     * Public links use random ids: they reveal the address, so they must not be guessable.
     */
    protected static function booted(): void
    {
        static::creating(function (self $application): void {
            $application->public_id ??= Str::random(16);
            $application->share_id ??= Str::random(16);
        });
    }

    /**
     * @return BelongsTo<Package, $this>
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    /**
     * Paid extras with the price agreed for this application.
     *
     * @return BelongsToMany<Extra, $this>
     */
    public function extras(): BelongsToMany
    {
        return $this->belongsToMany(Extra::class)->withPivot('price');
    }

    /**
     * @return BelongsTo<Mosque, $this>
     */
    public function mosque(): BelongsTo
    {
        return $this->belongsTo(Mosque::class);
    }

    /**
     * @return BelongsTo<Cemetery, $this>
     */
    public function cemetery(): BelongsTo
    {
        return $this->belongsTo(Cemetery::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<ApplicationStatusChange, $this>
     */
    public function statusChanges(): HasMany
    {
        return $this->hasMany(ApplicationStatusChange::class);
    }

    public function farewellAt(): ?CarbonImmutable
    {
        return $this->janaza_at?->subMinutes(config('janaza.farewell_minutes_before'));
    }

    /**
     * Whether the family gets this service, bought separately or included in the package.
     */
    public function hasExtra(string $slug): bool
    {
        return $this->extras->contains('slug', $slug)
            || $this->package->includedExtras->contains('slug', $slug);
    }

    /**
     * Status changes are logged by ApplicationService.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'contact_name', 'contact_phone', 'contact_relation',
                'deceased_name', 'gender', 'age_group', 'died_on', 'died_at_time',
                'pickup_location', 'address', 'floor', 'has_lift',
                'janaza_at', 'janaza_prayer', 'mosque_name', 'cemetery_name', 'has_plot',
                'package_name', 'total', 'wishes',
            ])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * The number staff and families use, e.g. `A-1001`.
     *
     * @return Attribute<non-falsy-string&uppercase-string, never>
     */
    protected function number(): Attribute
    {
        return Attribute::get(fn (): string => 'A-'.(1000 + $this->id));
    }

    /**
     * Readable names for the audit log instead of bare ids.
     *
     * @return Attribute<string|null, never>
     */
    protected function packageName(): Attribute
    {
        return Attribute::get(fn (): ?string => Package::query()->find($this->package_id)?->name['ru']);
    }

    /**
     * @return Attribute<string|null, never>
     */
    protected function mosqueName(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->mosque?->name['ru']);
    }

    /**
     * @return Attribute<string|null, never>
     */
    protected function cemeteryName(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->cemetery?->name['ru']);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'source' => ApplicationSource::class,
            'gender' => Gender::class,
            'age_group' => AgeGroup::class,
            'died_on' => 'date',
            'pickup_location' => PickupLocation::class,
            'latitude' => 'float',
            'longitude' => 'float',
            'has_lift' => 'boolean',
            'janaza_at' => 'datetime',
            'janaza_prayer' => JanazaPrayer::class,
            'has_plot' => 'boolean',
        ];
    }
}
