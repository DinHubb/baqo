<?php

namespace App\Http\Controllers\Site;

use App\Enums\ApplicationSource;
use App\Http\Controllers\Controller;
use App\Http\Requests\Site\StoreOrderRequest;
use App\Http\Resources\PublicApplicationResource;
use App\Models\Application;
use App\Services\ApplicationService;
use App\Services\CatalogService;
use App\Services\PrayerTimeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    /**
     * Show the order form.
     */
    public function create(CatalogService $catalog, PrayerTimeService $prayerTimes): Response
    {
        return Inertia::render('site/order/Create', [
            'catalog' => $catalog->all(),
            'janaza' => [
                'prayers' => $prayerTimes->upcoming(),
                'reserve' => config('janaza.reserve_minutes'),
                'farewell_minutes_before' => config('janaza.farewell_minutes_before'),
            ],
        ]);
    }

    /**
     * Register an application from the site.
     */
    public function store(StoreOrderRequest $request, ApplicationService $applications, PrayerTimeService $prayerTimes): RedirectResponse
    {
        $application = $applications->create(
            $request->applicationData($prayerTimes),
            $request->extraIds(),
            ApplicationSource::Site,
        );

        return to_route(app()->getLocale() === 'tg' ? 'tg.order.done' : 'order.done', $application);
    }

    /**
     * Show the confirmation page.
     */
    public function done(Request $request, Application $application): Response
    {
        return Inertia::render('site/order/Done', [
            'application' => PublicApplicationResource::make($application)->resolve($request),
        ]);
    }
}
