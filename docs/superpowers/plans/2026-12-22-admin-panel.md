# Админка CRM: каркас + Юзеры + роли/права — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Собрать каркас админ-зоны `/admin` с навигацией по всем модулям CRM, ролями и правами (spatie), рабочим модулем Юзеры, Дашбордом со статистикой и разделом Профиль; остальные модули — заглушки.

**Architecture:** Бэкенд — Laravel-контроллеры рендерят Inertia-страницы; доступ к роутам закрыт правами через middleware `can:`. Роли/права — spatie/laravel-permission, стартовая матрица задаётся сидерами. Фронтенд — отдельный `AdminLayout` + `AdminSidebar`, навигация декларативна и фильтруется по правам через composables `useAuth`/`useAdminNav`. Строго существующие UI-компоненты.

**Tech Stack:** Laravel 13.46, PHP 8.4, spatie/laravel-permission ^8.6, Inertia v3, Vue 3, reka-ui UI-кит, Tailwind v4, lucide, vue-sonner, Wayfinder, Pest.

**Spec:** `docs/superpowers/specs/2026-12-22-admin-panel-design.md`

## Global Constraints

- Строго UI-компоненты из `resources/js/components/ui/*`; таблицы — семантический `<table>` + Tailwind (ui-таблицы в ките нет).
- Новая зависимость только `spatie/laravel-permission` (согласовано); больше никаких.
- Файлы создавать через `php artisan make:*` с `--no-interaction`.
- PHP: конструктор-промоушн, типы на всех параметрах/возвратах, фигурные скобки всегда, PHPDoc-блоки, Enum-ключи в TitleCase.
- После изменения PHP — `vendor/bin/pint --dirty --format agent`.
- После правок роутов/контроллеров — `php artisan wayfinder:generate`.
- Роуты — через Wayfinder-хелперы и `route()`, без хардкода URL.
- Имена прав = значения enum `App\Enums\Permission` (строки вида `view dashboard`); фронт и бэк ссылаются на одни и те же строки.
- Админка на русском (локализация `tg` — вне объёма).
- **Коммиты — только по явной просьбе пользователя (правило проекта).** Шаги «Commit» в задачах выполняются по согласованию; на исполнении спросить один раз (по задаче или в конце).

## Review Focus

- **Удаление себя** в Юзерах → запрещено (нельзя удалить собственный аккаунт). Тест в Task 4.
- **Смена собственной роли** → запрещено (защита от самоблокировки/потери прав). Тест в Task 4.
- **Авторизованный без прав админки** (роль не назначена) заходит на `/admin/*` → 403, не 500. Тест в Task 3.
- **Невалидная роль** в форме юзера → валидация отклоняет (Rule::enum). Тест в Task 4.
- **Неизвестный `section`** у заглушки → 404; раздел без нужного права → 403. Тест в Task 3.

---

### Task 1: Фундамент ролей и прав (spatie, enums, User, сидеры)

**Files:**
- Modify: `composer.json` (require spatie/laravel-permission)
- Create (publish): `database/migrations/*_create_permission_tables.php`, `config/permission.php`
- Create: `app/Enums/Role.php`, `app/Enums/Permission.php`
- Modify: `app/Models/User.php` (трейт `HasRoles`)
- Create: `database/seeders/RolePermissionSeeder.php`, `database/seeders/AdminUserSeeder.php`
- Modify: `database/seeders/DatabaseSeeder.php` (вызвать новые сидеры), `database/factories/UserFactory.php` (состояние `withRole`)
- Test: `tests/Feature/Admin/RolePermissionSeederTest.php`

