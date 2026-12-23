<?php

namespace App\Http\Controllers\Crm;

use App\Enums\ApplicationSource;
use App\Enums\ApplicationStatus;
use App\Filters\ApplicationFilter;
use App\Http\Controllers\Controller;
use App\Http\Requests\Crm\ApplicationRequest;
use App\Http\Resources\ApplicationResource;
use App\Models\Application;
use App\Services\ApplicationService;
use App\Services\CatalogService;
use App\Services\PrayerTimeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ApplicationController extends Controller
{
    /**
     * Days ahead for which the form suggests the janaza time.
     */
    private const SUGGESTED_DAYS = 14;

    public function __construct(
        private readonly ApplicationService $applications,
        private readonly CatalogService $catalog,
        private readonly PrayerTimeService $prayerTimes,
    ) {}

    /**
     * List applications, newest first.
     */
    public function index(Request $request): Response
    {
        $statuses = array_column(ApplicationStatus::cases(), 'value');
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in([ApplicationFilter::ACTIVE, ...$statuses])],
        ]);
        $search = trim($filters['search'] ?? '');
        $status = $filters['status'] ?? null;

        $applications = Application::query()
            ->with(['package', 'mosque'])
            ->tap(new ApplicationFilter(search: $search, status: $status))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('crm/applications/Index', [
            'applications' => ApplicationResource::collection($applications),
            'filters' => ['search' => $search, 'status' => $status],
            'statuses' => $statuses,
        ]);
    }

    /**
     * Show the form for an application taken by phone.
     */
    public function create(): Response
    {
        return Inertia::render('crm/applications/Create', $this->formProps());
    }

    /**
     * Register an application taken by phone.
     */
    public function store(ApplicationRequest $request): RedirectResponse
    {
        $application = $this->applications->create(
            $request->applicationData(),
            $request->extraIds(),
            ApplicationSource::Phone,
            $request->user(),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Заявка :number создана.', ['number' => $application->number])]);

        return to_route('crm.applications.show', $application);
    }

    /**
     * Show one application with its history.
     */
    public function show(Request $request, Application $application): Response
    {
        $application->load([
            'package.includedExtras', 'extras', 'mosque', 'cemetery',
            'statusChanges' => fn ($query) => $query->orderBy('id'),
            'statusChanges.user',
        ]);

        return Inertia::render('crm/applications/Show', [
            'application' => ApplicationResource::make($application)->resolve($request),
            'includedExtras' => $application->package->includedExtras->map(fn ($extra): string => $extra->name['ru'])->all(),
            'can' => [
                'update' => $request->user()->can('update', $application),
                'cancel' => $request->user()->can('cancel', $application),
                'revert' => $request->user()->can('revert', $application),
            ],
        ]);
    }

    /**
     * Show the edit form.
     */
    public function edit(Request $request, Application $application): Response
    {
        $application->load('extras');

        return Inertia::render('crm/applications/Edit', [
            'application' => ApplicationResource::make($application)->resolve($request),
            ...$this->formProps($application),
        ]);
    }

    /**
     * Update the details.
     */
    public function update(ApplicationRequest $request, Application $application): RedirectResponse
    {
        $this->applications->update($application, $request->applicationData(), $request->extraIds());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Заявка сохранена.')]);

        return to_route('crm.applications.show', $application);
    }

    /**
     * @return array<string, mixed>
     */
    private function formProps(?Application $application = null): array
    {
        return [
            'catalog' => $this->catalog->forStaff($application),
            'prayerTimes' => $this->prayerTimes->days($this->prayerTimes->today(), self::SUGGESTED_DAYS),
        ];
    }
}
