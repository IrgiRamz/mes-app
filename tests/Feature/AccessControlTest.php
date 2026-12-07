<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    private function userWithRole(RoleName $role): User
    {
        return User::factory()->create()->assignRole($role->value);
    }

    /** @return array<string, mixed> */
    private function userPayload(array $overrides = []): array
    {
        return [
            'name' => 'Budi', 'email' => 'budi@example.com',
            'password' => 'password123', 'password_confirmation' => 'password123',
            'is_active' => '1', 'roles' => [RoleName::Staff->value],
            ...$overrides,
        ];
    }

    public function test_every_page_renders_for_admin(): void
    {
        $admin = $this->userWithRole(RoleName::Admin);
        User::factory(3)->create()->each->assignRole(RoleName::Staff->value);
        $this->actingAs($admin)->post('/users', $this->userPayload());
        $activity = Activity::latest('id')->first();
        $role = Role::findByName(RoleName::Staff->value);

        $pages = ['/dashboard', '/profile', '/users', '/users/create', "/users/{$admin->id}/edit", '/roles', '/roles/create', "/roles/{$role->id}/edit", '/activity-logs', "/activity-logs/{$activity->id}"];

        foreach ($pages as $page) {
            $this->get($page)->assertOk()->assertDontSee('@vite', false);
        }
    }

    public function test_staff_cannot_open_management_pages(): void
    {
        $this->actingAs($this->userWithRole(RoleName::Staff));

        $this->get('/dashboard')->assertOk();
        foreach (['/users', '/roles', '/activity-logs', '/users/export/xlsx'] as $page) {
            $this->get($page)->assertForbidden();
        }
    }

    private function operator(): User
    {
        $role = Role::create(['name' => 'Operator'])->givePermissionTo(['users.view', 'users.create', 'users.update', 'users.delete']);

        return User::factory()->create()->assignRole($role);
    }

    public function test_activity_log_stays_locked_even_with_permission(): void
    {
        $operator = $this->operator()->givePermissionTo('activity-logs.view');

        $this->actingAs($operator)->get('/activity-logs')->assertForbidden();
    }

    public function test_other_roles_cannot_escalate_to_admin(): void
    {
        $admin = $this->userWithRole(RoleName::Admin);
        $this->actingAs($this->operator());

        $this->post('/users', $this->userPayload(['roles' => [RoleName::Admin->value]]))->assertForbidden();
        $this->get("/users/{$admin->id}/edit")->assertForbidden();
        $this->put("/users/{$admin->id}", $this->userPayload())->assertForbidden();
        $this->delete("/users/{$admin->id}")->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'budi@example.com']);
    }

    public function test_last_admin_cannot_be_demoted_or_delete_own_account(): void
    {
        $admin = $this->userWithRole(RoleName::Admin);
        $this->actingAs($admin);

        $this->put("/users/{$admin->id}", $this->userPayload(['email' => $admin->email]))->assertSessionHas('error');
        $this->delete('/profile', ['password' => 'password'])->assertSessionHas('error');

        $this->assertTrue($admin->fresh()->isAdmin());
    }

    public function test_changes_are_audited_without_password(): void
    {
        $this->actingAs($this->userWithRole(RoleName::Admin));
        $this->post('/users', $this->userPayload())->assertRedirect('/users');
        $user = User::where('email', 'budi@example.com')->firstOrFail();

        $this->put("/users/{$user->id}", $this->userPayload(['name' => 'Budi Baru', 'roles' => [RoleName::Admin->value]]));

        $updated = Activity::where('event', 'updated')->where('subject_id', $user->id)->latest('id')->firstOrFail();
        $this->assertSame('Budi', $updated->attribute_changes['old']['name']);
        $this->assertSame('Budi Baru', $updated->attribute_changes['attributes']['name']);
        $this->assertDatabaseHas('activity_log', ['event' => 'roles-changed', 'subject_id' => $user->id]);
        $this->assertStringNotContainsString('password123', Activity::all()->toJson());
    }

    public function test_login_and_logout_are_audited_once(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['login' => $user->email, 'password' => 'password']);
        $this->post('/logout');

        $this->assertSame(1, Activity::where('event', 'login')->count());
        $this->assertSame(1, Activity::where('event', 'logout')->count());
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->post('/login', ['login' => $user->email, 'password' => 'password']);

        $this->assertGuest();
    }

    public function test_registration_assigns_staff_role(): void
    {
        $this->post('/register', $this->userPayload());

        $this->assertTrue(User::where('email', 'budi@example.com')->firstOrFail()->hasRole(RoleName::Staff->value));
    }

    public function test_users_can_be_exported(): void
    {
        $this->actingAs($this->userWithRole(RoleName::Admin));

        foreach (['xlsx', 'csv', 'pdf'] as $format) {
            $this->get("/users/export/{$format}")->assertOk()->assertDownload();
        }
    }
}