**Interfaces:**
- Produces:
  - `App\Enums\Role: string { Admin='admin', Moderator='moderator', Operator='operator' }`
  - `App\Enums\Permission: string` со значениями: `ViewDashboard='view dashboard'`, `ViewApplications='view applications'`, `ViewDispatch='view dispatch'`, `ViewCargo200='view cargo200'`, `ViewFeedback='view feedback'`, `ViewBrigades='view brigades'`, `ViewSuppliers='view suppliers'`, `ViewRent='view rent'`, `ViewSubscriptions='view subscriptions'`, `ViewPayments='view payments'`, `ViewReports='view reports'`, `ManageUsers='manage users'`, `ViewAudit='view audit'`.
  - `Role::permissions(): array<Permission>` — матрица: Admin → все; Moderator → все `View*` кроме `ManageUsers`, `ViewAudit`; Operator → `ViewDashboard, ViewApplications, ViewDispatch, ViewFeedback`.
  - `User` с `HasRoles`; `UserFactory::withRole(Role $role): static`.

- [ ] **Step 1: Установить пакет и опубликовать ресурсы**

```bash
composer require spatie/laravel-permission
php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider" --no-interaction
php artisan migrate --no-interaction
```
Expected: миграция `create_permission_tables` применена; `config/permission.php` создан.

- [ ] **Step 2: Написать падающий тест сидера**

`tests/Feature/Admin/RolePermissionSeederTest.php`:
```php
it('seeds roles with the expected permissions', function () {
    $this->seed(Database\Seeders\RolePermissionSeeder::class);

    expect(Spatie\Permission\Models\Role::count())->toBe(3);
    $operator = Spatie\Permission\Models\Role::findByName(App\Enums\Role::Operator->value);
    expect($operator->hasPermissionTo(App\Enums\Permission::ViewDashboard->value))->toBeTrue();
    expect($operator->hasPermissionTo(App\Enums\Permission::ManageUsers->value))->toBeFalse();
    $admin = Spatie\Permission\Models\Role::findByName(App\Enums\Role::Admin->value);
    expect($admin->permissions()->count())->toBe(count(App\Enums\Permission::cases()));
});
```

- [ ] **Step 3: Запустить тест — убедиться, что падает**

Run: `php artisan test --filter=RolePermissionSeederTest`
Expected: FAIL (нет enum/сидера).

- [ ] **Step 4: Реализовать enums, трейт, фабрику, сидеры**

- `app/Enums/Role.php` и `app/Enums/Permission.php` — backed string enum со значениями выше; в `Role` метод `permissions(): array` по матрице.
- `User`: добавить `use Spatie\Permission\Traits\HasRoles;` в список трейтов.
- `UserFactory::withRole(Role $role)`: `afterCreating(fn (User $u) => $u->assignRole($role->value))`.
- `RolePermissionSeeder@run`: создать все `Permission::cases()` (`Permission::findOrCreate`), затем 3 роли и `syncPermissions(Role::permissions())`.
- `AdminUserSeeder@run`: создать по одному пользователю на роль (`admin@baqo.test` и т.д., пароль `password`) и `assignRole`.
- `DatabaseSeeder@run`: вызвать `RolePermissionSeeder`, затем `AdminUserSeeder`.

- [ ] **Step 5: Прогнать тест — зелёный**

Run: `php artisan test --filter=RolePermissionSeederTest`
Expected: PASS. Затем `vendor/bin/pint --dirty --format agent`.

- [ ] **Step 6: Commit (по согласованию)**

```bash
git add -A && git commit -m "feat(admin): roles & permissions foundation (spatie)"
```

---

### Task 2: Shared Inertia props + composable useAuth

**Files:**
- Modify: `app/Http/Middleware/HandleInertiaRequests.php`
- Modify: `resources/js/types/auth.ts`
- Create: `resources/js/composables/useAuth.ts`
- Test: `tests/Feature/Admin/SharedAuthPropsTest.php`

**Interfaces:**
- Consumes: `User` с `HasRoles` (Task 1).
- Produces:
  - Shared prop `auth.user.roles: string[]`, `auth.user.permissions: string[]`.
  - `useAuth()` → `{ user, roles, permissions, hasRole(name), hasAnyRole(names), can(permission), isAdmin }` (всё `ComputedRef`/функции, читает `usePage().props.auth`).

- [ ] **Step 1: Падающий тест на shared props**

