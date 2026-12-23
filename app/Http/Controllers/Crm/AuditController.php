<?php

namespace App\Http\Controllers\Crm;

use App\Enums\AuditEvent;
use App\Filters\ActivityFilter;
use App\Http\Controllers\Controller;
use App\Http\Resources\ActivityResource;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AuditController extends Controller
{
    /**
     * List audit log entries, newest first.
     */
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'event' => ['nullable', Rule::enum(AuditEvent::class)],
            'causer' => ['nullable', 'integer'],
        ]);
        $event = $filters['event'] ?? null;
        $causerId = isset($filters['causer']) ? (int) $filters['causer'] : null;

        $activities = Activity::query()
            ->tap(new ActivityFilter(event: $event, causerId: $causerId))
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        return Inertia::render('crm/audit/Index', [
            'activities' => ActivityResource::collection($activities),
            'filters' => ['event' => $event, 'causer' => $causerId],
            'events' => AuditEvent::values(),
            'causers' => User::query()->orderBy('name')->get(['id', 'name'])
                ->map(fn (User $user): array => ['id' => $user->id, 'name' => $user->name]),
        ]);
    }
}
