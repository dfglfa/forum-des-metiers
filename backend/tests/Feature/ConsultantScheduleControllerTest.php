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

class ConsultantScheduleControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_speaker_sees_their_sessions_with_room_and_attending_students(): void
    {
        AppSetting::set('current_phase', 'conference');
        [$first, $second, $third] = SlotOption::where('kind', 'presentation')->orderBy('start_time')->get()->all();
        $law = Tag::create(['name' => 'Law', 'slug' => 'law']);
        $law->forceFill(['room' => 'A1'])->save();
        $speaker = User::factory()->create(['role' => User::ROLE_CONSULTANT]);
        Topic::create([
            'title' => 'Talk', 'consultant_id' => $speaker->id, 'tag_id' => $law->id,
            'selected_slots' => ["in_person_{$second->id}", "in_person_{$first->id}"],
        ]);
        foreach ([['Zoe', 'Zander', $first], ['Adam', 'Abel', $first], ['Not', 'There', $third]] as [$firstName, $lastName, $slot]) {
            $student = User::factory()->create(['role' => User::ROLE_STUDENT, 'first_name' => $firstName, 'last_name' => $lastName, 'class' => '12a']);
            StudentAssignment::create(['student_id' => $student->id, 'tag_id' => $law->id, 'slot_option_id' => $slot->id]);
        }

        $this->actingAs($speaker->fresh(), 'sanctum')->getJson('/api/consultant/schedule')
            ->assertOk()
            ->assertExactJson([
                ['start_time' => $first->start_time, 'end_time' => $first->end_time, 'topic' => 'Law', 'room' => 'A1', 'students' => [
                    ['first_name' => 'Adam', 'last_name' => 'Abel', 'class' => '12a', 'is_participating' => true],
                    ['first_name' => 'Zoe', 'last_name' => 'Zander', 'class' => '12a', 'is_participating' => true],
                ]],
                ['start_time' => $second->start_time, 'end_time' => $second->end_time, 'topic' => 'Law', 'room' => 'A1', 'students' => []],
            ]);

        AppSetting::set('current_phase', 'selection');
        $this->actingAs($speaker->fresh(), 'sanctum')->getJson('/api/consultant/schedule')->assertOk()->assertExactJson([]);
    }

    public function test_students_cannot_read_the_attendance_lists(): void
    {
        AppSetting::set('current_phase', 'conference');
        $student = User::factory()->create(['role' => User::ROLE_STUDENT]);

        $this->actingAs($student, 'sanctum')->getJson('/api/consultant/schedule')->assertForbidden();
    }
}
