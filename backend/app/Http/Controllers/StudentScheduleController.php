<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\StudentAssignment;
use App\Models\Topic;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentScheduleController extends Controller
{
    /** The student's assigned talks in order of time; empty before the conference phase. */
    public function show(Request $request): JsonResponse
    {
        if (! AppSetting::isConferencePhase()) {
            return response()->json([]);
        }

        $assignments = $request->user()->assignments()
            ->with(['tag', 'slotOption'])
            ->get()
            ->sortBy(fn (StudentAssignment $a) => $a->slotOption->start_time)
            ->values();

        // The student's own choices, most preferred first: position 0 is their priority 1.
        $choices = $request->user()->tagPreferences()->orderBy('priority')->pluck('tag_id');

        $topics = Topic::whereIn('tag_id', $assignments->pluck('tag_id'))
            ->whereHas('consultant', fn ($q) => $q->where('is_participating', true))
            ->with('consultant.consultantProfile')
            ->get();

        // Who holds this particular session: the topic's speakers who signed up for its slot.
        $speakers = fn (StudentAssignment $a) => $topics
            ->filter(fn (Topic $topic) => $topic->tag_id === $a->tag_id
                && in_array("in_person_{$a->slot_option_id}", $topic->selected_slots ?? [], true))
            ->map(fn (Topic $topic) => $topic->consultant)
            ->sortBy('name')
            ->values();

        return response()->json($assignments->map(fn (StudentAssignment $a) => [
            'start_time' => $a->slotOption->start_time,
            'end_time' => $a->slotOption->end_time,
            'topic' => $a->tag->name,
            // Null for a topic the student had not chosen.
            'priority' => ($position = $choices->search($a->tag_id)) === false ? null : $position + 1,
            'room' => $a->tag->room,
            'speakers' => $speakers($a)->pluck('name'),
            'speaker_ids' => $speakers($a)->pluck('id'),
        ]));
    }
}
