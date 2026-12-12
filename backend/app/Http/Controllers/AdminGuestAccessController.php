<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminGuestAccessController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json([
            'password_set' => User::where('role', User::ROLE_GUEST)->whereNotNull('password')->exists(),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'max:255'],
        ]);

        DB::transaction(function () use ($validated) {
            $guest = User::firstOrNew(['role' => User::ROLE_GUEST]);
            $guest->fill(['name' => 'Gast', 'password' => $validated['password']])->save();

            // A new password locks out everyone who logged in with the old one.
            $guest->tokens()->delete();
        });

        return response()->json(['password_set' => true]);
    }
}
