<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\SlotOption;
use App\Models\StudentAssignment;
use App\Models\Tag;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAssignmentControllerTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function offer(string $name): Tag
    {
        $tag = Tag::create(['name' => $name, 'slug' => $name]);
        $slots = SlotOption::where('kind', SlotOption::KIND_PRESENTATION)->pluck('id');
        Topic::create([
            'title' => $name,
            'consultant_id' => $this->user(User::ROLE_CONSULTANT)->id,
            'tag_id' => $tag->id,
            'selected_slots' => $slots->map(fn ($id) => "in_person_$id")->all(),
        ]);

        return $tag;
    }

    public function test_it_assigns_four_topics_and_replaces_them_on_the_next_run(): void
    {
        AppSetting::set('current_phase', 'conference');
        $admin = $this->user(User::ROLE_ADMIN);
        $student = $this->user(User::ROLE_STUDENT);
        foreach (['a', 'b', 'c', 'd', 'e'] as $index => $name) {
            $student->tagPreferences()->create(['tag_id' => $this->offer($name)->id, 'priority' => $index + 1]);
        }

        foreach (range(1, 2) as $run) {
            $this->actingAs($admin, 'sanctum')->postJson('/api/admin/students/assignments')
                ->assertOk()->assertJsonPath('incomplete_count', 0);
        }

        $this->assertSame(4, StudentAssignment::where('student_id', $student->id)->count());
        $this->actingAs($admin, 'sanctum')->getJson('/api/admin/students')
            ->assertOk()->assertJsonCount(4, '0.assignments')
            ->assertJsonStructure([['assignments' => [['slot_option' => ['start_time', 'end_time']]]]]);
    }

    public function test_it_is_refused_before_the_selection_phase_is_over(): void
    {
        AppSetting::set('current_phase', 'selection');

        $this->actingAs($this->user(User::ROLE_ADMIN), 'sanctum')
            ->postJson('/api/admin/students/assignments')->assertForbidden();
    }

    public function test_non_admin_cannot_assign_topics(): void
    {
        AppSetting::set('current_phase', 'conference');

        $this->actingAs($this->user(User::ROLE_STUDENT), 'sanctum')
            ->postJson('/api/admin/students/assignments')->assertForbidden();
    }
}
