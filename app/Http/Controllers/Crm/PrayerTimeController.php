<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Crm\UpdatePrayerTimeRequest;
use App\Models\PrayerTime;
use App\Services\PrayerTimeService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PrayerTimeController extends Controller
{
    /**
     * Show the prayer times of one month.
     */
    public function index(Request $request, PrayerTimeService $prayerTimes): Response
    {
        $month = $request->validate(['month' => ['nullable', 'date_format:Y-m']])['month'] ?? null;
        $firstDay = $month !== null
            ? CarbonImmutable::parse("{$month}-01", config('janaza.timezone'))
            : $prayerTimes->today()->startOfMonth();

        return Inertia::render('crm/prayer-times/Index', [
            'month' => $firstDay->format('Y-m'),
            'previousMonth' => $firstDay->subMonth()->format('Y-m'),
            'nextMonth' => $firstDay->addMonth()->format('Y-m'),
            'today' => $prayerTimes->today()->format('Y-m-d'),
            'days' => $prayerTimes->days($firstDay, $firstDay->daysInMonth),
        ]);
    }

    /**
     * Set the times of one day by hand.
     */
    public function update(UpdatePrayerTimeRequest $request, string $date): RedirectResponse
    {
        $this->ensureRealDate($date);

        PrayerTime::query()->updateOrCreate(['date' => $date], $request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Время намазов сохранено.')]);

        return redirect()->back(fallback: route('crm.prayer-times.index'));
    }

    /**
     * Return one day to the calculated times.
     */
    public function destroy(string $date): RedirectResponse
    {
        $this->ensureRealDate($date);

        PrayerTime::query()->where('date', $date)->first()?->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Возвращено расчётное время.')]);

        return redirect()->back(fallback: route('crm.prayer-times.index'));
    }

    /**
     * The route only checks the shape, so `2027-02-31` still has to be refused.
     */
    private function ensureRealDate(string $date): void
    {
        [$year, $month, $day] = array_map(intval(...), explode('-', $date));

        abort_unless(checkdate($month, $day, $year), 404);
    }
}
