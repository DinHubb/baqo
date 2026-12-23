<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UserService
{
    /**
     * Create a verified user with the given role.
     *
     * @param  array<string, mixed>  $data  Validated name, email, password and role
     */
    public function create(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = new User([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);
            $user->email_verified_at = now();
            $user->save();

            $user->assignRole($data['role']);
            $this->logRoleChange($user, null, $data['role']);

            return $user;
        });
    }

    /**
     * Update the user and their role; an empty password keeps the current one.
     *
     * @param  array<string, mixed>  $data  Validated name, email, password and role
     */
    public function update(User $user, array $data): User
    {
        return DB::transaction(function () use ($user, $data): User {
            $previousRole = $user->getRoleNames()->first();

            $user->update([
                'name' => $data['name'],
                'email' => $data['email'],
            ]);

            if (! empty($data['password'])) {
                $this->changePassword($user, $data['password']);
            }

            if ($previousRole !== $data['role']) {
                $user->syncRoles($data['role']);
                $this->logRoleChange($user, $previousRole, $data['role']);
            }

            return $user;
        });
    }

    /**
     * Change the password and record the fact, never the value.
     */
    public function changePassword(User $user, string $password): void
    {
        DB::transaction(function () use ($user, $password): void {
            $user->update(['password' => $password]);

            activity()
                ->performedOn($user)
                ->event(AuditEvent::PasswordChanged->value)
                ->log(AuditEvent::PasswordChanged->value);
        });
    }

    /**
     * Delete the user together with their role assignments.
     */
    public function delete(User $user): void
    {
        DB::transaction(fn (): ?bool => $user->delete());
    }

    /**
     * Roles live outside the users table, so the model does not log them itself.
     */
    private function logRoleChange(User $user, ?string $from, string $to): void
    {
        activity()
            ->performedOn($user)
            ->event(AuditEvent::RoleChanged->value)
            ->withChanges(['old' => ['role' => $from], 'attributes' => ['role' => $to]])
            ->log(AuditEvent::RoleChanged->value);
    }
}
