<?php

namespace App\Enums;

enum Permission: string
{
    case ViewDashboard = 'view dashboard';
    case ViewApplications = 'view applications';
    case ViewDispatch = 'view dispatch';
    case ViewCargo200 = 'view cargo200';
    case ViewFeedback = 'view feedback';
    case ViewBrigades = 'view brigades';
    case ViewSuppliers = 'view suppliers';
    case ViewRent = 'view rent';
    case ViewSubscriptions = 'view subscriptions';
    case ViewPayments = 'view payments';
    case ViewReports = 'view reports';
    case ManageUsers = 'manage users';
    case ViewAudit = 'view audit';

    /**
     * All permission string values.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $permission): string => $permission->value, self::cases());
    }
}
