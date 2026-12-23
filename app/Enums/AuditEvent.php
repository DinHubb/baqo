<?php

namespace App\Enums;

enum AuditEvent: string
{
    case Created = 'created';
    case Updated = 'updated';
    case Deleted = 'deleted';
    case RoleChanged = 'role_changed';
    case PasswordChanged = 'password_changed';
    case StatusChanged = 'status_changed';

    /**
     * All event string values.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $event): string => $event->value, self::cases());
    }
}
