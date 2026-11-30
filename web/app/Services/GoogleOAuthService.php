<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class GoogleOAuthService
{
    protected string $clientId;

    protected string $clientSecret;

    protected string $redirectUri;

    public function __construct()
    {
        $this->clientId = config('services.google.client_id', '');
        $this->clientSecret = config('services.google.client_secret', '');
        $this->redirectUri = config('services.google.redirect');
    }

    public function getRedirectUrl(string $state): string
    {
        $params = http_build_query([
            'client_id' => $this->clientId,
            'redirect_uri' => $this->redirectUri,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'access_type' => 'offline',
            'prompt' => 'select_account',
            'state' => $state,
        ]);

        return 'https://accounts.google.com/o/oauth2/v2/auth?'.$params;
    }

    public function isConfigured(): bool
    {
        return $this->clientId !== '';
    }

    public function isWebConfigured(): bool
    {
        return $this->clientId !== '' && $this->clientSecret !== '' && $this->redirectUri !== '';
    }

    public function verifyIdToken(string $idToken): ?array
    {
        $response = Http::timeout(8)->get('https://oauth2.googleapis.com/tokeninfo', [
            'id_token' => $idToken,
        ]);

        if (! $response->successful()) {
            return null;
        }

        $claims = $response->json();
        if (! is_array($claims)) {
            return null;
        }

        $issuer = $claims['iss'] ?? '';
        $email = $claims['email'] ?? '';
        $googleId = $claims['sub'] ?? '';

        if (
            ! hash_equals($this->clientId, (string) ($claims['aud'] ?? ''))
            || ! in_array($issuer, ['accounts.google.com', 'https://accounts.google.com'], true)
            || ! is_numeric($claims['exp'] ?? null)
            || (int) $claims['exp'] <= now()->timestamp
            || ! filter_var($claims['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN)
            || ! is_string($email)
            || ! filter_var($email, FILTER_VALIDATE_EMAIL)
            || ! is_string($googleId)
            || $googleId === ''
        ) {
            return null;
        }

        return [
            'google_id' => $googleId,
            'email' => strtolower($email),
            'name' => is_string($claims['name'] ?? null) ? $claims['name'] : '',
            'first_name' => is_string($claims['given_name'] ?? null) ? $claims['given_name'] : '',
            'last_name' => is_string($claims['family_name'] ?? null) ? $claims['family_name'] : '',
            'avatar' => is_string($claims['picture'] ?? null) ? $claims['picture'] : null,
        ];
    }

    public function handleCallback(string $code): ?array
    {
        $tokenResponse = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'code' => $code,
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'redirect_uri' => $this->redirectUri,
            'grant_type' => 'authorization_code',
        ]);

        if (! $tokenResponse->successful()) {
            return null;
        }

        $accessToken = $tokenResponse->json('access_token');

        $userResponse = Http::withToken($accessToken)
            ->get('https://www.googleapis.com/oauth2/v3/userinfo');

        if (! $userResponse->successful()) {
            return null;
        }

        $userData = $userResponse->json();

        if (
            ! is_array($userData)
            || ! filter_var($userData['email'] ?? null, FILTER_VALIDATE_EMAIL)
            || ! filter_var($userData['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN)
            || ! is_string($userData['sub'] ?? null)
            || $userData['sub'] === ''
        ) {
            return null;
        }

        return [
            'google_id' => $userData['sub'],
            'name' => is_string($userData['name'] ?? null) ? $userData['name'] : '',
            'first_name' => is_string($userData['given_name'] ?? null) ? $userData['given_name'] : '',
            'last_name' => is_string($userData['family_name'] ?? null) ? $userData['family_name'] : '',
            'email' => strtolower($userData['email']),
            'avatar' => is_string($userData['picture'] ?? null) ? $userData['picture'] : null,
        ];
    }
}
