<?php

namespace App\Http\Controllers\Crm;

use App\Enums\Role;
use App\Filters\UserFilter;
use App\Http\Controllers\Controller;
use App\Http\Requests\Crm\StoreUserRequest;
use App\Http\Requests\Crm\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function __construct(private readonly UserService $users) {}

    /**
     * List users with optional search.
     */
    public function index(Request $request): Response|RedirectResponse
    {
        $search = $request->validate(['search' => ['nullable', 'string', 'max:255']])['search'] ?? '';

        $users = User::query()
            ->with('roles')
            ->tap(new UserFilter(search: $search))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        // Deleting the last user on a page leaves it empty, so step back to the last real one.
        if ($users->currentPage() > $users->lastPage()) {
            return redirect($users->url($users->lastPage()));
        }

        return Inertia::render('crm/users/Index', [
            'users' => UserResource::collection($users),
            'filters' => ['search' => $search],
            'roles' => Role::values(),
        ]);
    }

    /**
     * Show the create-user form.
     */
    public function create(): Response
    {
        return Inertia::render('crm/users/Create', [
            'roles' => Role::values(),
        ]);
    }

    /**
     * Store a new user.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->users->create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Пользователь создан.')]);

        return to_route('crm.users.index');
    }

    /**
     * Update the given user.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        if (! $user->hasRole($data['role'])) {
            Gate::authorize('changeRole', $user);
        }

        $this->users->update($user, $data);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Пользователь обновлён.')]);

        return redirect()->back(fallback: route('crm.users.index'));
    }

    /**
     * Delete the given user.
     */
    public function destroy(User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        $this->users->delete($user);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Пользователь удалён.')]);

        return redirect()->back(fallback: route('crm.users.index'));
    }
}
