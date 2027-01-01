<?php

namespace App\Http\Controllers;

use App\Models\SlotOption;
use App\Models\StudentAssignment;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminScheduleController extends Controller
{
    /** Which speakers are in which topic (tag) at which presentation slot. */
    public function show(): JsonResponse
    {
        $slots = SlotOption::where('kind', SlotOption::KIND_PRESENTATION)
            ->orderBy('start_time')
            ->get(['id', 'start_time', 'end_time']);

        $speakers = User::where('role', User::ROLE_CONSULTANT)
            ->where('is_participating', true)
            ->with(['consultantProfile', 'topics'])
            ->get()
            ->sortBy(fn (User $u) => mb_strtolower($u->name))
            ->values();

        $attendance = StudentAssignment::selectRaw('tag_id, slot_option_id, count(*) as students')
            ->whereHas('student', fn ($q) => $q->where('is_participating', true))
            ->groupBy('tag_id', 'slot_option_id')
            ->get()
            ->mapWithKeys(fn (StudentAssignment $a) => ["{$a->tag_id}-{$a->slot_option_id}" => (int) $a->students]);

        // Each student can name a tag only once, so preferences per tag are interested students.
        $rows = Tag::withCount(['studentPreferences' => fn ($q) => $q->whereHas('student', fn ($s) => $s->where('is_participating', true))])
            ->orderBy('name')->get()->map(function (Tag $tag) use ($slots, $speakers, $attendance) {
            $inTag = $speakers->filter(fn (User $u) => $u->topics->first()?->tag_id === $tag->id);

            return [
                'id' => $tag->id,
                'name' => $tag->name,
                'room' => $tag->room,
                'capacity' => $tag->capacity,
                'interested_count' => $tag->student_preferences_count,
                // Assigned students per slot, in the same order as "slots".
                'student_counts' => $slots->map(fn (SlotOption $slot) => $attendance->get("{$tag->id}-{$slot->id}", 0)),
                // One list of speakers per slot, in the same order as "slots".
                'speakers' => $slots->map(fn (SlotOption $slot) => $inTag
                    ->filter(fn (User $u) => in_array("in_person_{$slot->id}", $u->topics->first()->selected_slots ?? [], true))
                    ->map(fn (User $u) => $this->speakerRef($u))
                    ->values()
                ),
            ];
        });

        // Speakers who booked a slot but have no topic yet would otherwise be silently missing.
        $untagged = $speakers
            ->filter(fn (User $u) => ! empty($u->topics->first()?->selected_slots) && ! $u->topics->first()->tag_id)
            ->map(fn (User $u) => $this->speakerRef($u))
            ->values();

        return response()->json(['slots' => $slots, 'rows' => $rows, 'untagged' => $untagged]);
    }

    /** @return array{id: int, name: string} The name with the first name abbreviated ("M. Müller"). */
    private function speakerRef(User $user): array
    {
        $first = trim((string) ($user->consultantProfile?->first_name ?: $user->first_name));
        $last = trim((string) ($user->consultantProfile?->last_name ?: $user->last_name));

        // Accounts that only have a combined name: everything after the first word is the last name.
        if ($first === '' || $last === '') {
            [$first, $last] = array_pad(preg_split('/\s+/u', trim($user->name), 2), 2, '');
        }

        $name = $last === '' ? $first : mb_strtoupper(mb_substr($first, 0, 1)).'. '.$last;

        return ['id' => $user->id, 'name' => $name];
    }

    public function update(Request $request, Tag $tag): JsonResponse
    {
        $validated = $request->validate([
            'room' => ['sometimes', 'nullable', 'string', 'max:100'],
            'capacity' => ['sometimes', 'required', 'integer', 'min:1', 'max:65535'],
        ]);

        $tag->forceFill($validated)->save();

        return response()->json(['room' => $tag->room, 'capacity' => $tag->capacity]);
    }
}
