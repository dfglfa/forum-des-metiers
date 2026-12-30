<?php

namespace Tests\Feature;

use App\Models\SlotOption;
use App\Models\Tag;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminScheduleControllerTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    private function speaker(string $name, ?Tag $tag, array $slots, bool $participating = true): int
    {
        $user = User::factory()->create([
            'name' => $name,
            'role' => User::ROLE_CONSULTANT,
            'is_participating' => $participating,
        ]);
        Topic::create(['title' => $name, 'consultant_id' => $user->id, 'tag_id' => $tag?->id, 'selected_slots' => $slots]);

        return $user->id;
    }

    public function test_schedule_lists_speakers_per_topic_and_presentation_slot(): void
    {
        $law = Tag::create(['name' => 'Law', 'slug' => 'law']);
        Tag::create(['name' => 'Art', 'slug' => 'art']);
        [$first, $second] = SlotOption::where('kind', 'presentation')->orderBy('start_time')->get()->all();
        $reception = SlotOption::where('kind', 'reception')->first();

        $berta = $this->speaker('Berta Braun', $law, ["in_person_{$first->id}", "reception_{$reception->id}"]);
        $anna = $this->speaker('Anna Maria Adler', $law, ["in_person_{$first->id}", "in_person_{$second->id}"]);
        $this->speaker('Sick', $law, ["in_person_{$first->id}"], participating: false);
        $untagged = $this->speaker('Untagged', null, ["in_person_{$first->id}"]);

        $a = ['id' => $anna, 'name' => 'A. Maria Adler'];
        $b = ['id' => $berta, 'name' => 'B. Braun'];

        $student = User::factory()->create(['role' => User::ROLE_STUDENT]);
        $student->tagPreferences()->create(['tag_id' => $law->id, 'priority' => 6]);
        $student->assignments()->create(['tag_id' => $law->id, 'slot_option_id' => $second->id]);

        $response = $this->actingAs($this->admin(), 'sanctum')->getJson('/api/admin/schedule');

        $response->assertOk()
            ->assertJsonCount(4, 'slots')
            ->assertJsonPath('rows.0.name', 'Art')
            ->assertJsonPath('rows.0.speakers', [[], [], [], []])
            ->assertJsonPath('rows.1.capacity', 30)
            ->assertJsonPath('rows.1.room', null)
            ->assertJsonPath('rows.0.interested_count', 0)
            ->assertJsonPath('rows.1.interested_count', 1)
            ->assertJsonPath('rows.1.student_counts', [0, 1, 0, 0])
            ->assertJsonPath('rows.1.speakers', [[$a, $b], [$a], [], []])
            ->assertJsonPath('untagged', [['id' => $untagged, 'name' => 'Untagged']]);
    }

    public function test_admin_can_set_room_and_capacity(): void
    {
        $tag = Tag::create(['name' => 'Law', 'slug' => 'law']);
        $admin = $this->admin();

        $this->actingAs($admin, 'sanctum')->putJson("/api/admin/schedule/{$tag->id}", ['room' => 'A12'])
            ->assertOk()->assertExactJson(['room' => 'A12', 'capacity' => 30]);
        $this->actingAs($admin, 'sanctum')->putJson("/api/admin/schedule/{$tag->id}", ['capacity' => 45])
            ->assertOk()->assertExactJson(['room' => 'A12', 'capacity' => 45]);
        $this->actingAs($admin, 'sanctum')->putJson("/api/admin/schedule/{$tag->id}", ['capacity' => 0])
            ->assertStatus(422);
    }

    public function test_non_admin_cannot_access_the_schedule(): void
    {
        $student = User::factory()->create(['role' => User::ROLE_STUDENT]);

        $this->actingAs($student, 'sanctum')->getJson('/api/admin/schedule')->assertForbidden();
    }
}
