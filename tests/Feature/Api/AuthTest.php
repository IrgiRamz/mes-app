<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_me_and_logout(): void
    {
        $user = User::factory()->create();

        $token = $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()
            ->assertJsonStructure(['status', 'message', 'data' => ['token', 'token_type', 'expires_at', 'user']])
            ->json('data.token');

        $this->withToken($token)->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.user.email', $user->email);
        $this->withToken($token)->postJson('/api/v1/logout')->assertOk()->assertJsonPath('status', 'success');

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized()->assertJsonPath('status', 'error');
    }

    public function test_errors_use_the_standard_format(): void
    {
        $this->postJson('/api/v1/login', [])->assertUnprocessable()->assertJsonStructure(['status', 'message', 'data', 'errors']);
        $this->getJson('/api/v1/unknown')->assertNotFound()->assertJsonPath('status', 'error');
        $this->get('/api/v1/me')->assertUnauthorized()->assertJsonPath('status', 'error');
    }

    public function test_inactive_user_gets_no_token(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'password'])->assertUnprocessable();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/login', ['email' => 'x@example.com', 'password' => 'wrong']);
        }

        $this->postJson('/api/v1/login', ['email' => 'x@example.com', 'password' => 'wrong'])->assertTooManyRequests();
    }
}
