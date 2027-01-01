<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\SlotOption;
use App\Models\StudentAssignment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConsultantScheduleController extends Controller
{
    /**
     * The sessions the speaker signed up for, with room and attending students. Empty before the
     * conference phase and for speakers who are not participating or have no topic yet.
     */
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isConsultant(), 403, __('messages.forbidden'));

        $topic = $user->topics()->with('tag')->first();

        if (! AppSetting::isConferencePhase() || ! $user->is_participating || ! $topic?->tag) {
            return response()->json([]);
        }

        $slots = SlotOption::where('kind', SlotOption::KIND_PRESENTATION)
            ->orderBy('start_time')
            ->get()
            ->filter(fn (SlotOption $slot) => in_array("in_person_{$slot->id}", $topic->selected_slots ?? [], true))
            ->values();

        $assignments = StudentAssignment::where('tag_id', $topic->tag_id)->with('student')->get();

        return response()->json($slots->map(fn (SlotOption $slot) => [
            'start_time' => $slot->start_time,
            'end_time' => $slot->end_time,
            'topic' => $topic->tag->name,
            'room' => $topic->tag->room,
            // Speakers of the same topic and slot share the room, so they see the same students.
            'students' => $assignments
                ->where('slot_option_id', $slot->id)
                ->map(fn (StudentAssignment $a) => $this->studentRef($a->student))
                ->sortBy(fn (array $s) => mb_strtolower("{$s['last_name']} {$s['first_name']}"))
                ->values(),
        ]));
    }

    /** @return array{first_name: ?string, last_name: string, class: ?string, is_participating: bool} */
    private function studentRef(User $student): array
    {
        return [
            'first_name' => $student->first_name,
            // Accounts that only have a combined name.
            'last_name' => $student->last_name ?: $student->name,
            'class' => $student->class,
            'is_participating' => $student->is_participating,
        ];
    }
}
