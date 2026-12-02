# SSO Portal KARISMA ERP untuk Plafon

Integrasi mengikuti Panduan Integrasi SSO Klien Portal: Authorization Code dengan PKCE S256. Portal melakukan autentikasi; Plafon menukar code dari backend dan membuat sesi lokal sendiri.

## URL klien

```text
Launch URL: https://plafon.karismaerp.com/sso/login
Callback:   https://plafon.karismaerp.com/sso/portal/callback
Authorize:  https://portal.karismaerp.com/sso/authorize
Token:      https://portal.karismaerp.com/api/sso/token
```

Callback harus sama persis dengan yang terdaftar di Portal. Untuk development lokal, daftarkan callback HTTPS lokal/tunnel yang dapat dijangkau Portal; `127.0.0.1` tidak dapat diakses oleh browser atau server Portal.

## Environment

Isi secret pada `.env` atau secret manager server. Jangan masukkan secret asli ke Git.

```dotenv
PORTAL_SSO_ENABLED=true
PORTAL_SSO_PROVIDER=https://portal.karismaerp.com
PORTAL_SSO_APP_CODE=plafon_sales
PORTAL_SSO_CLIENT_ID=plafon_sales
PORTAL_SSO_CLIENT_SECRET=<secret dari admin Portal>
PORTAL_SSO_AUTHORIZE_URL=https://portal.karismaerp.com/sso/authorize
PORTAL_SSO_TOKEN_URL=https://portal.karismaerp.com/api/sso/token
PORTAL_SSO_CALLBACK_URL=https://plafon.karismaerp.com/sso/portal/callback
```

## Alur implementasi

`GET /sso/login` membuat `state`, PKCE verifier, dan S256 challenge acak, menyimpan state/verifier di session Laravel, lalu redirect ke endpoint authorize dengan `client_id`, `redirect_uri`, `state`, `code_challenge`, dan `code_challenge_method=S256`.

Callback GET memvalidasi state dan umur transaksi, kemudian backend Plafon mengirim POST `application/x-www-form-urlencoded` ke token endpoint dengan `client_id`, `client_secret`, `code`, `redirect_uri`, dan `code_verifier`. Plafon menerima klaim hanya bila HTTP sukses, JSON `success=true`, `data.app_code` cocok dengan `plafon_sales`, dan `data.state` cocok dengan state session.

Identitas dipetakan memakai `client_account_username` bila admin Portal menetapkannya untuk aplikasi, dengan pencocokan ke email/username lokal Plafon. Jika klaim itu tidak tersedia, Plafon mencari mapping `tb_sso_identity` berdasarkan `provider`, `auth_source`, dan `external_sub` (`sub` Portal), lalu mengambil `local_user_id` dari tabel `users`. Koneksi `mysql_sso` sengaja tidak memakai `DB_PREFIX`, karena tabel Portal bernama `tb_sso_identity` tanpa prefix sementara tabel aplikasi Plafon dapat memakai prefix. Role dan otorisasi tetap berasal dari database Plafon. Tidak ada akun yang dibuat otomatis.

Jika callback ditolak, mulai ulang login dari Portal agar mendapatkan code dan PKCE baru. Setelah mengubah `.env`, bersihkan cache konfigurasi Laravel dengan `php artisan optimize:clear`.
