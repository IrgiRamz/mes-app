<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\IssueApiToken;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\LoginRequest;
use App\Http\Resources\V1\UserResource;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function login(LoginRequest $request, IssueApiToken $issueApiToken): JsonResponse
    {
        [$user, $token] = $issueApiToken->handle(
            $request->validated('email'),
            $request->validated('password'),
            $request->validated('device_name') ?? 'api',
        );

        return ApiResponse::success('Login berhasil.', [
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $token->accessToken->expires_at?->toIso8601String(),
            'user' => UserResource::make($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->currentAccessToken()->delete();

        activity('auth')->causedBy($user)->performedOn($user)->event('logout')->log('logout (API)');

        return ApiResponse::success('Logout berhasil.');
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('roles.permissions', 'permissions');

        return ApiResponse::success('Data user.', [
            'user' => UserResource::make($user),
            'roles' => $user->getRoleNames(),
            'permissions' => $user->getAllPermissions()->pluck('name'),
        ]);
    }
}
