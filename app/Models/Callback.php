<?php

namespace App\Models;

use App\Enums\CallbackTopic;
use Carbon\CarbonImmutable;
use Database\Factories\CallbackFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A visitor's request to be called back.
 *
 * @property int $id
 * @property CallbackTopic $topic
 * @property string|null $name
 * @property string $phone
 * @property string $locale Site language, so staff know which one to speak
 * @property CarbonImmutable|null $handled_at
 * @property int|null $handled_by_id
 * @property CarbonImmutable|null $created_at
 * @property-read User|null $handledBy
 */
#[Fillable(['topic', 'name', 'phone', 'locale'])]
class Callback extends Model
{
    /** @use HasFactory<CallbackFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<User, $this>
     */
    public function handledBy(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Requests nobody has answered yet.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function waiting(Builder $query): void
    {
        $query->whereNull('handled_at');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'topic' => CallbackTopic::class,
            'handled_at' => 'datetime',
        ];
    }
}
