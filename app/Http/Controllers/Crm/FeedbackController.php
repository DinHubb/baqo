<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Http\Resources\CallbackResource;
use App\Models\Callback;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FeedbackController extends Controller
{
    /**
     * List callback requests: those still waiting, longest wait first, or all of them, newest first.
     */
    public function index(Request $request): Response|RedirectResponse
    {
        $showAll = $request->boolean('all');

        $callbacks = Callback::query()
            ->with('handledBy')
            ->unless($showAll, fn ($query) => $query->waiting())
            ->orderBy('id', $showAll ? 'desc' : 'asc')
            ->paginate(20)
            ->withQueryString();

        // Answering the last request on a page leaves it empty, so step back to the last real one.
        if ($callbacks->currentPage() > $callbacks->lastPage()) {
            return redirect($callbacks->url($callbacks->lastPage()));
        }

        return Inertia::render('crm/feedback/Index', [
            'callbacks' => CallbackResource::collection($callbacks),
            'filters' => ['all' => $showAll],
        ]);
    }

    /**
     * Mark a request as answered, or return it to the queue.
     */
    public function update(Request $request, Callback $callback): RedirectResponse
    {
        $isHandled = $request->validate(['handled' => ['required', 'boolean']])['handled'];

        // The condition is part of the query, so a colleague's earlier mark is not overwritten.
        $changed = Callback::query()
            ->whereKey($callback->id)
            ->when($isHandled, fn ($query) => $query->waiting(), fn ($query) => $query->whereNotNull('handled_at'))
            ->update([
                'handled_at' => $isHandled ? now() : null,
                'handled_by_id' => $isHandled ? $request->user()->id : null,
            ]);

        Inertia::flash('toast', $changed > 0
            ? ['type' => 'success', 'message' => $isHandled ? __('Обращение обработано.') : __('Обращение снова ждёт звонка.')]
            : ['type' => 'error', 'message' => __('Обращение уже изменил кто-то другой.')]);

        return redirect()->back(fallback: route('crm.feedback.index'));
    }
}
