<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Concerns\StartsAuthSession;
use App\Http\Controllers\Controller;
use App\Services\AuthService;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use RuntimeException;
use Throwable;

class GoogleAuthController extends Controller
{
    use StartsAuthSession;

    public function __construct(protected SettingsService $settings, protected AuthService $auth) {}

    /**
     * Returns the Google consent-screen URL for the authorization-code flow.
     * Google redirects back to the `google_redirect_uri` setting (a frontend
     * page), which then POSTs the received `code` to /v1/auth/google.
     */
    public function redirect(): JsonResponse
    {
        $this->ensureConfigured(requireRedirect: true);

        $url = $this->driver()->stateless()->redirect()->getTargetUrl();

        return response()->json(['url' => $url]);
    }

    /**
     * Accepts either an `access_token` (Google Identity Services token client)
     * or an authorization `code` (redirect flow) and starts a session.
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'access_token' => ['required_without:code', 'nullable', 'string', 'max:4096', 'regex:/^[A-Za-z0-9._\-~+\/=]+$/'],
            'code' => ['required_without:access_token', 'nullable', 'string', 'max:2048', 'regex:/^[A-Za-z0-9._\-~+\/=]+$/'],
            'remember' => ['sometimes', 'boolean'],
        ]);

        $this->ensureConfigured(requireRedirect: $request->filled('code'));
        $this->ensureBrowserSession($request);

        try {
            if ($request->filled('access_token')) {
                $this->assertIssuedToUs((string) $request->string('access_token'));
                $googleUser = $this->driver()->userFromToken((string) $request->string('access_token'));
            } else {
                $googleUser = $this->driver()->stateless()->user();
            }
        } catch (Throwable $e) {
            report($e);

            throw ValidationException::withMessages(['google' => 'Unable to authenticate with Google.']);
        }

        $user = $this->auth->resolveGoogleUser($googleUser);

        return $this->startSession($request, $user, $request->boolean('remember'));
    }

    /**
     * An access token minted for any other Google app would also unlock /userinfo, so a site the
     * user signed in to could replay it here and log in as them. Only tokens issued to our client are accepted.
     */
    protected function assertIssuedToUs(string $accessToken): void
    {
        $clientId = (string) $this->settings->get('google_client_id');

        $response = Http::acceptJson()->timeout(15)->get('https://oauth2.googleapis.com/tokeninfo', ['access_token' => $accessToken]);

        if (! $response->successful()) {
            throw new RuntimeException('Google tokeninfo responded with HTTP '.$response->status());
        }

        if ($clientId === '' || ($response->json('aud') !== $clientId && $response->json('azp') !== $clientId)) {
            throw new RuntimeException('Google access token was issued to a different client');
        }
    }

    protected function ensureConfigured(bool $requireRedirect = false): void
    {
        abort_unless($this->auth->googleConfigured($requireRedirect), 503, 'Google login is not configured.');
    }

    protected function driver(): GoogleProvider
    {
        /** @var GoogleProvider */
        return Socialite::driver('google');
    }
}
