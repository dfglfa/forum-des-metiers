<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Tag;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AdminController extends Controller
{
    public function students(): JsonResponse
    {
        return response()->json(
            User::where('role', User::ROLE_STUDENT)
                ->with(['tagPreferences' => fn ($q) => $q->orderBy('priority'), 'tagPreferences.tag', 'assignments.tag', 'assignments.slotOption'])
                ->get()
        );
    }

    /**
     * Fills every student's selection up to the maximum with random tags that have at least one talk
     * taking place. Tags the student chose themselves stay, ahead of the random ones. Students for whom
     * taking part is voluntary are left alone: they attend only what they picked.
     */
    public function assignRandomSelections(): JsonResponse
    {
        // Only once the selection phase is over, so nobody's own choice gets pre-empted.
        if (! AppSetting::isConferencePhase()) {
            return response()->json(['message' => __('messages.random_selections_only_after_selection_phase')], 403);
        }

        $tagIds = Tag::whereHas('topics.consultant', fn ($q) => $q->where('is_participating', true))->pluck('id');

        if ($tagIds->isEmpty()) {
            return response()->json(['message' => __('messages.no_tags_to_assign')], 422);
        }

        DB::transaction(function () use ($tagIds) {
            $students = User::where('role', User::ROLE_STUDENT)
                ->where('is_participating', true)
                ->with('tagPreferences')
                ->get();

            foreach ($students->reject->participationIsVoluntary() as $student) {
                $chosen = $student->tagPreferences;
                $missing = max(0, StudentSelectionController::MAX_SELECTIONS - $chosen->count());
                $lastPriority = (int) $chosen->max('priority');

                $student->tagPreferences()->createMany(
                    $tagIds->diff($chosen->pluck('tag_id'))->shuffle()->take($missing)->values()
                        ->map(fn (int $tagId, int $index) => ['tag_id' => $tagId, 'priority' => $lastPriority + $index + 1])
                );
            }
        });

        return response()->json(['message' => 'ok']);
    }

    public function destroyStudent(int $id): JsonResponse
    {
        // Tag preferences and schedules are removed by the foreign keys' cascade; tokens by Sanctum's
        // morph relation below, so a deleted student is logged out immediately.
        $student = User::where('role', User::ROLE_STUDENT)->findOrFail($id);

        DB::transaction(function () use ($student) {
            $student->tokens()->delete();
            $student->delete();
        });

        return response()->json(['message' => 'ok']);
    }

    public function tags(): JsonResponse
    {
        return response()->json(
            Tag::orderBy('name')->get()
        );
    }

    public function consultants(): JsonResponse
    {
        return response()->json(
            User::where('role', User::ROLE_CONSULTANT)
                ->with(['consultantProfile', 'topics.tag'])
                ->orderByRaw('email_verified_at IS NOT NULL')
                ->orderBy('created_at')
                ->get()
        );
    }

    public function consultant(int $id): JsonResponse
    {
        $consultant = User::where('role', User::ROLE_CONSULTANT)
            ->with(['consultantProfile', 'topics.tag'])
            ->findOrFail($id);

        return response()->json($consultant);
    }

    public function topics(): JsonResponse
    {
        return response()->json(
            Topic::with(['tag', 'consultant.consultantProfile'])->get()
        );
    }

    public function destroyConsultant(int $id): JsonResponse
    {
        $consultant = User::where('role', User::ROLE_CONSULTANT)
            ->with('consultantProfile')
            ->findOrFail($id);

        DB::transaction(function () use ($consultant) {
            $profile = $consultant->consultantProfile;

            if ($profile?->profile_picture_path) {
                Storage::disk('public')->delete($profile->profile_picture_path);
            }
            if ($profile?->cv_path) {
                Storage::disk('public')->delete($profile->cv_path);
            }

            // consultant_profiles, topics, time_slots and student_schedules all have
            // cascadeOnDelete foreign keys back to users.id, so this one delete removes
            // the whole dependency chain (profile, talk/topic, slots, student bookings).
            $consultant->delete();
        });

        return response()->json(['message' => __('messages.consultant_deleted')]);
    }
}