`tests/Feature/Admin/SharedAuthPropsTest.php`:
```php
it('shares roles and permissions for the authenticated user', function () {
    $this->seed(Database\Seeders\RolePermissionSeeder::class);
    $user = App\Models\User::factory()->create();
    $user->assignRole(App\Enums\Role::Operator->value);

    $this->actingAs($user)->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page
            ->where('auth.user.roles', fn ($roles) => in_array('operator', $roles))
            ->where('auth.user.permissions', fn ($p) => in_array('view dashboard', $p)));
});
```
(`dashboard` уже существует; достаточно проверить shared-пропсы.)

- [ ] **Step 2: Запустить — падает**

Run: `php artisan test --filter=SharedAuthPropsTest`
Expected: FAIL (нет ключей roles/permissions).

- [ ] **Step 3: Реализовать**

- В `HandleInertiaRequests::share` расширить `auth.user`: при наличии пользователя добавить `roles => $user->getRoleNames()`, `permissions => $user->getAllPermissions()->pluck('name')`. Сохранить текущий `'user' => $request->user()` как есть, добавив роли/права (через `->append`-подход или собрав массив). Не ломать гостя (null-safe).
- `types/auth.ts`: в `User` добавить `roles?: string[]; permissions?: string[];`.
- `composables/useAuth.ts`: реализовать по сигнатуре выше; `can` = `permissions.value.includes(permission)`; `isAdmin` = `hasRole('admin')`.

- [ ] **Step 4: Прогнать — зелёный**

Run: `php artisan test --filter=SharedAuthPropsTest`
Expected: PASS. Затем Pint.

- [ ] **Step 5: Commit (по согласованию)**

---

### Task 3: Каркас админ-зоны (роуты, layout, sidebar, навигация, дашборд, заглушки)

**Files:**
- Create: `routes/admin.php`; Modify: `routes/web.php` (require admin.php)
- Create: `app/Http/Controllers/Admin/DashboardController.php`, `app/Http/Controllers/Admin/PageController.php`
- Create: `resources/js/layouts/AdminLayout.vue`, `resources/js/components/admin/AdminSidebar.vue`, `resources/js/components/admin/AdminNavMain.vue`
- Create: `resources/js/composables/useAdminNav.ts`
- Modify: `resources/js/types/navigation.ts` (AdminNavItem, AdminNavGroup)
- Modify: `resources/js/app.ts` (кейс `admin/` → AdminLayout)
- Create: `resources/js/pages/admin/Dashboard.vue`, `resources/js/pages/admin/Placeholder.vue`
- Test: `tests/Feature/Admin/AdminAccessTest.php`

**Interfaces:**
- Consumes: `can:` middleware (Laravel, spatie регистрирует права как Gate-абилки); `useAuth` (Task 2); enum `Permission` (Task 1).
- Produces:
  - Роуты в группе `prefix('admin')->name('admin.')->middleware(['auth','verified'])`:
    - `admin.dashboard` → `DashboardController@index`, middleware `can:view dashboard`.
    - `admin.page` → `GET admin/m/{section}` → `PageController@show`, name `admin.page`.
    - (Юзеры добавляются в Task 4.)
  - `PageController@show(Request $request, string $section): Response` — по карте `section → [title, permission]`: `abort(404)` при неизвестном section, `abort(403)` если `! $user->can(permission)`, иначе `Inertia::render('admin/Placeholder', ['title' => $title])`.
  - `DashboardController@index(): Response` → `Inertia::render('admin/Dashboard', ['stats' => [...]])` с реальными счётчиками (`users` total, по ролям) и плейсхолдерами модулей.
  - TS-типы: `AdminNavItem = { title: string; href: ...; icon?: LucideIcon; permission: string }`, `AdminNavGroup = { label: string; items: AdminNavItem[] }`.
  - `useAdminNav()` → `{ visibleGroups: ComputedRef<AdminNavGroup[]> }` (полный реестр групп, отфильтрованный по `useAuth().can`; пустые группы отброшены).

