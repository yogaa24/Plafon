<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|string',
            'password' => 'required|string'
        ]);

        $input = trim($request->input('email'));
        $password = $request->input('password');

        // 1. Cek login kecocokan langsung (misal username 'direktur2' atau email persis)
        if (Auth::attempt(['email' => $input, 'password' => $password])) {
            $request->session()->regenerate();
            return redirect()->intended('/');
        }

        // 2. Jika input tanpa domain '@', coba tambahkan '@kiu.com'
        if (!str_contains($input, '@')) {
            if (Auth::attempt(['email' => $input . '@kiu.com', 'password' => $password])) {
                $request->session()->regenerate();
                return redirect()->intended('/');
            }
        }

        return back()->withErrors([
            'email' => 'Username/Email atau password salah.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        $expired = $request->has('session_expired');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($expired) {
            return redirect('/login')->with('warning', 'Sesi Anda telah berakhir setelah 15 menit tidak ada aktivitas. Silakan login kembali.');
        }

        return redirect('/login');
    }

    /**
     * SSO login otomatis dari KARISMA ERP lalu arahkan ke form Open Plafon customer.
     */
    public function ssoOpenPlafon(Request $request)
    {
        $secret = (string) config('services.sso.secret');
        $kodeCustomer = strtoupper(trim((string) $request->query('kode_customer', '')));
        $salesName = trim((string) $request->query('sales_name', ''));
        $erpUsername = trim((string) $request->query('erp_username', ''));
        $ts = (int) $request->query('ts', 0);
        $sig = (string) $request->query('sig', '');

        // Validasi konfigurasi dan masa berlaku token (maksimal 5 menit)
        if ($secret === '' || $kodeCustomer === '' || $ts <= 0 || $sig === '') {
            return redirect('/login')->withErrors(['email' => 'Parameter SSO tidak lengkap.']);
        }

        if (abs(time() - $ts) > 300) {
            return redirect('/login')->withErrors(['email' => 'Sesi tautan SSO sudah kedaluwarsa. Silakan klik ulang dari ERP.']);
        }

        $payload = $kodeCustomer . '|' . $salesName . '|' . $erpUsername . '|' . $ts;
        $expectedSig = hash_hmac('sha256', $payload, $secret);

        if (!hash_equals($expectedSig, $sig)) {
            return redirect('/login')->withErrors(['email' => 'Signature SSO tidak valid.']);
        }

        // Cari customer berdasarkan kode_customer
        $customer = Customer::whereRaw('UPPER(TRIM(kode_customer)) = ?', [$kodeCustomer])->first();
        if (!$customer) {
            return redirect('/login')->withErrors([
                'email' => "Customer dengan kode {$kodeCustomer} belum terdaftar di sistem Plafon.",
            ]);
        }

        // Tentukan user sales di aplikasi Plafon agar lolos hak akses createOpenPlafon
        $user = $customer->sales_id ? User::find($customer->sales_id) : null;

        if (!$user && $salesName !== '') {
            $user = User::where('role', 'sales')
                ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($salesName)])
                ->first();
        }

        if (!$user && $erpUsername !== '') {
            $user = User::where('role', 'sales')
                ->where(function ($query) use ($erpUsername) {
                    $query->whereRaw('LOWER(email) = ?', [strtolower($erpUsername)])
                          ->orWhereRaw('LOWER(email) = ?', [strtolower($erpUsername . '@kiu.com')]);
                })
                ->first();
        }

        if (!$user) {
            return redirect('/login')->withErrors([
                'email' => "Akun sales untuk customer {$kodeCustomer} belum terhubung di sistem Plafon.",
            ]);
        }

        // Login otomatis ke sesi Laravel
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('submissions.create-open-plafon', ['customer' => $customer->id]);
    }

    /**
     * SSO login otomatis dari dashboard KARISMA ERP lalu arahkan sesuai role (Sales / Approver 1-6).
     */
    public function ssoDashboard(Request $request)
    {
        $secret = (string) (config('services.portal_sso.client_secret') ?: config('services.sso.secret'));
        $erpUsername = trim((string) $request->input('erp_username', ''));
        $erpName = trim((string) $request->input('erp_name', ''));
        $erpJobdesk = strtoupper(trim((string) $request->input('erp_jobdesk', '')));
        $ts = (int) $request->input('ts', 0);
        $sig = (string) $request->input('sig', '');

        if ($secret === '' || $erpUsername === '' || $ts <= 0 || $sig === '') {
            return redirect('/login')->withErrors(['email' => 'Parameter SSO tidak lengkap.']);
        }

        if (abs(time() - $ts) > 300) {
            return redirect('/login')->withErrors(['email' => 'Sesi tautan SSO sudah kedaluwarsa. Silakan klik ulang dari ERP.']);
        }

        $payload = $erpUsername . '|' . $erpName . '|' . $erpJobdesk . '|' . $ts;
        $expectedSig = hash_hmac('sha256', $payload, $secret);

        if (!hash_equals($expectedSig, $sig)) {
            return redirect('/login')->withErrors(['email' => 'Signature SSO tidak valid.']);
        }

        $user = $this->resolveSsoDashboardUser($erpUsername, $erpName, $erpJobdesk);
        if (!$user) {
            return redirect('/login')->withErrors([
                'email' => "Akun ERP ({$erpUsername}) belum terhubung dengan user di sistem Plafon.",
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home');
    }

    private function resolveSsoDashboardUser(string $erpUsername, string $erpName, string $erpJobdesk): ?User
    {
        $uname = strtolower($erpUsername);
        $nameLower = strtolower($erpName);

        // 0. Admin ERP: arahkan ke akun monitoring (direktur) agar bisa memantau seluruh pengajuan
        if (
            $uname === 'admin'
            || in_array($erpJobdesk, ['ADMIN', 'SUPER ADMIN', 'SUPERADMIN', 'ADMINICS'], true)
        ) {
            return User::where('role', 'direktur')->first()
                ?? User::where('role', 'approver6')->first()
                ?? User::where('role', 'viewer')->first()
                ?? User::where('role', 'sales')->where('email', 'others@kiu.com')->first();
        }

        // 1. Approver Level 6: direktur1, direktur2, direktur3 atau jobdesk direktur
        if (
            in_array($uname, ['direktur1', 'direktur2', 'direktur3'], true)
            || in_array($erpJobdesk, ['DIREKTURUTAMA', 'DIREKTUR UTAMA', 'DIREKTUR', 'DIREKSI'], true)
        ) {
            return User::where('role', 'approver6')->first();
        }

        // 2. Approver Level 5: Manager Operasional (Diana)
        if (
            in_array($erpJobdesk, ['DIREKTUROP', 'MT DIREKTUR OPERASIONAL', 'MANAGER OPERASIONAL'], true)
            || $uname === 'diana'
            || ($nameLower !== '' && preg_match('/\bdiana\b/i', $nameLower))
        ) {
            return User::where('role', 'approver5')->first();
        }

        // 3. Approver Level 4: Manager Keuangan & Sales (Vita)
        if (
            in_array($erpJobdesk, ['KADEPKS', 'KADEPSC', 'MT KADEP KEUANGAN & SALES', 'KADEP KEUANGAN'], true)
            || $uname === 'vita'
            || ($nameLower !== '' && preg_match('/\bvita\b/i', $nameLower))
        ) {
            return User::where('role', 'approver4')->first();
        }

        // 4. Approver Level 3: Manager Keuangan (Fairin)
        if (
            in_array($erpJobdesk, ['MANAGERTC', 'MT MANAGER KEUANGAN', 'MANAGER KEUANGAN'], true)
            || $uname === 'fairin'
            || ($nameLower !== '' && preg_match('/\bfairin\b/i', $nameLower))
        ) {
            return User::where('role', 'approver3')->first();
        }

        // 5. Approver Level 2: TC (banyak orang di level 2)
        if (
            in_array($erpJobdesk, ['COLLECTION', 'TEAM COLLECTION', 'MT TEAM COLLECTION', 'KOLEKTOR'], true)
            || str_starts_with($uname, 'kiutc')
        ) {
            return $this->matchUserInRole('approver2', $uname, $nameLower)
                ?? User::where('role', 'approver2')->first();
        }

        // 6. Approver Level 1: Manager SC (Evi)
        if (
            in_array($erpJobdesk, ['MANAGERSC', 'MNGSC', 'MANAGER SC', 'MANAGER SALES COUNTER'], true)
            || $uname === 'evi'
            || ($nameLower !== '' && preg_match('/\bevi\b/i', $nameLower))
        ) {
            return User::where('role', 'approver1')->first();
        }

        // 7. Sales: cocokkan username/nama ke role sales, fallback ke others@kiu.com untuk role sales ERP
        $salesUser = $this->matchUserInRole('sales', $uname, $nameLower);
        if ($salesUser) {
            return $salesUser;
        }

        $salesJobdesks = [
            'SC', 'KIUSCC', 'SALESCOUNTER', 'SALES COUNTER', 'MT SALES COUNTER',
            'SALES', 'SALESONLINE', 'ADMINSC', 'ADMSC', 'ADMIN SALES COUNTER',
            'MT ADMIN SALES COUNTER', 'LOBY', 'SALESLOBY', 'ADMINLOBY',
        ];
        if (in_array($erpJobdesk, $salesJobdesks, true)) {
            return User::where('role', 'sales')->where('email', 'others@kiu.com')->first()
                ?? User::where('role', 'sales')->first();
        }

        return null;
    }

    private function matchUserInRole(string $role, string $uname, string $nameLower): ?User
    {
        if ($uname !== '') {
            $byEmail = User::where('role', $role)
                ->where(function ($query) use ($uname) {
                    $query->whereRaw('LOWER(email) = ?', [$uname])
                          ->orWhereRaw('LOWER(email) = ?', [$uname . '@kiu.com']);
                })
                ->first();
            if ($byEmail) {
                return $byEmail;
            }
        }

        if ($nameLower !== '') {
            $candidates = User::where('role', $role)->get();
            foreach ($candidates as $candidate) {
                $candName = strtolower(trim($candidate->name));
                $shortName = trim(str_replace('tc -', '', $candName));
                if ($candName === $nameLower || ($shortName !== '' && str_contains($nameLower, $shortName))) {
                    return $candidate;
                }
            }
        }

        return null;
    }
}
