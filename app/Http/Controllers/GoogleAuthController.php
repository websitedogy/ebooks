<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class GoogleAuthController extends Controller
{
    public function redirect(Request $request): RedirectResponse
    {
        $clientId = trim((string) config('services.google.client_id'));
        $clientSecret = trim((string) config('services.google.client_secret'));
        $redirectTarget = $this->safeRedirectPath($request->query('redirect'));

        if ($clientId === '' || $clientSecret === '') {
            return redirect($redirectTarget ?: route('home'))
                ->with('status', 'Google Sign-In is not configured yet. Set GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET in .env.');
        }

        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);
        if ($redirectTarget !== null) {
            $request->session()->put('google_oauth_redirect', $redirectTarget);
        }

        $query = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $this->callbackUrl(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.$query);
    }

    public function callback(Request $request): RedirectResponse
    {
        $expectedState = (string) $request->session()->pull('google_oauth_state', '');
        $redirectTarget = $this->safeRedirectPath($request->session()->pull('google_oauth_redirect'));
        $code = (string) $request->query('code', '');
        $state = (string) $request->query('state', '');

        if ($expectedState === '' || ! hash_equals($expectedState, $state) || $code === '') {
            return redirect($redirectTarget ?: route('home'))
                ->with('status', 'Google Sign-In could not be verified. Please try again.');
        }

        $clientId = trim((string) config('services.google.client_id'));
        $clientSecret = trim((string) config('services.google.client_secret'));
        if ($clientId === '' || $clientSecret === '') {
            return redirect($redirectTarget ?: route('home'))
                ->with('status', 'Google Sign-In is not configured yet.');
        }

        $tokenResponse = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
            'code' => $code,
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'redirect_uri' => $this->callbackUrl(),
            'grant_type' => 'authorization_code',
        ]);

        $accessToken = (string) $tokenResponse->json('access_token', '');
        if (! $tokenResponse->ok() || $accessToken === '') {
            return redirect($redirectTarget ?: route('home'))
                ->with('status', 'Google Sign-In failed while exchanging authorization code.');
        }

        $profileResponse = Http::withToken($accessToken)->timeout(15)->get('https://openidconnect.googleapis.com/v1/userinfo');
        $profile = $profileResponse->json();
        if (! $profileResponse->ok() || ! is_array($profile)) {
            return redirect($redirectTarget ?: route('home'))
                ->with('status', 'Google Sign-In could not load your Google profile.');
        }

        $sub = trim((string) ($profile['sub'] ?? ''));
        $email = strtolower(trim((string) ($profile['email'] ?? '')));
        $verified = filter_var($profile['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
        if ($sub === '' || $email === '' || ! $verified) {
            return redirect($redirectTarget ?: route('home'))
                ->with('status', 'A verified Google email address is required to continue.');
        }

        $user = $this->resolveGoogleUser(
            $sub,
            $email,
            trim((string) ($profile['name'] ?? '')) ?: Str::before($email, '@'),
            $this->safeAvatarUrl($profile['picture'] ?? null),
        );

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect($redirectTarget ?: route('home'));
    }

    public function oneTap(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'credential' => ['required', 'string', 'max:4096'],
        ]);

        $clientId = trim((string) config('services.google.client_id'));
        if ($clientId === '') {
            return response()->json(['message' => 'Google Sign-In is not configured yet.'], 503);
        }

        $tokenInfo = Http::timeout(15)->get('https://oauth2.googleapis.com/tokeninfo', [
            'id_token' => $validated['credential'],
        ]);
        $payload = $tokenInfo->json();

        if (! $tokenInfo->ok() || ! is_array($payload)) {
            return response()->json(['message' => 'Invalid Google credential.'], 422);
        }

        $issuer = (string) ($payload['iss'] ?? '');
        $verified = filter_var($payload['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $expiresAt = (int) ($payload['exp'] ?? 0);
        $sub = trim((string) ($payload['sub'] ?? ''));
        $email = strtolower(trim((string) ($payload['email'] ?? '')));

        if (
            ($payload['aud'] ?? null) !== $clientId
            || ! in_array($issuer, ['https://accounts.google.com', 'accounts.google.com'], true)
            || ! $verified
            || $expiresAt <= time()
            || $sub === ''
            || $email === ''
        ) {
            return response()->json(['message' => 'Google credential verification failed.'], 422);
        }

        $user = $this->resolveGoogleUser(
            $sub,
            $email,
            trim((string) ($payload['name'] ?? '')) ?: Str::before($email, '@'),
            $this->safeAvatarUrl($payload['picture'] ?? null),
        );

        Auth::login($user, true);
        $request->session()->regenerate();

        return response()->json([
            'data' => [
                'authenticated' => true,
                'user' => [
                    'name' => $user->name,
                    'email' => $user->email,
                    'avatar_url' => $user->avatar_url,
                    'is_admin' => (bool) $user->is_admin,
                ],
                'csrf_token' => csrf_token(),
            ],
        ]);
    }

    private function resolveGoogleUser(string $googleId, string $email, string $name, ?string $avatarUrl): User
    {
        $user = User::query()
            ->where('google_id', $googleId)
            ->orWhere('email', $email)
            ->first();

        if ($user) {
            $user->forceFill([
                'google_id' => $user->google_id ?: $googleId,
                'avatar_url' => $avatarUrl ?: $user->avatar_url,
                'email_verified_at' => $user->email_verified_at ?: now(),
                'name' => $user->name ?: $name,
                'updated_at' => now(),
            ])->save();

            return $user;
        }

        return User::create([
            'name' => Str::limit($name, 120, ''),
            'email' => $email,
            'google_id' => $googleId,
            'avatar_url' => $avatarUrl,
            'email_verified_at' => now(),
            'password' => Hash::make(Str::random(40)),
        ]);
    }

    private function callbackUrl(): string
    {
        $configured = trim((string) config('services.google.redirect'));

        return $configured !== '' ? $configured : route('auth.google.callback');
    }

    private function safeRedirectPath(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $path = trim($value);
        if ($path === '' || ! str_starts_with($path, '/') || str_starts_with($path, '//')) {
            return null;
        }

        return $path;
    }

    private function safeAvatarUrl(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $url = trim($value);
        if ($url === '' || ! str_starts_with($url, 'https://')) {
            return null;
        }

        return Str::limit($url, 2048, '');
    }
}
