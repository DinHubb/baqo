<?php

namespace App\Filters;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class UserFilter
{
    public function __construct(private readonly string $search = '') {}

    /**
     * Apply the filter to a user query: `User::query()->tap(new UserFilter(...))`.
     *
     * @param  Builder<User>  $query
     */
    public function __invoke(Builder $query): void
    {
        $query->when($this->search !== '', function (Builder $query): void {
            $query->where(function (Builder $query): void {
                $query->where('name', 'like', "%{$this->search}%")
                    ->orWhere('email', 'like', "%{$this->search}%");
            });
        });
    }
}
