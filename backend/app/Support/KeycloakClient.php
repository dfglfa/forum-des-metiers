<?php

namespace App\Support;

use Illuminate\Http\Exceptions\HttpResponseException;
use Jumbojett\OpenIDConnectClient;

/**
 * Adapts the OpenID Connect library to Laravel: state, nonce and PKCE verifier live in the Laravel
 * session instead of $_SESSION, and redirects become responses instead of header() + exit.
 */
class KeycloakClient extends OpenIDConnectClient
{
    public function __construct()
    {
        parent::__construct(
            config('keycloak.issuer'),
            config('keycloak.client_id'),
            config('keycloak.client_secret'),
        );

        $this->setRedirectURL(config('keycloak.redirect_uri'));
        $this->addScope(['profile', 'email']);
        $this->setCodeChallengeMethod('S256');
    }

    public function redirect(string $url)
    {
        throw new HttpResponseException(redirect()->away($url));
    }

    protected function startSession()
    {
    }

    protected function commitSession()
    {
    }

    protected function getSessionKey(string $key)
    {
        return session()->get($key, false);
    }

    protected function setSessionKey(string $key, $value)
    {
        session()->put($key, $value);
    }

    protected function unsetSessionKey(string $key)
    {
        session()->forget($key);
    }
}
