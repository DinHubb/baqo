<?php

namespace App\Filters;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use Illuminate\Database\Eloquent\Builder;

class ApplicationFilter
{
    /**
     * Every application still in work, as opposed to a single status.
     */
    public const ACTIVE = 'active';

    public function __construct(
        private readonly string $search = '',
        private readonly ?string $status = null,
    ) {}

    /**
     * Apply the filter to an application query: `Application::query()->tap(new ApplicationFilter(...))`.
     *
     * @param  Builder<Application>  $query
     */
    public function __invoke(Builder $query): void
    {
        $query
            ->when($this->status === self::ACTIVE, fn (Builder $query) => $query
                ->whereNotIn('status', [ApplicationStatus::Completed, ApplicationStatus::Cancelled]))
            ->when($this->status !== null && $this->status !== self::ACTIVE, fn (Builder $query) => $query
                ->where('status', $this->status))
            ->when($this->search !== '', fn (Builder $query) => $query
                ->where(fn (Builder $query) => $this->search($query)));
    }

    /**
     * @param  Builder<Application>  $query
     */
    private function search(Builder $query): void
    {
        $query->where('contact_name', 'like', "%{$this->search}%")
            ->orWhere('deceased_name', 'like', "%{$this->search}%");

        // The letter may be typed in Latin or Cyrillic, or left out.
        if (preg_match('/^(?:[AА]-?)?(\d{4,9})$/iu', $this->search, $matches)) {
            $query->orWhere('id', (int) $matches[1] - 1000);
        }

        // Phones are stored as typed, so both sides are compared without separators.
        if (preg_match('/^[\d\s()+-]+$/', $this->search)) {
            $digits = preg_replace('/\D/', '', $this->search);

            if (strlen($digits) >= 3) {
                $query->orWhereRaw(
                    "replace(replace(replace(replace(contact_phone, ' ', ''), '-', ''), '(', ''), ')', '') like ?",
                    ["%{$digits}%"],
                );
            }
        }
    }
}
