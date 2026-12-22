<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PageController extends Controller
{
    /**
     * Placeholder admin sections: key => [title, required permission].
     *
     * @var array<string, array{0: string, 1: Permission}>
     */
    private const SECTIONS = [
        'applications' => ['Заявки', Permission::ViewApplications],
        'dispatch' => ['Диспетчерская', Permission::ViewDispatch],
        'cargo200' => ['Груз 200', Permission::ViewCargo200],
        'feedback' => ['Обратная связь', Permission::ViewFeedback],
        'brigades' => ['Бригады и персонал', Permission::ViewBrigades],
        'suppliers' => ['Поставщики', Permission::ViewSuppliers],
        'rent' => ['Аренда', Permission::ViewRent],
        'subscriptions' => ['Подписки и фонд', Permission::ViewSubscriptions],
        'payments' => ['Оплата', Permission::ViewPayments],
        'reports' => ['Отчёты и KPI', Permission::ViewReports],
        'audit' => ['Журнал действий', Permission::ViewAudit],
    ];

    /**
     * Render a placeholder page for a not-yet-built module.
     */
    public function show(Request $request, string $section): Response
    {
        abort_unless(array_key_exists($section, self::SECTIONS), 404);

        [$title, $permission] = self::SECTIONS[$section];

        abort_unless($request->user()->can($permission->value), 403);

        return Inertia::render('admin/Placeholder', [
            'title' => $title,
        ]);
    }
}
