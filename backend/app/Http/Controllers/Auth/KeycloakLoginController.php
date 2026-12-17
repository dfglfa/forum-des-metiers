<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\KeycloakClient;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Keycloak login, for students only: speakers have no Keycloak account. The browser goes
 * redirect -> Keycloak -> callback -> frontend, which then fetches its API token from token().
 */
class KeycloakLoginController extends Controller
{
    private const SESSION_USER = 'keycloak_user_id';

    public function redirect(): RedirectResponse
    {
        if (! $this->enabled()) {
            return $this->toFrontend('unavailable');
        }

        try {
            app(KeycloakClient::class)->authenticate(); // throws the redirect to Keycloak
        } catch (HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            Log::error('Keycloak redirect failed: '.$e->getMessage());
        }

        return $this->toFrontend('failed');
    }

    public function callback(Request $request): RedirectResponse
    {
        // Without a code, authenticate() would start a new round trip and could loop.
        if (! $this->enabled() || ! $request->filled('code')) {
            Log::warning('Keycloak callback without code', ['error' => $request->query('error')]);

            return $this->toFrontend('failed');
        }

        try {
            $client = app(KeycloakClient::class);
            $client->authenticate();
            $username = (string) $client->getVerifiedClaims('preferred_username');
        } catch (Throwable $e) {
            Log::warning('Keycloak login failed: '.$e->getMessage());

            return $this->toFrontend('failed');
        }

        // Same rule as for LDAP: Keycloak only proves who someone is. Access needs an existing
        // student record (admin import), matched by the school username.
        $user = $username === '' ? null : User::where('role', User::ROLE_STUDENT)
            ->whereRaw('LOWER(ldap_username) = ?', [mb_strtolower($username)])
            ->first();

        if (! $user) {
            Log::warning('Keycloak login without matching student', ['username' => $username]);

            return $this->toFrontend('no_access');
        }

        $request->session()->regenerate();
        $request->session()->put(self::SESSION_USER, $user->id);

        return $this->toFrontend();
    }

    /** Trades the session set up by callback() for an API token, exactly once. */
    public function token(Request $request): JsonResponse
    {
        $id = $request->session()->pull(self::SESSION_USER);
        $user = $id ? User::where('role', User::ROLE_STUDENT)->find($id) : null;

        if (! $user) {
            return response()->json(['message' => __('messages.no_access')], 401);
        }

        $user->recordLogin();
        $token = $user->createToken('student-token', ['role:student'])->plainTextToken;

        return response()->json(['token' => $token, 'user' => $user]);
    }

    private function enabled(): bool
    {
        return config('keycloak.issuer') && config('keycloak.client_id');
    }

    private function toFrontend(?string $error = null): RedirectResponse
    {
        $query = $error ? "error={$error}" : 'done=1';

        return redirect()->away(rtrim((string) config('app.frontend_url'), '/')."/keycloak?{$query}");
    }
}
