<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\RoleRequest;
use App\Models\Role;
use App\Services\RoleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;

class RoleController extends Controller
{
    public function __construct(private RoleService $roles) {}

    public function index(): View
    {
        return view('roles.index', [
            'roles' => Role::with('permissions')->withCount('users')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('roles.form', ['role' => new Role, 'permissions' => Permission::orderBy('name')->get()]);
    }

    public function store(RoleRequest $request): RedirectResponse
    {
        $this->roles->create($request->user(), $request->validated());

        return to_route('roles.index')->with('success', 'Role berhasil ditambahkan.');
    }

    public function edit(Request $request, Role $role): View
    {
        $this->roles->ensureEditable($request->user(), $role);

        return view('roles.form', ['role' => $role, 'permissions' => Permission::orderBy('name')->get()]);
    }

    public function update(RoleRequest $request, Role $role): RedirectResponse
    {
        $this->roles->update($request->user(), $role, $request->validated());

        return to_route('roles.index')->with('success', 'Role berhasil diperbarui.');
    }

    public function destroy(Request $request, Role $role): RedirectResponse
    {
        $this->roles->delete($request->user(), $role);

        return to_route('roles.index')->with('success', 'Role berhasil dihapus.');
    }
}