Карта разделов (section → title → permission), используется и в `PageController`, и в `useAdminNav`:
`applications`→Заявки→`view applications`; `dispatch`→Диспетчерская→`view dispatch`; `cargo200`→Груз 200→`view cargo200`; `feedback`→Обратная связь→`view feedback`; `brigades`→Бригады и персонал→`view brigades`; `suppliers`→Поставщики→`view suppliers`; `rent`→Аренда→`view rent`; `subscriptions`→Подписки и фонд→`view subscriptions`; `payments`→Оплата→`view payments`; `reports`→Отчёты и KPI→`view reports`; `audit`→Журнал действий→`view audit`.

Группы навигации (label → items): **Основное**: Дашборд(`admin.dashboard`,`view dashboard`), Заявки(page applications); **Операции**: Диспетчерская, Груз 200, Обратная связь; **Персонал**: Бригады и персонал, Поставщики; **Ресурсы**: Аренда, Подписки и фонд; **Финансы**: Оплата, Отчёты и KPI; **Администрирование**: Юзеры(`admin.users.index`,`manage users` — добавится в Task 4), Профиль(`profile.edit`, без права — показывать всегда), Журнал действий(audit).

- [ ] **Step 1: Падающий тест доступа**

`tests/Feature/Admin/AdminAccessTest.php`:
```php
beforeEach(fn () => $this->seed(Database\Seeders\RolePermissionSeeder::class));

it('redirects guests from the admin dashboard', function () {
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
});

it('forbids a user without the dashboard permission', function () {
    $user = App\Models\User::factory()->create(); // без роли
    $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
});

it('allows an admin to open the dashboard', function () {
    $admin = App\Models\User::factory()->withRole(App\Enums\Role::Admin)->create();
    $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
});

it('forbids an operator from a reports placeholder (no permission)', function () {
    $op = App\Models\User::factory()->withRole(App\Enums\Role::Operator)->create();
    $this->actingAs($op)->get(route('admin.page', 'reports'))->assertForbidden();
});

it('404s an unknown placeholder section', function () {
    $admin = App\Models\User::factory()->withRole(App\Enums\Role::Admin)->create();
    $this->actingAs($admin)->get(route('admin.page', 'nope'))->assertNotFound();
});
```

- [ ] **Step 2: Запустить — падает**

Run: `php artisan test --filter=AdminAccessTest`
Expected: FAIL (нет роутов).

- [ ] **Step 3: Реализовать бэкенд**

- `app/Http/Controllers/Admin/DashboardController.php`, `PageController.php` (make:controller). PageController держит приватную карту `section → [title, permission]`.
- `routes/admin.php`: группа как в Interfaces; `require __DIR__.'/admin.php';` в конце `routes/web.php`.
- Проверить, что `can:` работает: spatie регистрирует права как gate-абилки автоматически; alias `can` — встроенный Laravel. Если потребуется — очистить кэш прав в тестах (`setUp` сидирует свежую БД, RefreshDatabase).

- [ ] **Step 4: Прогнать бэкенд-тест — зелёный**

Run: `php artisan test --filter=AdminAccessTest`
Expected: PASS.

- [ ] **Step 5: Сгенерировать Wayfinder и собрать фронтенд**

