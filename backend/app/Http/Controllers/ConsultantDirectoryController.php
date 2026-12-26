<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

class ConsultantDirectoryController extends Controller
{
    public function index(): JsonResponse
    {
        // Only name, picture, graduation year, series and the three career sections are exposed —
        // no contact data or talk details. The talk's tag ("Thema") is added from the selection phase on. Consultants marked "not participating" are hidden.
        $showTag = ! AppSetting::isPreparationPhase();

        $consultants = User::where('role', User::ROLE_CONSULTANT)
            ->where('is_participating', true)
            ->with(['consultantProfile', 'topics.tag'])
            ->get()
            ->map(function (User $user) use ($showTag) {
                $profile = $user->consultantProfile;

                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'last_name' => $profile?->last_name,
                    'first_name' => $profile?->first_name,
                    'graduation_year' => $profile?->graduation_year,
                    'serie' => $profile?->serie,
                    'tag' => $showTag ? $user->topics->pluck('tag.name')->filter()->first() : null,
                    'career_path' => $profile?->career_path,
                    'current_situation' => $profile?->current_situation,
                    'why_this_career' => $profile?->why_this_career,
                    'profile_picture_url' => $profile?->profile_picture_url,
                ];
            });

        // Last name, then first name.
        $key = fn (?string $s) => Str::lower(Str::ascii($s ?? ''));
        $sorted = $consultants->sortBy([
            fn ($a, $b) => strcmp($key($a['last_name'] ?? $a['name']), $key($b['last_name'] ?? $b['name'])),
            fn ($a, $b) => strcmp($key($a['first_name']), $key($b['first_name'])),
        ]);

        return response()->json(
            $sorted->map(fn ($c) => collect($c)->except(['last_name', 'first_name'])->all())->values()
        );
    }
}
