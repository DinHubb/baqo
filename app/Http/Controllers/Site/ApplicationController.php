<?php

namespace App\Http\Controllers\Site;

use App\Enums\ApplicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\PublicApplicationResource;
use App\Http\Resources\SharedApplicationResource;
use App\Models\Application;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ApplicationController extends Controller
{
    /**
     * Show the stages to the family.
     */
    public function status(Request $request, Application $application): Response
    {
        return Inertia::render('site/Status', [
            'application' => PublicApplicationResource::make($application)->resolve($request),
        ]);
    }

    /**
     * Show the time and place to relatives; a cancelled janaza must not invite anyone.
     */
    public function share(Request $request, Application $application): Response
    {
        abort_if($application->status === ApplicationStatus::Cancelled, 404);

        return Inertia::render('site/Share', [
            'application' => SharedApplicationResource::make($application)->resolve($request),
        ]);
    }
}