- `app.ts`: добавить `case name.startsWith('admin/'): return AdminLayout;` (импорт `AdminLayout`).
- `types/navigation.ts`: добавить `AdminNavItem`, `AdminNavGroup`.
- `composables/useAdminNav.ts`: реестр групп (hrefs — Wayfinder-хелперы `@/routes/admin`: `dashboard`, `page('applications')` и т.д.; Профиль — `edit` из `@/routes/profile`); `visibleGroups` фильтрует по `can`, кроме Профиля (always).
- `AdminLayout.vue`: по образцу `layouts/app/AppSidebarLayout.vue`, но `AdminSidebar`; принимает `breadcrumbs` проп; переиспользует `AppShell`/`AppContent`/`AppSidebarHeader`/`Toaster`.
- `AdminSidebar.vue`: по образцу `AppSidebar.vue` — логотип (ссылка на `admin.dashboard`), `AdminNavMain :groups="visibleGroups"`, `NavUser`.
- `AdminNavMain.vue`: рендер групп (`SidebarGroup`+`SidebarGroupLabel`+`SidebarMenu`...), активный пункт через `useCurrentUrl`.
- `pages/admin/Dashboard.vue`: карточки статистики на `ui/card` + `ui/badge` (счётчики из `stats`), `defineOptions({ layout: { breadcrumbs: [...] } })`, `<Head title="Админка — Дашборд" />`.
- `pages/admin/Placeholder.vue`: принимает `title: string`; empty-state (иконка lucide + «Раздел в разработке») на ui-компонентах.
- `php artisan wayfinder:generate` затем `npm run build` (проверить, что сборка проходит и нет ошибок манифеста).

- [ ] **Step 6: Прогнать весь тест-файл + Pint**

Run: `php artisan test --filter=AdminAccessTest` → PASS; `vendor/bin/pint --dirty --format agent`.

- [ ] **Step 7: Commit (по согласованию)**

---

### Task 4: Модуль Юзеры (CRUD + роли)

**Files:**
- Create: `app/Http/Controllers/Admin/UserController.php`
- Create: `app/Http/Requests/Admin/StoreUserRequest.php`, `app/Http/Requests/Admin/UpdateUserRequest.php`
- Modify: `routes/admin.php` (ресурс users), `resources/js/composables/useAdminNav.ts` (href Юзеров)
- Create: `resources/js/pages/admin/users/Index.vue`, `Create.vue`, `Edit.vue`
- Test: `tests/Feature/Admin/UserManagementTest.php`

**Interfaces:**
- Consumes: enum `Role`/`Permission` (Task 1), `can:` middleware, Wayfinder actions (Task 3 конвенция форм).
- Produces: роуты `admin.users.*` (resource: index/create/store/edit/update/destroy) под middleware `can:manage users`.
  - `index(Request)`: пагинация 15, поиск по `?search` (name/email), отдаёт `users` (id,name,email,role,created_at) + `filters`.
  - `store(StoreUserRequest)`: создаёт юзера, `assignRole(role)`, flash-toast, redirect на index.
  - `update(UpdateUserRequest, User)`: обновляет name/email/(опц. password), `syncRoles(role)`; запрещает менять собственную роль (`abort_if($user->is($request->user()) && role changed, 403)`).
  - `destroy(User)`: `abort_if($user->is($request->user()), 403)`; удаляет.
  - `StoreUserRequest::rules`: name required; email required/email/unique; password required/confirmed/min; role `['required', Rule::enum(Role::class)]`.
  - `UpdateUserRequest::rules`: email unique ignore self; password nullable/confirmed; role `Rule::enum(Role::class)`.

- [ ] **Step 1: Падающий тест CRUD + границы**

