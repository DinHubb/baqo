<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\CatalogService;
use App\Services\PrayerTimeService;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function __construct(
        private readonly CatalogService $catalog,
        private readonly PrayerTimeService $prayerTimes,
    ) {}

    /**
     * Show the order form.
     */
    public function create(): Response
    {
        return Inertia::render('site/order/Create', $this->orderProps());
    }

    /**
     * Show the confirmation page.
     */
    public function done(): Response
    {
        return Inertia::render('site/order/Done', $this->orderProps());
    }

    /**
     * @return array<string, mixed>
     */
    private function orderProps(): array
    {
        return [
            'catalog' => $this->catalog->all(),
            'janaza' => [
                'prayers' => $this->prayerTimes->upcoming(),
                'reserve' => config('janaza.reserve_minutes'),
            ],
        ];
    }
}
