<?php

namespace Tests\Feature;

use App\Http\Controllers\AdminStudentSchedulePdfController;
use App\Models\SlotOption;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminStudentSchedulePdfTest extends TestCase
{
    use RefreshDatabase;

    private function student(string $class, string $last, bool $participating = true): User
    {
        return User::factory()->create([
            'role' => User::ROLE_STUDENT, 'class' => $class, 'first_name' => 'Kim', 'last_name' => $last,
            'is_participating' => $participating,
        ]);
    }

    public function test_students_are_sorted_by_class_and_name_with_topics_in_slot_order(): void
    {
        [$first, $second] = SlotOption::where('kind', 'presentation')->orderBy('start_time')->get()->all();
        $law = Tag::create(['name' => 'Law', 'slug' => 'law']);
        $law->forceFill(['room' => 'A1'])->save();

        $this->student('10', 'Abel');
        $this->student('2', 'Zander', participating: false);
        $this->student('2', 'Ärger')->assignments()->create(['tag_id' => $law->id, 'slot_option_id' => $second->id]);

        $data = app(AdminStudentSchedulePdfController::class)->data();
        $rows = array_merge(...$data['classes']);

        $this->assertSame(['Ärger', 'Zander', 'Abel'], array_column($rows, 'last_name'));
        $this->assertSame([false, true, false], array_column($rows, 'absent'));
        $this->assertSame([null, ['topic' => 'Law', 'room' => 'A1'], null, null], $rows[0]['sessions']);
    }

    public function test_admin_downloads_the_pdf(): void
    {
        $this->student('2', 'Abel');
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $response = $this->actingAs($admin, 'sanctum')->get('/api/admin/students/schedule-pdf');

        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }
}
