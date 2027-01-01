<?php

namespace Tests\Feature;

use App\Models\SlotOption;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminStudentParticipationControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_mark_a_student_as_not_participating_and_back(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $student = User::factory()->create(['role' => User::ROLE_STUDENT]);

        foreach ([false, true] as $participating) {
            $this->actingAs($admin, 'sanctum')
                ->postJson("/api/admin/students/{$student->id}/participation", ['is_participating' => $participating])
                ->assertOk()
                ->assertJsonPath('is_participating', $participating);
        }
    }

    public function test_only_admins_can_change_participation(): void
    {
        $student = User::factory()->create(['role' => User::ROLE_STUDENT]);

        $this->actingAs($student, 'sanctum')
            ->postJson("/api/admin/students/{$student->id}/participation", ['is_participating' => false])
            ->assertForbidden();
    }

    public function test_absent_students_do_not_count_in_the_schedule(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $tag = Tag::create(['name' => 'Law', 'slug' => 'law']);
        $slot = SlotOption::where('kind', 'presentation')->orderBy('start_time')->first();

        foreach ([true, false] as $participating) {
            $student = User::factory()->create(['role' => User::ROLE_STUDENT, 'is_participating' => $participating]);
            $student->tagPreferences()->create(['tag_id' => $tag->id, 'priority' => 1]);
            $student->assignments()->create(['tag_id' => $tag->id, 'slot_option_id' => $slot->id]);
        }

        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/schedule')
            ->assertOk()
            ->assertJsonPath('rows.0.interested_count', 1)
            ->assertJsonPath('rows.0.student_counts.0', 1);
    }
}
