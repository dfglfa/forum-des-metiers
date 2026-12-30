<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\ConsultantProfile;
use App\Models\SlotOption;
use App\Models\StudentAssignment;
use App\Models\Tag;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentScheduleControllerTest extends TestCase
{
    use RefreshDatabase;

    private function speaker(string $first, string $last, Tag $tag, SlotOption $slot, bool $participating = true): int
    {
        $user = User::factory()->create(['role' => User::ROLE_CONSULTANT, 'is_participating' => $participating]);
        ConsultantProfile::create(['user_id' => $user->id, 'first_name' => $first, 'last_name' => $last]);
        Topic::create(['title' => 'Talk', 'consultant_id' => $user->id, 'tag_id' => $tag->id, 'selected_slots' => ["in_person_{$slot->id}"]]);

        return $user->id;
    }

    public function test_student_sees_their_own_talks_with_time_room_and_speakers(): void
    {
        AppSetting::set('current_phase', 'conference');
        [$first, $second] = SlotOption::where('kind', 'presentation')->orderBy('start_time')->get()->all();
        $law = Tag::create(['name' => 'Law', 'slug' => 'law']);
        $law->forceFill(['room' => 'A1'])->save();
        $art = Tag::create(['name' => 'Art', 'slug' => 'art']);
        $anna = $this->speaker('Anna', 'Adler', $law, $first);
        $this->speaker('Sick', 'Speaker', $law, $first, participating: false);
        $this->speaker('Other', 'Time', $law, $second);
        $berta = $this->speaker('Berta', 'Braun', $art, $second);

        [$student, $other] = User::factory()->count(2)->create(['role' => User::ROLE_STUDENT]);
        StudentAssignment::create(['student_id' => $student->id, 'tag_id' => $art->id, 'slot_option_id' => $second->id]);
        StudentAssignment::create(['student_id' => $student->id, 'tag_id' => $law->id, 'slot_option_id' => $first->id]);
        StudentAssignment::create(['student_id' => $other->id, 'tag_id' => $art->id, 'slot_option_id' => $first->id]);

        $student->tagPreferences()->create(['tag_id' => $art->id, 'priority' => 1]);

        $this->actingAs($student, 'sanctum')->getJson('/api/student/schedule')
            ->assertOk()
            ->assertExactJson([
                ['start_time' => $first->start_time, 'end_time' => $first->end_time, 'topic' => 'Law', 'priority' => null, 'room' => 'A1', 'speakers' => ['Anna Adler'], 'speaker_ids' => [$anna]],
                ['start_time' => $second->start_time, 'end_time' => $second->end_time, 'topic' => 'Art', 'priority' => 1, 'room' => null, 'speakers' => ['Berta Braun'], 'speaker_ids' => [$berta]],
            ]);

        AppSetting::set('current_phase', 'selection');
        $this->actingAs($student, 'sanctum')->getJson('/api/student/schedule')->assertOk()->assertExactJson([]);
    }
}