`tests/Feature/Admin/UserManagementTest.php`:
```php
beforeEach(fn () => $this->seed(Database\Seeders\RolePermissionSeeder::class));

function admin(): App\Models\User {
    return App\Models\User::factory()->withRole(App\Enums\Role::Admin)->create();
}

it('forbids an operator from the users list', function () {
    $op = App\Models\User::factory()->withRole(App\Enums\Role::Operator)->create();
    $this->actingAs($op)->get(route('admin.users.index'))->assertForbidden();
});

it('creates a user with a role', function () {
    $this->actingAs(admin())->post(route('admin.users.store'), [
        'name' => 'New', 'email' => 'new@baqo.test',
        'password' => 'password', 'password_confirmation' => 'password',
        'role' => App\Enums\Role::Operator->value,
    ])->assertRedirect(route('admin.users.index'));
    $created = App\Models\User::where('email', 'new@baqo.test')->firstOrFail();
    expect($created->hasRole('operator'))->toBeTrue();
});

it('rejects an invalid role', function () {
    $this->actingAs(admin())->post(route('admin.users.store'), [
        'name' => 'X', 'email' => 'x@baqo.test',
        'password' => 'password', 'password_confirmation' => 'password',
        'role' => 'superuser',
    ])->assertSessionHasErrors('role');
});

it('changes a user role on update', function () {
    $u = App\Models\User::factory()->withRole(App\Enums\Role::Operator)->create();
    $this->actingAs(admin())->patch(route('admin.users.update', $u), [
        'name' => $u->name, 'email' => $u->email, 'role' => App\Enums\Role::Moderator->value,
    ])->assertRedirect();
    expect($u->fresh()->hasRole('moderator'))->toBeTrue();
});

it('forbids deleting your own account', function () {
    $a = admin();
    $this->actingAs($a)->delete(route('admin.users.destroy', $a))->assertForbidden();
});

it('forbids changing your own role', function () {
    $a = admin();
    $this->actingAs($a)->patch(route('admin.users.update', $a), [
        'name' => $a->name, 'email' => $a->email, 'role' => App\Enums\Role::Operator->value,
    ])->assertForbidden();
});
```

- [ ] **Step 2: Запустить — падает**

Run: `php artisan test --filter=UserManagementTest`
Expected: FAIL (нет роутов/контроллера).

- [ ] **Step 3: Реализовать бэкенд**

- `make:request Admin/StoreUserRequest`, `Admin/UpdateUserRequest` — rules по Interfaces; `authorize(): true` (доступ закрыт middleware).
- `make:controller Admin/UserController` — методы по Interfaces; `index` отдаёт `role` как первое имя роли (`$u->getRoleNames()->first()`), toasts через `Inertia::flash('toast', ...)`.
- `routes/admin.php`: `Route::resource('users', UserController::class)->middleware('can:manage users')` (внутри admin-группы).

- [ ] **Step 4: Прогнать бэкенд — зелёный**

Run: `php artisan test --filter=UserManagementTest`
Expected: PASS.

- [ ] **Step 5: Фронтенд-страницы**

- `admin/users/Index.vue`: семантическая таблица (name/email/роль-badge/дата/действия), поиск-инпут (debounce через `router.reload`/`useForm` get), пагинация (ссылки из пагинатора), кнопки «Создать»/«Изменить»/«Удалить» (удаление — `ui/dialog` подтверждение, сабмит через Wayfinder `destroy`).
- `admin/users/Create.vue` и `Edit.vue`: `<Form v-bind="UserController.store.form()">` / `UserController.update.form(user.id)`, поля `ui/input`+`ui/label`+`InputError`, выбор роли через `ui/select`; у Edit пароль опционален.
- `useAdminNav.ts`: href Юзеров → `index` из `@/routes/admin/users`.
- `php artisan wayfinder:generate` → `npm run build` (проверить сборку).

- [ ] **Step 6: Полная проверка**

Run: `php artisan test` (весь сюит) → PASS; `vendor/bin/pint --dirty --format agent`; `npm run build` → без ошибок.

- [ ] **Step 7: Commit (по согласованию)**

---

## Самопроверка (выполнена при написании)

- **Покрытие спеки:** роли+права (T1), shared props+useAuth (T2), каркас/навигация/дашборд/заглушки/доступ (T3), Юзеры CRUD (T4), Профиль = ссылка на существующий `profile.edit` (T3 nav). i18n `tg` и UI-редактор прав — явные не-цели.
- **Review Focus:** self-delete и self-role-change (T4), roleless→403 (T3), невалидная роль (T4), неизвестный section→404 / без права→403 (T3) — все с тестами.
- **Согласованность типов:** `Permission`/`Role` enum-значения используются одинаково в middleware, сидерах, тестах; `AdminNavGroup/Item` определены в T3 и там же потребляются.
- **Пропорции:** план задаёт интерфейсы, пути и тесты; тела компонентов/контроллеров пишет исполнитель по конвенциям соседних файлов.
