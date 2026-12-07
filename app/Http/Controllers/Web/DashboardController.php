<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return view('dashboard', [
            'userCount' => $user->can('users.view') ? User::count() : null,
            'roleCount' => $user->can('roles.view') ? Role::count() : null,
            'activities' => $user->isAdmin() ? Activity::with('causer')->latest('id')->limit(8)->get() : null,
        ]);
    }
}
