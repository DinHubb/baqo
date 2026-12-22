<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Show the admin dashboard with real user statistics.
     */
    public function index(): Response
    {
        return Inertia::render('admin/Dashboard', [
            'stats' => [
                'users' => User::count(),
                'roles' => collect(Role::cases())
                    ->map(fn (Role $role): array => [
                        'name' => $role->value,
                        'count' => User::role($role->value)->count(),
                    ])
                    ->all(),
            ],
        ]);
    }
}
