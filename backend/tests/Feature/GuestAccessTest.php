<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class GuestAccessTest extends TestCase
{
    use RefreshDatabase;

    private function setGuestPassword(string $password): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/guest-access', ['password' => $password])
            ->assertOk();

        $this->app['auth']->forgetGuards();
    }

    private function guestToken(string $password = 'guest-secret'): string
    {
        $this->setGuestPassword($password);

        return $this->postJson('/api/auth/guest/login', ['password' => $password])
            ->assertOk()
            ->json('token');
    }

    public function test_setting_the_password_twice_keeps_a_single_guest_user(): void
    {
        $this->setGuestPassword('first-password');
        $this->setGuestPassword('second-password');

        $this->assertSame(1, User::where('role', User::ROLE_GUEST)->count());
        $this->postJson('/api/auth/guest/login', ['password' => 'first-password'])->assertUnprocessable();
        $this->postJson('/api/auth/guest/login', ['password' => 'second-password'])
            ->assertOk()
            ->assertJsonPath('user.role', User::ROLE_GUEST);
    }

    public function test_admin_sees_whether_a_password_is_set(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/guest-access')
            ->assertExactJson(['password_set' => false]);

        $this->setGuestPassword('guest-secret');

        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/guest-access')
            ->assertExactJson(['password_set' => true]);
    }

    public function test_short_password_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/guest-access', ['password' => 'short'])
            ->assertUnprocessable();
    }

    public function test_non_admin_cannot_set_the_guest_password(): void
    {
        $student = User::factory()->create(['role' => User::ROLE_STUDENT]);

        $this->actingAs($student, 'sanctum')
            ->postJson('/api/admin/guest-access', ['password' => 'guest-secret'])
            ->assertForbidden();
    }

    public function test_login_fails_while_no_password_has_been_set(): void
    {
        $this->postJson('/api/auth/guest/login', ['password' => 'anything'])->assertUnprocessable();
    }

    public function test_guest_can_see_the_speaker_directory(): void
    {
        User::factory()->create(['role' => User::ROLE_CONSULTANT, 'name' => 'Ada Speaker']);
        $token = $this->guestToken();

        $this->withToken($token)->getJson('/api/consultant-directory')
            ->assertOk()
            ->assertJsonPath('0.name', 'Ada Speaker');
        $this->withToken($token)->getJson('/api/auth/guest/me')->assertOk();
    }

    public function test_guest_is_forbidden_on_every_other_authenticated_route(): void
    {
        $token = $this->guestToken();
        $allowed = ['api/consultant-directory', 'api/auth/guest/me', 'api/auth/guest/logout'];
        $checked = 0;

        foreach (Route::getRoutes() as $route) {
            if (! in_array('auth:sanctum', $route->gatherMiddleware(), true) || in_array($route->uri(), $allowed, true)) {
                continue;
            }

            $uri = '/'.preg_replace('/\{[^}]+\}/', '1', $route->uri());
            $method = $route->methods()[0];
            $status = $this->withToken($token)->json($method, $uri)->status();

            // Route model binding may answer 404 before the guard does; either way nothing happens.
            $this->assertContains($status, [403, 404], "{$method} {$uri}");
            $checked++;
        }

        $this->assertGreaterThan(30, $checked);
    }

    public function test_public_routes_stay_reachable_with_a_guest_token(): void
    {
        $this->withToken($this->guestToken())->getJson('/api/config')->assertOk();
    }

    public function test_changing_the_password_revokes_existing_guest_sessions(): void
    {
        $token = $this->guestToken();
        $this->setGuestPassword('another-password');

        $this->withToken($token)->getJson('/api/consultant-directory')->assertUnauthorized();
    }
}
