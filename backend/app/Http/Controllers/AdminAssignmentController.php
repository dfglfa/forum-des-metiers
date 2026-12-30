<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\SlotOption;
use App\Models\StudentAssignment;
use App\Models\Tag;
use App\Models\Topic;
use App\Models\User;
use App\Support\TopicAssigner;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AdminAssignmentController extends Controller
{
    /** Assigns every student their topics anew, replacing any earlier assignment. */
    public function store(TopicAssigner $assigner): JsonResponse
    {
        if (! AppSetting::isConferencePhase()) {
            return response()->json(['message' => __('messages.assignment_only_after_selection_phase')], 403);
        }

        $seats = $this->seats();
        if ($seats === []) {
            return response()->json(['message' => __('messages.no_sessions_to_assign')], 422);
        }

        $topicsPerStudent = (int) AppSetting::get('assigned_tags_count', 4);

        $preferences = User::where('role', User::ROLE_STUDENT)
            ->with(['tagPreferences' => fn ($q) => $q->orderBy('priority')])
            ->get()
            ->mapWithKeys(fn (User $student) => [$student->id => $student->tagPreferences->pluck('tag_id')->all()])
            ->all();

        $assigned = $assigner->assign($preferences, $seats, $topicsPerStudent);

        $now = now();
        $rows = [];
        foreach ($assigned as $studentId => $schedule) {
            foreach ($schedule as $tagId => $slotId) {
                $rows[] = [
                    'student_id' => $studentId,
                    'tag_id' => $tagId,
                    'slot_option_id' => $slotId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        DB::transaction(function () use ($rows) {
            StudentAssignment::query()->delete();
            foreach (array_chunk($rows, 500) as $chunk) {
                StudentAssignment::insert($chunk);
            }
        });

        return response()->json([
            // Students for whom there were not enough free seats.
            'incomplete_count' => count(array_filter($assigned, fn (array $s) => count($s) < $topicsPerStudent)),
        ]);
    }

    /**
     * A topic takes place in every presentation slot for which one of its participating speakers
     * signed up, with the capacity of the topic's room.
     *
     * @return array<int, array<int, int>> [tag id => [slot id => capacity]]
     */
    private function seats(): array
    {
        $slotIds = SlotOption::where('kind', SlotOption::KIND_PRESENTATION)->pluck('id');
        $capacities = Tag::pluck('capacity', 'id');

        $topics = Topic::whereNotNull('tag_id')
            ->whereHas('consultant', fn ($q) => $q->where('is_participating', true))
            ->get();

        $seats = [];
        foreach ($topics as $topic) {
            foreach ($slotIds as $slotId) {
                if (in_array("in_person_{$slotId}", $topic->selected_slots ?? [], true)) {
                    $seats[$topic->tag_id][$slotId] = (int) $capacities[$topic->tag_id];
                }
            }
        }

        return $seats;
    }
}
