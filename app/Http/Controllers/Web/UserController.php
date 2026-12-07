<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\UserRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private UserService $users) {}

    public function index(): View
    {
        return view('users.index', [
            'users' => User::with('roles')->orderBy('name')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('users.form', ['user' => new User, 'roles' => $this->assignableRoles($request->user())]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $this->users->create($request->user(), $request->validated());

        return to_route('users.index')->with('success', 'User berhasil ditambahkan.');
    }

    public function edit(Request $request, User $user): View
    {
        $this->users->ensureCanManage($request->user(), $user);

        return view('users.form', ['user' => $user, 'roles' => $this->assignableRoles($request->user())]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $this->users->update($request->user(), $user, $request->validated());

        return to_route('users.index')->with('success', 'User berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->users->delete($request->user(), $user);

        return to_route('users.index')->with('success', 'User berhasil dihapus.');
    }

    /** @return array<int, string> */
    private function assignableRoles(User $actor): array
    {
        return Role::with('permissions')->orderBy('name')->get()
            ->filter(fn (Role $role): bool => $actor->canManageRole($role))
            ->pluck('name')->all();
    }
}
