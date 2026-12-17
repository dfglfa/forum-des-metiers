<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\KeycloakClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use Tests\TestCase;

class KeycloakLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.frontend_url' => 'http://frontend.test',
            'keycloak.issuer' => 'http://sso.test/realms/school',
            'keycloak.client_id' => 'forum',
        ]);
    }

    private function keycloakReturns(string $username): void
    {
        $this->mock(KeycloakClient::class, function (MockInterface $mock) use ($username) {
            $mock->shouldReceive('authenticate')->andReturnTrue();
            $mock->shouldReceive('getVerifiedClaims')->with('preferred_username')->andReturn($username);
        });
    }

    public function test_known_student_gets_a_token_exactly_once(): void
    {
        $student = User::factory()->create(['role' => User::ROLE_STUDENT, 'ldap_username' => 'Jane.Doe']);
        $this->keycloakReturns('jane.doe');

        $this->get('/api/auth/keycloak/callback?code=abc')->assertRedirect('http://frontend.test/keycloak?done=1');

        $this->postJson('/api/auth/keycloak/token')->assertOk()->assertJsonPath('user.id', $student->id);
        $this->postJson('/api/auth/keycloak/token')->assertUnauthorized();
    }

    public function test_speakers_and_unknown_users_are_rejected(): void
    {
        User::factory()->create(['role' => User::ROLE_CONSULTANT, 'ldap_username' => 'speaker']);

        foreach (['speaker', 'nobody', ''] as $username) {
            $this->keycloakReturns($username);

            $this->get('/api/auth/keycloak/callback?code=abc')
                ->assertRedirect('http://frontend.test/keycloak?error=no_access');
            $this->postJson('/api/auth/keycloak/token')->assertUnauthorized();
        }
    }

    public function test_disabled_without_configuration(): void
    {
        config(['keycloak.issuer' => null]);

        $this->get('/api/auth/keycloak/redirect')
            ->assertRedirect('http://frontend.test/keycloak?error=unavailable');
    }

    public function test_redirect_sends_the_browser_to_keycloak_with_state_and_pkce(): void
    {
        $this->app->bind(KeycloakClient::class, function () {
            $client = new KeycloakClient();
            // Preset the discovery document so that no HTTP request is needed.
            $client->providerConfigParam([
                'authorization_endpoint' => 'http://sso.test/auth',
                'code_challenge_methods_supported' => ['S256'],
            ]);

            return $client;
        });

        $location = $this->get('/api/auth/keycloak/redirect')->assertRedirect()->headers->get('Location');

        $this->assertStringStartsWith('http://sso.test/auth?', $location);
        $this->assertStringContainsString('code_challenge_method=S256', $location);
        $this->assertStringContainsString('state=', $location);
    }
}
