<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\CatalogService;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function __construct(private readonly CatalogService $catalog) {}

    /**
     * Show the order form.
     */
    public function create(): Response
    {
        return Inertia::render('site/order/Create', [
            'catalog' => $this->catalog->all(),
        ]);
    }

    /**
     * Show the confirmation page.
     */
    public function done(): Response
    {
        return Inertia::render('site/order/Done', [
            'catalog' => $this->catalog->all(),
        ]);
    }
}
