<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LinkUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class LinkSsoController extends Controller
{
    public function redirect(Request $request): RedirectResponse
    {
        $state = Str::random(40);
        $nonce = Str::random(40);
        $codeVerifier = Str::random(64);
        $codeChallenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');

        $request->session()->put([
            'p_oidc_state' => $state,
            'p_oidc_nonce' => $nonce,
            'p_oidc_code_verifier' => $codeVerifier,
        ]);

        $kc = config('yota.keycloak');
        $params = [
            'client_id' => $kc['client_id'],
            'redirect_uri' => $kc['redirect_uri'],
            'response_type' => 'code',
            'scope' => 'openid profile email',
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
            'kc_idp_hint' => $kc['idp_hint'] ?: 'google',
        ];

        return redirect()->away(sprintf('%s/realms/%s/protocol/openid-connect/auth?%s', $kc['base_url'], $kc['realm'], http_build_query($params)));
    }

    public function callback(Request $request): RedirectResponse
    {
        $expectedState = $request->session()->pull('p_oidc_state');
        $codeVerifier = $request->session()->pull('p_oidc_code_verifier');
        abort_if(! $expectedState || $request->query('state') !== $expectedState, 403, 'Invalid OIDC state.');
        abort_if(! $request->filled('code'), 400, 'Missing authorization code.');

        $kc = config('yota.keycloak');
        $tokenResponse = Http::asForm()->timeout(10)->post(
            sprintf('%s/realms/%s/protocol/openid-connect/token', $kc['base_url'], $kc['realm']),
            [
                'grant_type' => 'authorization_code',
                'client_id' => $kc['client_id'],
                'client_secret' => $kc['client_secret'],
                'redirect_uri' => $kc['redirect_uri'],
                'code' => $request->query('code'),
                'code_verifier' => $codeVerifier,
            ]
        );
        abort_unless($tokenResponse->successful(), 401);

        $accessToken = (string) ($tokenResponse->json('access_token') ?? '');
        $info = Http::withToken($accessToken)->timeout(5)
            ->get(sprintf('%s/realms/%s/protocol/openid-connect/userinfo', $kc['base_url'], $kc['realm']))
            ->throw()
            ->json();

        $user = LinkUser::updateOrCreate(
            ['email' => (string) $info['email']],
            [
                'core_user_id' => LinkUser::where('email', $info['email'])->value('core_user_id') ?? (string) Str::uuid(),
                'yota_id' => (string) ($info['yota_id'] ?? 'YT-INTERNAL'),
                'full_name' => (string) ($info['name'] ?? $info['email']),
            ]
        );

        Auth::login($user, remember: true);
        $request->session()->regenerate();
        $request->session()->put('p_oidc_sub', (string) $info['sub']);

        return redirect()->route('p.dashboard')->with('flash_success', "Masuk ke SIYOTA Short Link sebagai {$user->full_name}.");
    }

    public function demoLogin(Request $request): RedirectResponse
    {
        abort_unless(app()->environment(['local', 'testing']), 403);
        $user = LinkUser::firstOrFail();
        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->route('p.dashboard');
    }

    public function backchannelLogout(Request $request): Response
    {
        $token = (string) $request->input('logout_token', '');
        abort_if($token === '', 400);
        $parts = explode('.', $token);
        $claims = count($parts) === 3 ? (json_decode((string) base64_decode(strtr($parts[1], '-_', '+/')), true) ?? []) : [];
        if (! empty($claims['sid'])) {
            Cache::put("oidc_revoked_sid:{$claims['sid']}", true, now()->addHours(12));
        }

        return response('', 204);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('p.dashboard');
    }
}
