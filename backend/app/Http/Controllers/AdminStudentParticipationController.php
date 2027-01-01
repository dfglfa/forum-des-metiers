<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminStudentParticipationController extends Controller
{
    public function update(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'is_participating' => ['required', 'boolean'],
        ]);

        $student = User::where('role', User::ROLE_STUDENT)->findOrFail($id);
        $student->update($validated);

        return response()->json($student->fresh());
    }
}
