<?php

namespace App\Services;

use App\Enums\RoleName;
use App\Exceptions\BusinessRuleException;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class UserService
{
    /** @param array{name: string, email: string, password: string} $data */
    public function register(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::create($data);
            $user->assignRole(Role::findOrCreate(RoleName::Staff->value, 'web'));

            return $user;
        });
    }

    /** @param array{name: string, email: string, password: string, is_active: bool, roles: array<int, string>} $data */
    public function create(User $actor, array $data): User
    {
        $this->ensureCanAssign($actor, $data['roles']);

        return DB::transaction(function () use ($data): User {
            $user = User::create($data);
            $this->syncRoles($user, $data['roles']);

            return $user;
        });
    }

    /** @param array{name: string, email: string, password?: ?string, is_active: bool, roles: array<int, string>} $data */
    public function update(User $actor, User $user, array $data): User
    {
        $this->ensureCanManage($actor, $user);
        $this->ensureCanAssign($actor, $data['roles']);

        if ($actor->is($user) && ! $data['is_active']) {
            throw new BusinessRuleException('Anda tidak dapat menonaktifkan akun sendiri.');
        }

        if (! $data['is_active'] || ! in_array(RoleName::Admin->value, $data['roles'], true)) {
            $this->ensureNotLastAdmin($user);
        }

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        return DB::transaction(function () use ($user, $data): User {
            $user->update($data);
            $this->syncRoles($user, $data['roles']);

            return $user;
        });
    }

    public function delete(User $actor, User $user): void
    {
        if ($actor->is($user)) {
            throw new BusinessRuleException('Anda tidak dapat menghapus akun sendiri dari halaman ini.');
        }

        $this->ensureCanManage($actor, $user);
        $this->remove($user);
    }

    public function remove(User $user): void
    {
        $this->ensureNotLastAdmin($user);

        DB::transaction(function () use ($user): void {
            $user->tokens()->delete();
            $user->delete();
        });
    }

    public function ensureCanManage(User $actor, User $user): void
    {
        $user->loadMissing('roles.permissions');

        if (! $user->roles->every(fn (Role $role): bool => $actor->canManageRole($role))) {
            throw new AuthorizationException('Anda tidak berhak mengelola user ini.');
        }
    }

    public function ensureNotLastAdmin(User $user): void
    {
        if (! $user->is_active || ! $user->isAdmin()) {
            return;
        }

        if (User::role(RoleName::Admin->value)->where('is_active', true)->whereKeyNot($user->getKey())->doesntExist()) {
            throw new BusinessRuleException('Admin aktif terakhir tidak boleh dihapus, dinonaktifkan, atau diturunkan.');
        }
    }

    /** @param array<int, string> $roles */
    private function ensureCanAssign(User $actor, array $roles): void
    {
        $allowed = Role::with('permissions')->whereIn('name', $roles)->get()
            ->every(fn (Role $role): bool => $actor->canManageRole($role));

        if (! $allowed) {
            throw new AuthorizationException('Anda tidak berhak memberikan role tersebut.');
        }
    }

    /** @param array<int, string> $roles */
    private function syncRoles(User $user, array $roles): void
    {
        $old = $user->roles()->pluck('name')->sort()->values()->all();
        $user->syncRoles($roles);
        $new = collect($roles)->sort()->values()->all();

        if ($old !== $new) {
            activity('user')->performedOn($user)->event('roles-changed')
                ->withChanges(['old' => ['roles' => $old], 'attributes' => ['roles' => $new]])
                ->log('roles-changed');
        }
    }
}
