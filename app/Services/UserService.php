<?php

namespace App\Services;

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
            $user->fill([
                'name' => $data['name'],
                'email' => $data['email'],
            ]);

            if (! empty($data['password'])) {
                $user->password = $data['password'];
            }

            $user->save();
            $user->syncRoles($data['role']);

            return $user;
        });
    }

    /**
     * Delete the user together with their role assignments.
     */
    public function delete(User $user): void
    {
        DB::transaction(fn (): ?bool => $user->delete());
    }
}
