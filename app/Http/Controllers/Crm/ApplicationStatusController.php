<?php

namespace App\Http\Controllers\Crm;

use App\Enums\ApplicationStatus;
use App\Exceptions\InvalidStatusChange;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Services\ApplicationService;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ApplicationStatusController extends Controller
{
    public function __construct(private readonly ApplicationService $applications) {}

    /**
     * Move the application to the next stage or cancel it.
     */
    public function update(Request $request, Application $application): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(ApplicationStatus::class)],
            'cancel_reason' => ['nullable', Rule::requiredIf($request->input('status') === ApplicationStatus::Cancelled->value), 'string', 'max:255'],
        ], [
            'cancel_reason.required' => 'Укажите причину отмены.',
            'cancel_reason.max' => 'Слишком длинный текст, максимум :max символов.',
        ]);
        $status = ApplicationStatus::from($data['status']);

        // A colleague may have finished the application meanwhile: that deserves an explanation, not a 403.
        if ($application->status->isFinal()) {
            return $this->alreadyChanged($application);
        }

        Gate::authorize($status === ApplicationStatus::Cancelled ? 'cancel' : 'update', $application);

        return $this->change($application, fn () => $this->applications->changeStatus(
            $application, $status, $request->user(), $data['cancel_reason'] ?? null,
        ));
    }

    /**
     * Roll a mistaken move back to the given stage.
     */
    public function destroy(Request $request, Application $application): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(ApplicationStatus::class)]]);

        return $this->change($application, fn () => $this->applications->revertStatus(
            $application, ApplicationStatus::from($data['status']), $request->user(),
        ));
    }

    /**
     * @param  Closure(): Application  $change
     */
    private function change(Application $application, Closure $change): RedirectResponse
    {
        try {
            $change();
        } catch (InvalidStatusChange) {
            return $this->alreadyChanged($application);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Статус изменён.')]);

        return to_route('crm.applications.show', $application);
    }

    private function alreadyChanged(Application $application): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'error', 'message' => __('Статус уже изменил кто-то другой. Проверьте заявку.')]);

        return to_route('crm.applications.show', $application);
    }
}
