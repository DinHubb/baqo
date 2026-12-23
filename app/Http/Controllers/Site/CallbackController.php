<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\StoreCallbackRequest;
use App\Models\Callback;
use Illuminate\Http\RedirectResponse;

class CallbackController extends Controller
{
    /**
     * Save a request to be called back.
     */
    public function store(StoreCallbackRequest $request): RedirectResponse
    {
        Callback::query()->create([...$request->validated(), 'locale' => app()->getLocale()]);

        return back();
    }
}
