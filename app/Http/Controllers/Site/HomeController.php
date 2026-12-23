<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\CatalogService;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /**
     * Show the landing page with the package prices.
     */
    public function index(CatalogService $catalog): Response
    {
        return Inertia::render('site/Home', [
            'packages' => $catalog->packages(),
        ]);
    }
}
