<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class GuestLoginController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string'],
        ]);

        $guest = User::where('role', User::ROLE_GUEST)->first();

        if (! $guest?->password || ! Hash::check($validated['password'], $guest->password)) {
            throw ValidationException::withMessages([
                'password' => [__('messages.credentials_incorrect')],
            ]);
        }

        $guest->recordLogin();

        $token = $guest->createToken('guest-token', ['role:guest'])->plainTextToken;

        return response()->json(['token' => $token, 'user' => $guest]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => __('messages.logged_out')]);
    }

    public function me(Request $request): JsonResponse
    {
        abort_unless($request->user()->isGuest(), 403, __('messages.forbidden'));

        return response()->json($request->user());
    }
}
