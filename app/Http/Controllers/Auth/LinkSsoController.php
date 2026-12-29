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
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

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
        if (! $expectedState || $request->query('state') !== $expectedState) {
            return redirect()->route('p.login')->with('flash_error', 'Sesi login kedaluwarsa (OIDC state tidak cocok). Silakan coba masuk lagi.');
        }
        if (! $request->filled('code')) {
            return redirect()->route('p.login')->with('flash_error', 'Kode otorisasi SSO tidak ditemukan.');
        }

        $kc = config('yota.keycloak');
        $tokenEndpoint = sprintf('%s/realms/%s/protocol/openid-connect/token', rtrim((string) $kc['base_url'], '/'), $kc['realm']);

        try {
            $tokenResponse = Http::asForm()->timeout(15)->post($tokenEndpoint, [
                'grant_type' => 'authorization_code',
                'client_id' => $kc['client_id'],
                'client_secret' => $kc['client_secret'],
                'redirect_uri' => $kc['redirect_uri'],
                'code' => $request->query('code'),
                'code_verifier' => $codeVerifier,
            ]);
        } catch (Throwable $e) {
            Log::error('p.siyota SSO token exchange connection failed', ['error' => $e->getMessage(), 'endpoint' => $tokenEndpoint]);

            return redirect()->route('p.dashboard')->with('flash_error', 'Gagal menghubungi YOTA Core SSO. Pastikan core.siyota.or.id aktif.');
        }

        if (! $tokenResponse->successful()) {
            Log::error('p.siyota SSO token exchange rejected', [
                'status' => $tokenResponse->status(),
                'body' => $tokenResponse->body(),
                'redirect_uri' => $kc['redirect_uri'],
            ]);

            return redirect()->route('p.dashboard')->with('flash_error', 'Autentikasi SSO ditolak oleh YOTA Core (HTTP '.$tokenResponse->status().'). Periksa KEYCLOAK_CLIENT_SECRET & REDIRECT_URI.');
        }

        $accessToken = (string) ($tokenResponse->json('access_token') ?? '');
        $idToken = (string) ($tokenResponse->json('id_token') ?? '');

        $info = [];
        try {
            $userInfoResp = Http::withToken($accessToken)->timeout(10)
                ->get(sprintf('%s/realms/%s/protocol/openid-connect/userinfo', rtrim((string) $kc['base_url'], '/'), $kc['realm']));
            if ($userInfoResp->successful() && is_array($userInfoResp->json())) {
                $info = $userInfoResp->json();
            }
        } catch (Throwable $e) {
            Log::warning('p.siyota SSO userinfo failed, falling back to id_token', ['error' => $e->getMessage()]);
        }

        // Fallback decode id_token JWT bila /userinfo tidak mengembalikan email
        if (empty($info['email']) && substr_count($idToken, '.') === 2) {
            $parts = explode('.', $idToken);
            $decoded = json_decode((string) base64_decode(strtr($parts[1], '-_', '+/')), true);
            if (is_array($decoded)) {
                $info = array_merge($decoded, $info);
            }
        }

        $email = strtolower(trim((string) ($info['email'] ?? '')));
        if ($email === '') {
            Log::error('p.siyota SSO missing email in userinfo/id_token', ['info' => $info]);

            return redirect()->route('p.dashboard')->with('flash_error', 'Data email tidak ditemukan dari YOTA Core SSO.');
        }

        $sub = (string) ($info['sub'] ?? '');
        $existingCoreId = LinkUser::where('email', $email)->value('core_user_id');
        $coreUserId = $existingCoreId ?: (Str::isUuid($sub) ? $sub : (string) Str::uuid());

        $user = LinkUser::updateOrCreate(
            ['email' => $email],
            [
                'core_user_id' => $coreUserId,
                'yota_id' => (string) ($info['yota_id'] ?? 'YT-INTERNAL'),
                'full_name' => (string) ($info['name'] ?? $email),
            ]
        );

        Auth::login($user, remember: true);
        $request->session()->regenerate();
        if ($sub !== '') {
            $request->session()->put('p_oidc_sub', $sub);
        }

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
