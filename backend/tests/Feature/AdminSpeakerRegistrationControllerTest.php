<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminSpeakerRegistrationControllerTest extends TestCase
{
    use RefreshDatabase;

    private function payload(): array
    {
        return [
            'salutation' => \App\Http\Controllers\AdminInviteController::SALUTATIONS[0],
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
            'email' => 'ada@example.com',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'language' => 'de',
        ];
    }

    public function test_registration_is_open_by_default(): void
    {
        $this->getJson('/api/config')->assertJson(['speaker_registration' => true]);
    }

    public function test_admin_can_close_and_reopen_registration(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->postJson('/api/admin/speaker-registration', ['speaker_registration' => false])
            ->assertOk();

        $this->getJson('/api/config')->assertJson(['speaker_registration' => false]);
        $this->postJson('/api/auth/register', $this->payload())->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'ada@example.com']);

        $this->actingAs($admin)
            ->postJson('/api/admin/speaker-registration', ['speaker_registration' => true])
            ->assertOk();

        $this->postJson('/api/auth/register', $this->payload())->assertCreated();
    }

    public function test_non_admin_cannot_change_the_setting(): void
    {
        $consultant = User::factory()->create(['role' => User::ROLE_CONSULTANT]);

        $this->actingAs($consultant)
            ->postJson('/api/admin/speaker-registration', ['speaker_registration' => false])
            ->assertForbidden();

        $this->assertTrue(AppSetting::getBool('speaker_registration', true));
    }
}
