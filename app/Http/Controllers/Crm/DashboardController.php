<?php

namespace App\Http\Controllers\Crm;

use App\Enums\ApplicationStatus;
use App\Enums\Permission;
use App\Enums\Role;
use App\Filters\ApplicationFilter;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Callback;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Show the admin dashboard. The work counters match the lists they link to.
     */
    public function index(Request $request): Response
    {
        return Inertia::render('crm/Dashboard', [
            'stats' => [
                'applications' => $request->user()->can('viewAny', Application::class) ? [
                    'new' => Application::query()->tap(new ApplicationFilter(status: ApplicationStatus::New->value))->count(),
                    'active' => Application::query()->tap(new ApplicationFilter(status: ApplicationFilter::ACTIVE))->count(),
                ] : null,
                'callbacks' => $request->user()->can(Permission::ViewFeedback->value) ? Callback::query()->waiting()->count() : null,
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
