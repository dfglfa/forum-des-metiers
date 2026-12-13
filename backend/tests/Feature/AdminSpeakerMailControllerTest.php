<?php

namespace Tests\Feature;

use App\Mail\SpeakerBroadcast;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminSpeakerMailControllerTest extends TestCase
{
    use RefreshDatabase;

    private function payload(): array
    {
        return [
            'subject_de' => 'Hallo',
            'subject_fr' => 'Bonjour',
            'body_de'    => 'Guten Tag $NAME',
            'body_fr'    => 'Bonjour $NAME',
        ];
    }

    public function test_admin_sends_personalised_mail_in_each_speakers_language(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $de = User::factory()->create(['role' => User::ROLE_CONSULTANT, 'email' => 'de@example.com']);
        $de->consultantProfile()->create(['salutation' => 'Frau', 'first_name' => 'A', 'last_name' => 'Meier', 'language' => 'de']);
        $fr = User::factory()->create(['role' => User::ROLE_CONSULTANT, 'email' => 'fr@example.com']);
        $fr->consultantProfile()->create(['salutation' => 'Herr', 'first_name' => 'B', 'last_name' => 'Dupont', 'language' => 'fr']);
        User::factory()->create(['role' => User::ROLE_STUDENT]);

        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/speaker-mail', $this->payload())
            ->assertOk()->assertJson(['sent_count' => 2]);

        Mail::assertSent(SpeakerBroadcast::class, fn ($m) => $m->hasTo('de@example.com')
            && $m->body === 'Guten Tag Frau Meier' && $m->mailSubject === 'Hallo');
        Mail::assertSent(SpeakerBroadcast::class, fn ($m) => $m->hasTo('fr@example.com')
            && $m->body === 'Bonjour Monsieur Dupont' && $m->mailSubject === 'Bonjour');
    }

    public function test_mail_can_be_limited_to_participating_speakers_without_career_details(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $speaker = fn (string $email, array $attributes = []) => User::factory()->create(
            ['role' => User::ROLE_CONSULTANT, 'email' => $email] + $attributes
        );

        $speaker('no-profile@example.com');
        $speaker('empty@example.com')->consultantProfile()->create(['first_name' => 'A', 'career_path' => '  ']);
        $speaker('career@example.com')->consultantProfile()->create(['career_path' => 'Studium']);
        $speaker('situation@example.com')->consultantProfile()->create(['current_situation' => 'Ingenieurin']);
        $speaker('why@example.com')->consultantProfile()->create(['why_this_career' => 'Neugier']);
        $speaker('absent@example.com', ['is_participating' => false]);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/speaker-mail/recipient-count?recipients=incomplete')
            ->assertOk()->assertJson(['count' => 2]);
        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/speaker-mail/recipient-count')
            ->assertOk()->assertJson(['count' => 6]);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/speaker-mail', $this->payload() + ['recipients' => 'incomplete'])
            ->assertOk()->assertJson(['sent_count' => 2]);

        Mail::assertSent(SpeakerBroadcast::class, 2);
        Mail::assertSent(SpeakerBroadcast::class, fn ($m) => $m->hasTo('no-profile@example.com'));
        Mail::assertSent(SpeakerBroadcast::class, fn ($m) => $m->hasTo('empty@example.com'));
    }

    public function test_unknown_recipient_group_is_rejected(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/speaker-mail', $this->payload() + ['recipients' => 'incompleet'])
            ->assertUnprocessable();

        Mail::assertNothingSent();
    }

    public function test_non_admin_is_forbidden(): void
    {
        $consultant = User::factory()->create(['role' => User::ROLE_CONSULTANT]);

        $this->actingAs($consultant, 'sanctum')->postJson('/api/admin/speaker-mail', $this->payload())
            ->assertForbidden();
    }
}
