<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminSpeakerRegistrationController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'speaker_registration' => ['required', 'boolean'],
        ]);

        AppSetting::set('speaker_registration', $validated['speaker_registration'] ? 'true' : 'false');

        return response()->json(['speaker_registration' => (bool) $validated['speaker_registration']]);
    }
}
