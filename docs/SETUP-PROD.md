# SETUP & DEPLOY PRODUKSI — SIJAGUNG2026 (Yii2 Advanced)

> SPBE M.2 — dokumentasi setup/deploy. Dibuat 23 Nov 2026 pasca remediasi SPBE Fase 1-4.

## Server produksi
- Host: `103.167.113.116` (BT panel, nginx, PHP-FPM 8.3 `/tmp/php-cgi-83.sock`)
- Docroot: `/www/wwwroot/sijagung.synergyinfinity.id/backend/web` (app root: satu level di atas)
- Mail: postfix lokal, mailbox `noreply@synergyinfinity.id` (DKIM/SPF/DMARC aktif — dipakai SecurityAlert::kirimEmail via fsockopen localhost:25)
- DB: `sijagung_database` (MySQL lokal, kredensial di `common/config/main-local.php`)
- Git bare repo: `synergy:/home/sijagung2026.git` (branch master)

## Struktur config (yang di-track vs milik server)
| File | Di git? | Isi |
|---|---|---|
| `common/config/main.php` | ya | aliases, cache |
| `common/config/params.php` | ya | adminEmail, version (tanpa rahasia) |
| `common/config/main-local.php` | tidak (`*main-local.php`) | DB + mailer |
| `backend/config/main.php` | ya | app config: allowActions whitelist (tanpa `v1/*`), mimin guard, csrfCookie, logVars=[], absoluteAuthTimeout 28800 |
| `backend/config/main-local.php` | tidak | cookieValidationKey — **tanpa gii/debug** (dihapus 23 Nov) |

## Keputusan arsitektur penting (23 Nov 2026)
- **Module API v1 DIHAPUS SELURUHNYA** (8 controllers) — `/v1/*` = 404. Jangan dipulihkan tanpa review keamanan (auth bypass + bocor auth_key dulu ada di sana).
- **HSTS & security headers via nginx** (`always` flag) — jangan pasang app-level `beforeSend/afterSend` (bug `getIsSecure()` pernah bikin 500 di spora).
- **Chart.js via CDN cdnjs 2.9.4 + SRI sha384** di `views/site/index.php` & `views/profil-plant/map.php` (copy lokal 2.7.2 di `web/plugins/Chart.js/` tidak dipakai lagi untuk halaman utama).
- **Upload**: whitelist via model (jpg/png/webp + MIME + 2MB) + nginx blokir eksekusi PHP di `/foto/`, `/gambar/`, `/image/` (403) — ekstensi `spbe-fase1.conf` di vhost extension dir.
- **Rotasi auth_key**: massal 155 user dilakukan 23 Nov; reset sandi juga memutar `auth_key` (ResetPasswordForm).

## Alur deploy (wajib urut)
```bash
# 1) komit & push dulu (aturan: push dulu, baru deploy)
git add -A && git commit -m "..." && git -c core.sshCommand="ssh -i ~/.ssh/id_synergy -p 22 -o BatchMode=yes" push synergy master
# 2) transfer hanya file yang berubah (tar dari daftar git diff)
tar czf /tmp/deploy.tgz <file...> && scp -i ~/.ssh/id_synergy -P 22 /tmp/deploy.tgz root@103.167.113.116:/tmp/
# 3) backup lama -> extract -> chown (owner = 1000:1000, cek /tmp/sij_owner)
ssh root@103.167.113.116 "cd /www/wwwroot/sijagung.synergyinfinity.id && tar xzf /tmp/deploy.tgz && chown -R \$(cat /tmp/sij_owner) backend common"
# 4) lint server + smoke test: /site/login 200, /site/landing 200, /gii 404, /debug 404, /v1/auth 404, /info.php 404
```

## Verifikasi pasca-deploy (smoke test baku)
| Probe | Harapan |
|---|---|
| `https://sijagung.synergyinfinity.id/site/login` | 200 |
| `https://.../site/landing` | 200 |
| `https://.../gii` & `/debug` & `/index.php/gii` | 404 |
| `https://.../v1/auth` & `/v1/kota-kabupaten?access-token=` | 404 |
| `https://.../info.php` | 404 |
| `http://...` (port 80) | 301 → HTTPS |
| Header di 404 | HSTS/XFO/XCTO/RP/PP + always |

## Infrastruktur tersisa (urusan sysadmin, 23 Nov)
- Rate-limit login di level nginx (`limit_req`)
- Izin webroot 666 → 640
- WAF / modsecurity
- SSL Labs grade A (config TLS sudah 1.2/1.3 tanpa 3DES)
- NTP server

---

## SPBE E.3 — Prosedur Rotasi Kunci Kriptografi (KeyManager)

Komponen: `common/components/KeyManager.php` + CLI `console/controllers/KeyController.php`.

| Perintah | Kapan dipakai | Efek |
|---|---|---|
| `php yii key/status` | pemantauan rutin (cron harian/mingguan) | panjang kunci + sidik jari SHA-256 + status crypto period 180 hari (peringatan H-14) |
| `php yii key/rotate-cookie-key --reason=compromised` | **kunci dicurigai bocor** (re-keying) | rotasi `cookieValidationKey` di `backend/config/main-local.php` (atomik; cadangan berkas lama 0600 + metadata sidik jari di `console/runtime/`, tanpa menyimpan nilai kunci) — semua kuki lama otomatis tidak valid, pengguna login ulang |
| `php yii key/rotate-cookie-key --reason=crypto_period` | crypto period 180 hari habis (key update) | sama dengan di atas |
| `php yii key/update-expired` | cron berkala | mencari metadata crypto period kedaluwarsa lalu merotasi (siap dijadikan cron harian) |
| `php yii key/rotate-auth-keys --userId=<id|all>` | `auth_key` user dicurigai bocor | rotasi `auth_key` (+ pencabutan sesi via SessionRegistry) |
| `php yii key/verify-kdf` | verifikasi alat | uji HKDF-SHA256 (RFC 5869) & PBKDF2-SHA256 (RFC 2898) |

Aturan main:
1. **Rotasi darurat (compromised)** boleh kapan saja; jalankan `key/status` sesudahnya untuk memastikan sidik jari berganti.
2. **Crypto period 180 hari**: `key/update-expired` dijadikan cron harian; peringatan muncul H-14.
3. Semua kunci berada di luar repositori (`main-local.php` & `params-local.php` di-`.gitignore`); nilai kunci TIDAK PERNAH dicetak ke log — hanya sidik jari 12 karakter SHA-256.
4. Rotasi `auth_key` juga terjadi otomatis di seluruh jalur perubahan kata sandi (5 jalur): ubah sandi sendiri (`/site/ubah-password`), reset oleh admin manajemen user, reset PIC plant, reset dari tautan lupa sandi, dan pembuatan akun (admin provinsi/kota).
5. Setelah rotasi `cookieValidationKey` di server: reload php-fpm agar config terbaca ulang.
