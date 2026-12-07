<?php

namespace App\Services;

use App\Enums\RoleName;
use App\Exceptions\BusinessRuleException;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class RoleService
{
    /** @param array{name: string, permissions: array<int, string>} $data */
    public function create(User $actor, array $data): Role
    {
        $this->ensureCanGrant($actor, $data['permissions']);

        return DB::transaction(function () use ($data): Role {
            $role = Role::create(['name' => $data['name'], 'guard_name' => 'web']);
            $this->syncPermissions($role, $data['permissions']);

            return $role;
        });
    }

    /** @param array{name: string, permissions: array<int, string>} $data */
    public function update(User $actor, Role $role, array $data): Role
    {
        $this->ensureEditable($actor, $role);
        $this->ensureCanGrant($actor, $data['permissions']);

        if (RoleName::isSystem($role->name) && $data['name'] !== $role->name) {
            throw new BusinessRuleException('Nama role sistem tidak dapat diubah.');
        }

        return DB::transaction(function () use ($role, $data): Role {
            $role->update(['name' => $data['name']]);
            $this->syncPermissions($role, $data['permissions']);

            return $role;
        });
    }

    public function delete(User $actor, Role $role): void
    {
        if (RoleName::isSystem($role->name)) {
            throw new BusinessRuleException('Role sistem tidak dapat dihapus.');
        }

        $this->ensureEditable($actor, $role);

        if ($role->users()->exists()) {
            throw new BusinessRuleException('Role masih dipakai oleh user.');
        }

        $role->delete();
    }

    public function ensureEditable(User $actor, Role $role): void
    {
        if ($role->name === RoleName::Admin->value) {
            throw new BusinessRuleException('Role Admin selalu memiliki semua akses dan tidak dapat diubah.');
        }

        if (! $actor->canManageRole($role->loadMissing('permissions'))) {
            throw new AuthorizationException('Anda tidak berhak mengelola role ini.');
        }
    }

    /** @param array<int, string> $permissions */
    private function ensureCanGrant(User $actor, array $permissions): void
    {
        if (! $actor->isAdmin() && collect($permissions)->diff($actor->getAllPermissions()->pluck('name'))->isNotEmpty()) {
            throw new AuthorizationException('Anda tidak dapat memberikan permission yang tidak Anda miliki.');
        }
    }

    /** @param array<int, string> $permissions */
    private function syncPermissions(Role $role, array $permissions): void
    {
        $old = $role->permissions()->pluck('name')->sort()->values()->all();
        $role->syncPermissions($permissions);
        $new = collect($permissions)->sort()->values()->all();

        if ($old !== $new) {
            activity('role')->performedOn($role)->event('permissions-changed')
                ->withChanges(['old' => ['permissions' => $old], 'attributes' => ['permissions' => $new]])
                ->log('permissions-changed');
        }
    }
}
