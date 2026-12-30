<?php

namespace Tests\Feature;

use App\Http\Controllers\AdminSpeakerHandoutsPdfController;
use App\Models\AppSetting;
use App\Models\SlotOption;
use App\Models\Tag;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSpeakerHandoutsPdfTest extends TestCase
{
    use RefreshDatabase;

    private function speaker(string $first, string $last, ?Tag $tag, array $slots, bool $participating = true): User
    {
        $user = User::factory()->create([
            'name' => "{$first} {$last}",
            'role' => User::ROLE_CONSULTANT,
            'is_participating' => $participating,
        ]);
        $user->consultantProfile()->create(['first_name' => $first, 'last_name' => $last, 'graduation_year' => 2010]);
        Topic::create(['title' => $last, 'consultant_id' => $user->id, 'tag_id' => $tag?->id, 'selected_slots' => $slots]);

        return $user;
    }

    private function student(int $i, Tag $tag, SlotOption $slot): void
    {
        User::factory()->create([
            'name' => "Student {$i}", 'first_name' => 'Maximilian', 'last_name' => sprintf('Mustermann-%02d', $i),
            'class' => '2nde 3', 'role' => User::ROLE_STUDENT,
        ])->assignments()->create(['tag_id' => $tag->id, 'slot_option_id' => $slot->id]);
    }

    private function download(): string
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        return $this->actingAs($admin, 'sanctum')->get('/api/admin/consultants/handouts-pdf')
            ->assertOk()->assertHeader('Content-Type', 'application/pdf')->getContent();
    }

    public function test_handout_data_contains_room_co_speakers_and_students_per_session(): void
    {
        AppSetting::set('event_datetime', '2027-02-19T13:00');
        $law = Tag::create(['name' => 'Recht / Droit', 'slug' => 'law']);
        $law->forceFill(['room' => 'R101'])->save();
        [$first, $second] = SlotOption::where('kind', 'presentation')->orderBy('start_time')->get()->all();

        $this->speaker('Anna', 'Adler', $law, ["in_person_{$first->id}"]);
        $this->speaker('Berta', 'Braun', $law, ["in_person_{$second->id}"]);
        $this->speaker('Sick', 'Sander', $law, ["in_person_{$first->id}"], participating: false);
        $this->speaker('No', 'Slots', $law, []);
        $reception = SlotOption::where('kind', 'reception')->first();
        $this->speaker('Only', 'Reception', $law, ["reception_{$reception->id}"]);
        $this->student(1, $law, $first);
        $this->student(2, $law, $second);

        $data = app(AdminSpeakerHandoutsPdfController::class)->data();

        $this->assertSame('19. Februar 2027', $data['eventDate']);
        $this->assertSame('13h30 - 14h20', $data['slots'][0]);
        $this->assertSame(['Anna Adler', 'Berta Braun'], $data['speakers']->pluck('name')->all());

        $anna = $data['speakers'][0];
        $this->assertSame('R101', $anna['room']);
        $this->assertSame('zusammen im Raum mit Berta Braun (Abi 2010)', $anna['roomMates']);
        $this->assertSame(['Maximilian Mustermann-01 (2nde 3)'], $anna['students'][0]);
        // Anna is not there in the second session.
        $this->assertSame([], $anna['students'][1]);
        $this->assertSame([true, false, false, false], $anna['offered']);
    }

    public function test_font_shrinks_so_that_a_long_name_fits_on_one_line(): void
    {
        $law = Tag::create(['name' => 'Law', 'slug' => 'law']);
        $slot = SlotOption::where('kind', 'presentation')->first();
        $this->speaker('Anna', 'Adler', $law, ["in_person_{$slot->id}"]);
        User::factory()->create([
            'first_name' => 'Marie-Charlotte Alexandra', 'last_name' => 'von Hohenberg-Lichtenstein',
            'class' => '2nde 3', 'role' => User::ROLE_STUDENT,
        ])->assignments()->create(['tag_id' => $law->id, 'slot_option_id' => $slot->id]);

        $speaker = app(AdminSpeakerHandoutsPdfController::class)->data()['speakers'][0];

        $this->assertLessThan(6, $speaker['fontSize']);
    }

    public function test_every_speaker_gets_two_pages_even_with_full_sessions(): void
    {
        $tag = Tag::create(['name' => 'Ingenieurwesen und Technologie / Ingénierie et technologie', 'slug' => 'eng']);
        $slots = SlotOption::where('kind', 'presentation')->get();
        $ids = $slots->map(fn (SlotOption $s) => "in_person_{$s->id}")->all();
        foreach (range(1, 6) as $i) {
            $this->speaker('Referent', "Nummer{$i}", $tag, $ids);
        }
        foreach (range(1, 35) as $i) {
            $this->student($i, $tag, $slots[0]);
        }
        $this->speaker('Ohne', 'Thema', null, $ids);

        // The page tree's /Count (dompdf also writes a "/Count 0" for the empty outline).
        $pdf = $this->download();
        if (getenv('HANDOUT_OUT')) {
            file_put_contents(getenv('HANDOUT_OUT'), $pdf);
        }
        preg_match_all('/\/Count (\d+)/', $pdf, $m);

        $this->assertSame(14, (int) max($m[1]));
    }

    public function test_non_admin_cannot_download_handouts(): void
    {
        $student = User::factory()->create(['role' => User::ROLE_STUDENT]);

        $this->actingAs($student, 'sanctum')->getJson('/api/admin/consultants/handouts-pdf')->assertForbidden();
    }
}
