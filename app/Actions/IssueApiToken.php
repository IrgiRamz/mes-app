<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\NewAccessToken;

class IssueApiToken
{
    /** @return array{0: User, 1: NewAccessToken} */
    public function handle(string $email, string $password, string $deviceName): array
    {
        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password) || ! $user->is_active) {
            throw ValidationException::withMessages(['email' => trans('auth.failed')]);
        }

        $token = $user->createToken($deviceName, ['*'], now()->addMinutes((int) config('sanctum.expiration')));

        activity('auth')->causedBy($user)->performedOn($user)->event('login')->log('login (API)');

        return [$user, $token];
    }
}
