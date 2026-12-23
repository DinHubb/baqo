<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Moderator = 'moderator';
    case Operator = 'operator';

    /**
     * All role string values.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $role): string => $role->value, self::cases());
    }

    /**
     * Permissions granted to this role.
     *
     * @return array<int, Permission>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Admin => Permission::cases(),
            self::Moderator => array_filter(
                Permission::cases(),
                fn (Permission $permission): bool => ! in_array($permission, [
                    Permission::ManagePrayerTimes,
                    Permission::ManageUsers,
                    Permission::ViewAudit,
                ], true),
            ),
            self::Operator => [
                Permission::ViewDashboard,
                Permission::ViewApplications,
                Permission::ManageApplications,
                Permission::ViewDispatch,
                Permission::ViewFeedback,
            ],
        };
    }

    /**
     * Permission string values for this role.
     *
     * @return array<int, string>
     */
    public function permissionValues(): array
    {
        return array_map(fn (Permission $permission): string => $permission->value, $this->permissions());
    }
}
