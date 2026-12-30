<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\ConsultantProfile;
use App\Models\Tag;
use App\Models\TimeSlot;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_consultants_list_includes_each_speakers_topic_tag(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $tag = Tag::create(['name' => 'Medicine', 'slug' => 'medicine']);
        $consultant = User::factory()->create(['role' => User::ROLE_CONSULTANT]);
        Topic::create([
            'title' => 'Becoming a Doctor',
            'consultant_id' => $consultant->id,
            'tag_id' => $tag->id,
        ]);

        $response = $this->actingAs($admin, 'sanctum')->getJson('/api/admin/consultants');

        $response->assertOk();
        $entry = collect($response->json())->firstWhere('id', $consultant->id);
        $this->assertSame('Medicine', $entry['topics'][0]['tag']['name']);
    }

    public function test_consultants_list_sorts_pending_speakers_first_then_by_creation_date(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $oldActivated = User::factory()->create([
            'role' => User::ROLE_CONSULTANT,
            'name' => 'Old Activated',
            'created_at' => now()->subDays(5),
        ]);
        $newPending = User::factory()->unverified()->create([
            'role' => User::ROLE_CONSULTANT,
            'name' => 'New Pending',
            'created_at' => now()->subDays(1),
        ]);
        $oldPending = User::factory()->unverified()->create([
            'role' => User::ROLE_CONSULTANT,
            'name' => 'Old Pending',
            'created_at' => now()->subDays(3),
        ]);
        $newActivated = User::factory()->create([
            'role' => User::ROLE_CONSULTANT,
            'name' => 'New Activated',
            'created_at' => now()->subDays(2),
        ]);

        $response = $this->actingAs($admin, 'sanctum')->getJson('/api/admin/consultants');

        $response->assertOk();
        $names = array_column($response->json(), 'name');

        $this->assertSame([
            $oldPending->name,
            $newPending->name,
            $oldActivated->name,
            $newActivated->name,
        ], $names);
    }

    public function test_non_admin_cannot_list_consultants(): void
    {
        $student = User::factory()->create(['role' => User::ROLE_STUDENT]);

        $response = $this->actingAs($student, 'sanctum')->getJson('/api/admin/consultants');

        $response->assertForbidden();
    }

    public function test_admin_can_delete_a_consultant_and_its_profile_topic_and_time_slots_are_removed(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $tag = Tag::create(['name' => 'Medicine', 'slug' => 'medicine']);
        $consultant = User::factory()->create(['role' => User::ROLE_CONSULTANT]);
        $profile = ConsultantProfile::create(['user_id' => $consultant->id, 'language' => 'de']);
        $topic = Topic::create([
            'title' => 'Becoming a Doctor',
            'consultant_id' => $consultant->id,
            'tag_id' => $tag->id,
        ]);
        $timeSlot = TimeSlot::create([
            'topic_id' => $topic->id,
            'consultant_id' => $consultant->id,
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHour(),
        ]);

        $response = $this->actingAs($admin, 'sanctum')->deleteJson("/api/admin/consultants/{$consultant->id}");

        $response->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $consultant->id]);
        $this->assertDatabaseMissing('consultant_profiles', ['id' => $profile->id]);
        $this->assertDatabaseMissing('topics', ['id' => $topic->id]);
        $this->assertDatabaseMissing('time_slots', ['id' => $timeSlot->id]);
        // The tag itself is unrelated to the consultant and must survive the deletion.
        $this->assertDatabaseHas('tags', ['id' => $tag->id]);
    }

    public function test_deleting_a_consultant_without_a_profile_or_topic_still_succeeds(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $consultant = User::factory()->create(['role' => User::ROLE_CONSULTANT]);

        $response = $this->actingAs($admin, 'sanctum')->deleteJson("/api/admin/consultants/{$consultant->id}");

        $response->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $consultant->id]);
    }

    public function test_admin_can_delete_a_student_and_its_tokens(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $student = User::factory()->create(['role' => User::ROLE_STUDENT]);
        $student->createToken('student-token', ['role:student']);

        $this->actingAs($admin, 'sanctum')->deleteJson("/api/admin/students/{$student->id}")->assertOk();

        $this->assertDatabaseMissing('users', ['id' => $student->id]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_student_delete_endpoint_does_not_delete_other_roles_or_allow_non_admins(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $consultant = User::factory()->create(['role' => User::ROLE_CONSULTANT]);
        $student = User::factory()->create(['role' => User::ROLE_STUDENT]);

        $this->actingAs($admin, 'sanctum')->deleteJson("/api/admin/students/{$consultant->id}")->assertNotFound();
        $this->actingAs($student, 'sanctum')->deleteJson("/api/admin/students/{$student->id}")->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $consultant->id]);
        $this->assertDatabaseHas('users', ['id' => $student->id]);
    }

    public function test_non_admin_cannot_delete_a_consultant(): void
    {
        $student = User::factory()->create(['role' => User::ROLE_STUDENT]);
        $consultant = User::factory()->create(['role' => User::ROLE_CONSULTANT]);

        $response = $this->actingAs($student, 'sanctum')->deleteJson("/api/admin/consultants/{$consultant->id}");

        $response->assertForbidden();
        $this->assertDatabaseHas('users', ['id' => $consultant->id]);
    }

    public function test_deleting_a_non_consultant_user_via_the_consultant_endpoint_returns_404(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $student = User::factory()->create(['role' => User::ROLE_STUDENT]);

        $response = $this->actingAs($admin, 'sanctum')->deleteJson("/api/admin/consultants/{$student->id}");

        $response->assertNotFound();
        $this->assertDatabaseHas('users', ['id' => $student->id]);
    }

    public function test_a_non_numeric_consultant_id_is_not_found(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/consultants/undefined')->assertNotFound();
    }

    public function test_students_list_includes_the_selected_tags_by_priority(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $tag = Tag::create(['name' => 'Medicine', 'slug' => 'medicine']);
        $student = User::factory()->create(['role' => User::ROLE_STUDENT]);
        $law = Tag::create(['name' => 'Law', 'slug' => 'law']);
        $student->tagPreferences()->create(['tag_id' => $tag->id, 'priority' => 2]);
        $student->tagPreferences()->create(['tag_id' => $law->id, 'priority' => 1]);

        $response = $this->actingAs($admin, 'sanctum')->getJson('/api/admin/students');

        $response->assertOk()
            ->assertJsonPath('0.tag_preferences.0.tag.name', 'Law')
            ->assertJsonPath('0.tag_preferences.1.tag.name', 'Medicine');
    }

    public function test_random_selections_only_add_the_missing_number_of_offered_tags(): void
    {
        AppSetting::set('current_phase', 'conference');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $offered = [];
        foreach (range(1, 8) as $i) {
            $tag = Tag::create(['name' => "Tag $i", 'slug' => "tag-$i"]);
            $consultant = User::factory()->create(['role' => User::ROLE_CONSULTANT]);
            Topic::create(['title' => "Talk $i", 'consultant_id' => $consultant->id, 'tag_id' => $tag->id]);
            $offered[] = $tag->id;
        }
        [$none, $four, $full] = User::factory()->count(3)->create(['role' => User::ROLE_STUDENT]);
        foreach ([[$four, 4], [$full, 6]] as [$student, $count]) {
            foreach (range(1, $count) as $priority) {
                $student->tagPreferences()->create(['tag_id' => $offered[$priority - 1], 'priority' => $priority]);
            }
        }
        $fullBefore = $full->tagPreferences()->pluck('id')->all();

        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/students/random-selections')->assertOk();

        foreach ([$none, $four, $full] as $student) {
            $preferences = $student->tagPreferences()->orderBy('priority')->get();
            $this->assertSame(range(1, 6), $preferences->pluck('priority')->all());
            $this->assertCount(6, $preferences->pluck('tag_id')->unique()->intersect($offered));
        }
        $this->assertSame(
            array_slice($offered, 0, 4),
            $four->tagPreferences()->orderBy('priority')->limit(4)->pluck('tag_id')->all()
        );
        $this->assertSame($fullBefore, $full->tagPreferences()->pluck('id')->all());
    }

    public function test_random_selections_skip_terminale_classes(): void
    {
        AppSetting::set('current_phase', 'conference');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $tag = Tag::create(['name' => 'Law', 'slug' => 'law']);
        $consultant = User::factory()->create(['role' => User::ROLE_CONSULTANT]);
        Topic::create(['title' => 'Talk', 'consultant_id' => $consultant->id, 'tag_id' => $tag->id]);
        $terminale = User::factory()->create(['role' => User::ROLE_STUDENT, 'class' => 'T2']);
        $premiere = User::factory()->create(['role' => User::ROLE_STUDENT, 'class' => '1B']);

        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/students/random-selections')->assertOk();

        $this->assertSame(0, $terminale->tagPreferences()->count());
        $this->assertSame(1, $premiere->tagPreferences()->count());
    }

    public function test_random_selections_keep_existing_choices_when_no_tag_is_offered(): void
    {
        AppSetting::set('current_phase', 'conference');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $tag = Tag::create(['name' => 'No talks', 'slug' => 'no-talks']);
        $student = User::factory()->create(['role' => User::ROLE_STUDENT]);
        $student->tagPreferences()->create(['tag_id' => $tag->id, 'priority' => 1]);

        $this->actingAs($admin, 'sanctum')->postJson('/api/admin/students/random-selections')->assertStatus(422);

        $this->assertSame(1, $student->tagPreferences()->count());
    }

    public function test_random_selections_are_refused_before_the_selection_phase_is_over(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        foreach (['preparation', 'selection'] as $phase) {
            AppSetting::set('current_phase', $phase);

            $this->actingAs($admin, 'sanctum')->postJson('/api/admin/students/random-selections')->assertForbidden();
        }
    }

    public function test_non_admin_cannot_assign_random_selections(): void
    {
        $student = User::factory()->create(['role' => User::ROLE_STUDENT]);

        $this->actingAs($student, 'sanctum')->postJson('/api/admin/students/random-selections')->assertForbidden();
    }
}
