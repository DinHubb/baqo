<?php

namespace App\Enums;

/**
 * Stages in the order the family sees them; `New` waits for the coordinator's call.
 */
enum ApplicationStatus: string
{
    case New = 'new';
    case Accepted = 'accepted';
    case GravePreparation = 'grave_preparation';
    case WashersOnSite = 'washers_on_site';
    case Farewell = 'farewell';
    case AtMosque = 'at_mosque';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    /**
     * Stages shown to the family, from the coordinator's call to the burial.
     *
     * @return array<int, self>
     */
    public static function stages(): array
    {
        return [self::Accepted, self::GravePreparation, self::WashersOnSite, self::Farewell, self::AtMosque, self::Completed];
    }

    /**
     * The following stage, or null when the application is finished.
     */
    public function next(): ?self
    {
        return match ($this) {
            self::New => self::Accepted,
            self::Accepted => self::GravePreparation,
            self::GravePreparation => self::WashersOnSite,
            self::WashersOnSite => self::Farewell,
            self::Farewell => self::AtMosque,
            self::AtMosque => self::Completed,
            self::Completed, self::Cancelled => null,
        };
    }

    /**
     * The stage a mistaken move is rolled back to; a cancellation cannot be undone.
     */
    public function previous(): ?self
    {
        return array_find(self::cases(), fn (self $status): bool => $status->next() === $this);
    }

    /**
     * Completed and cancelled applications can no longer change.
     */
    public function isFinal(): bool
    {
        return $this->next() === null;
    }

    /**
     * Stages go one by one; cancelling is possible until the application is finished.
     */
    public function canChangeTo(self $status): bool
    {
        return ! $this->isFinal() && ($status === self::Cancelled || $status === $this->next());
    }
}
