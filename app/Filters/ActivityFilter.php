<?php

namespace App\Filters;

use App\Models\Activity;
use Illuminate\Database\Eloquent\Builder;

class ActivityFilter
{
    public function __construct(
        private readonly ?string $event = null,
        private readonly ?int $causerId = null,
    ) {}

    /**
     * Apply the filter to an audit log query: `Activity::query()->tap(new ActivityFilter(...))`.
     *
     * @param  Builder<Activity>  $query
     */
    public function __invoke(Builder $query): void
    {
        $query
            ->when($this->event !== null, fn (Builder $query) => $query->where('event', $this->event))
            ->when($this->causerId !== null, fn (Builder $query) => $query->where('causer_id', $this->causerId));
    }
}
