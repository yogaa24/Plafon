<?php

namespace App\Http\Controllers;

use App\Models\SsoIdentity;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Throwable;

class PortalSsoController extends Controller
{
    public function redirectToPortal(Request $request)
    {
        $config = config('services.portal_sso');

        if (! $config['enabled'] || ! $config['client_id'] || ! $config['client_secret'] || ! $config['authorize_url'] || ! $config['callback_url']) {
            return redirect()->route('login')->withErrors(['email' => 'SSO Portal belum dikonfigurasi lengkap di server.']);
        }

        $state = $this->base64UrlEncode(random_bytes(32));
        $verifier = $this->base64UrlEncode(random_bytes(64));
        $challenge = $this->base64UrlEncode(hash('sha256', $verifier, true));

        $request->session()->put([
            'portal_sso_state' => $state,
            'portal_sso_verifier' => $verifier,
            'portal_sso_started_at' => time(),
        ]);

        $query = http_build_query([
            'client_id' => $config['client_id'],
            'redirect_uri' => $config['callback_url'],
            'state' => $state,
            'code_challenge' => $challenge,
            'code_challenge_method' => 'S256',
        ]);

        return redirect()->away($config['authorize_url'].'?'.$query);
    }

    public function callback(Request $request)
    {
        $config = config('services.portal_sso');
        $expectedState = (string) $request->session()->get('portal_sso_state', '');
        $verifier = (string) $request->session()->get('portal_sso_verifier', '');
        $startedAt = (int) $request->session()->get('portal_sso_started_at', 0);
        $state = (string) $request->query('state', '');
        $code = (string) $request->query('code', '');

        if ($expectedState === '' || $verifier === '' || $startedAt <= 0
            || $state === '' || ! hash_equals($expectedState, $state)
            || $code === '' || (time() - $startedAt) > 600) {
            return $this->fail($request, 'Respons SSO tidak valid atau sudah kedaluwarsa. Silakan mulai login dari Portal lagi.');
        }

        try {
            $response = Http::asForm()->acceptJson()->timeout(15)->post($config['token_url'], [
                'client_id' => $config['client_id'],
                'client_secret' => $config['client_secret'],
                'code' => $code,
                'redirect_uri' => $config['callback_url'],
                'code_verifier' => $verifier,
            ]);

            $result = $response->json();
            $data = is_array($result) ? ($result['data'] ?? null) : null;
            $claims = is_array($data) ? ($data['user'] ?? null) : null;

            if (! $response->successful() || ! is_array($result) || ($result['success'] ?? false) !== true || ! is_array($data) || ! is_array($claims)) {
                return $this->fail($request, 'Portal menolak pertukaran kode SSO. Silakan mulai login baru.');
            }

            if (($data['app_code'] ?? null) !== $config['app_code']
                || ! isset($data['state'])
                || ! hash_equals($expectedState, (string) $data['state'])) {
                return $this->fail($request, 'Respons SSO Portal tidak cocok dengan aplikasi atau sesi login ini.');
            }

            $subject = $claims['sub'] ?? null;
            $authSource = $claims['auth_source'] ?? null;
            if ((! is_string($subject) && ! is_int($subject)) || (! is_string($authSource) && ! is_int($authSource))) {
                return $this->fail($request, 'Portal tidak memberikan identitas akun yang valid.');
            }

            $user = null;
            $assignedUsername = trim((string) (
                $claims['client_account_username']
                ?? $data['client_account_username']
                ?? $result['client_account_username']
                ?? ''
            ));
            if ($assignedUsername !== '') {
                $user = $this->findUserByAssignedUsername($assignedUsername);
            }

            if (! $user && Schema::connection('mysql_sso')->hasTable('tb_sso_identity')) {
                $identity = SsoIdentity::query()
                    ->where('provider', $config['provider'])
                    ->where('auth_source', (string) $authSource)
                    ->where('external_sub', (string) $subject)
                    ->first();

                if ($identity && in_array((string) $identity->local_auth_table, ['users', 'tb_user', 'tb_users', ''], true)) {
                    $user = $identity->local_user_id ? User::find($identity->local_user_id) : null;

                    if (! $user && trim((string) $identity->local_username) !== '') {
                        $user = $this->findUserByAssignedUsername((string) $identity->local_username);
                    }
                }
            }

            if (! $user) {
                return $this->fail($request, 'Identitas Portal belum dipetakan ke akun Plafon. Tetapkan akun lokal pada Akses Aplikasi Portal atau lengkapi local_user_id/local_username pada tb_sso_identity.');
            }

            Auth::login($user);
            $request->session()->regenerate();
            $request->session()->forget(['portal_sso_state', 'portal_sso_verifier', 'portal_sso_started_at']);

            return redirect()->intended(route('home'));
        } catch (Throwable $exception) {
            report($exception);

            return $this->fail($request, 'Login SSO Portal gagal diproses. Silakan mulai login baru.');
        }
    }

    private function findUserByAssignedUsername(string $username): ?User
    {
        $normalized = mb_strtolower($username);
        $query = User::query()->whereRaw('LOWER(email) = ?', [$normalized]);

        if (! str_contains($username, '@')) {
            $query->orWhereRaw('LOWER(email) = ?', [$normalized.'@kiu.com']);
        }

        return $query->first();
    }

    private function fail(Request $request, string $message)
    {
        $request->session()->forget(['portal_sso_state', 'portal_sso_verifier', 'portal_sso_started_at']);

        return redirect()->route('login')->withErrors(['email' => $message]);
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
