<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\SlotOption;
use App\Models\Topic;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class ConsultantSessionController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json(
            $request->user()->topics()->with('tag', 'timeSlots')->first()
        );
    }

    public function update(Request $request): JsonResponse
    {
        try {
            return $this->performUpdate($request);
        } catch (ValidationException $e) {
            Log::warning('Consultant session validation failed', [
                'user_id' => $request->user()->id,
                'errors' => $e->errors(),
                'input' => $request->all(),
            ]);
            throw $e;
        } catch (Throwable $e) {
            Log::error('Consultant session update failed: '.$e->getMessage(), [
                'user_id' => $request->user()->id,
                'exception' => $e,
                'input' => $request->all(),
            ]);
            throw $e;
        }
    }

    private function performUpdate(Request $request): JsonResponse
    {
        if (AppSetting::isConferencePhase()) {
            Log::warning('Consultant session update rejected: conference phase', [
                'user_id' => $request->user()->id,
            ]);

            return response()->json(['message' => __('messages.session_locked_during_conference')], 403);
        }

        // A speaker who opts out of the forum may leave all slots empty.
        $optedOut = $request->has('is_participating') && ! $request->boolean('is_participating');

        $validated = $request->validate([
            'is_participating' => ['sometimes', 'required', 'boolean'],
            'title'          => ['sometimes', 'required', 'string', 'max:255'],
            'description'    => ['sometimes', 'nullable', 'string', 'max:200'],
            'selected_slots' => ['present', 'array', $optedOut ? 'min:0' : 'min:1'],
            'selected_slots.*' => ['required', 'string', Rule::in(SlotOption::validSlotIds())],
        ]);

        // Speakers no longer enter a title/description; the title column is NOT NULL, so a topic
        // created without one falls back to the speaker's name.
        $topic = Topic::firstOrNew(['consultant_id' => $request->user()->id]);
        if (! $topic->exists) {
            $topic->title = $request->user()->name;
        }
        $topic->fill(collect($validated)->except('is_participating')->all())->save();

        if (array_key_exists('is_participating', $validated)) {
            $request->user()->update(['is_participating' => $validated['is_participating']]);
        }

        $request->user()->recordSave();

        return response()->json($topic->fresh(['tag', 'timeSlots']));
    }
}
