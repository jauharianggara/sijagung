# Aturan Pertukaran, Penghapusan, Retensi, & Audit Data — SIJAGUNG2026

> Dokumen aturan operasional & teknis **SPBE G.3 / G.6** untuk aplikasi **SIJAGUNG 2.0 (`sijagung2026`)**, Direktorat Jenderal Peternakan dan Kesehatan Hewan — Kementerian Pertanian.
> Berlaku efektif: 27 November 2026 · Acuan teknis: `C:\laragon\www\sijagung2026` & server `sijagung.synergyinfinity.id` (PHP 8.5.12).

---

## 1. Klasifikasi Informasi yang Dikecualikan

| Kategori | Contoh Data di SIJAGUNG | Mekanisme Pelindungan |
|---|---|---|
| **Kredensial & rahasia sesi** | `password_hash`, `auth_key`, `password_reset_token`, `cookieValidationKey`, kredensial DB & SMTP, cookie sesi/CSRF | Hash bcrypt cost 13 (`A.6`); simpan di `*-local.php` di luar git (`E.3`); cookie `Secure; HttpOnly; SameSite=Lax` (`B.5`); `logVars => []` & masking nginx `***MASKED***` (`F.3`). |
| **Data akun & kontak pengguna** | Tabel `user`, `profil_plant`, `profil_supplier`, `admin_provinsi`, `admin_kota_kabupaten`, `security_alert` | Wajib login + RBAC `DbManager` + pembatasan kepemilikan `AksesData::pastikanMilik()` (`C.1`, `C.4`). |
| **Data transaksi & laporan internal** | Pembelian, stok, proyeksi, penggunaan, rasio, infrastruktur (18 aksi ekspor internal) | Wajib login + RBAC (`C.4`, `G.6`); sanitasi rumus `FormulaSafeValueBinder` (`D.3`). |
| **Data agregat publik** | Halaman `/site/landing`, `/site/data-pembelian`, `/site/data-stok`, `/site/data-proyeksi` & 3 ekspor agregat | Tetap publik sesuai keputusan produk D5; validasi rentang input (`D.4`), sanitasi output (`D.5`), sanitasi rumus XLSX (`D.3`), dan dicatat di `audit.log` (`export.xlsx`). |

---

## 2. Aturan Pertukaran Data

1. **Transport terenkripsi**: seluruh akses produksi wajib HTTPS TLS 1.2/1.3 dengan suite AEAD (`ECDHE` + `AES-GCM`/`CHACHA20-POLY1305`), pengalihan HTTP→HTTPS `301`, serta header `Strict-Transport-Security`, `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, dan `Permissions-Policy`.
2. **Validasi & sanitasi masukan**:
   - Seluruh form melewati aturan model (`rules()`) termasuk validasi rentang (bulan `1–12`, tahun `2020–2035`, angka `>= 0`) dan penolakan tag HTML/skrip (`AntiXssValidator`).
   - Seluruh aksi ubah/hapus/login/logout memakai metode `POST` dengan token CSRF bertanda tangan HMAC-SHA256 (`_csrf-backend`).
   - Unggahan berkas `Berita` dibatasi whitelist ekstensi & MIME (`jpg, jpeg, png, webp` + `pdf` untuk lampiran, maks `2 MB`), nama berkas acak CSPRNG (`generateRandomString(16)`), dan eksekusi PHP di folder unggahan diblokir nginx (`403`).
3. **Pembatasan ukuran & parameter request**:
   - Webserver nginx: `large_client_header_buffers 4 32k` (~128 KB → `414`) dan `client_max_body_size 50m` (`413`).
   - PHP 8.5.12: `max_input_vars = 1000`, `max_input_nesting_level = 64`, `max_file_uploads = 20`, `post_max_size = 50M`.
   - Aplikasi Yii2: `Pagination::$pageSizeLimit = [1, 50]` dan modul REST API lama `/v1/*` dihapus (`404`).
4. **Sanitasi & audit ekspor data**:
   - Seluruh **21 aksi ekspor XLSX** (18 kontroler) wajib memakai `ExportSanitizer::newSpreadsheet()` (`FormulaSafeValueBinder` mencegah injeksi rumus `= + - @`) dan diakhiri `ExportSanitizer::finishSpreadsheet($spreadsheet, $writer)` yang merekam kejadian `export.xlsx` ke `audit.log` serta membebaskan memori secara eksplisit (`disconnectWorksheets()`, `unset()`, `gc_collect_cycles()`, `flush()`).

---

## 3. Aturan Penghapusan & Retensi Data

1. **Otorisasi penghapusan**:
   - Seluruh **20 aksi `actionDelete`** berada di balik autentikasi, filter RBAC `hscstudio\mimin\components\AccessControl` (default-deny), metode `POST` + CSRF, serta pemeriksaan kepemilikan data `AksesData::pastikanMilik()` (`11` titik di kontroler data usaha/plant) agar pengguna non-admin tidak dapat menghapus data milik entitas lain.
   - Permintaan penghapusan/ekspor data pribadi subjek (UU PDP) dilayani secara terverifikasi melalui administrator sistem (belum tersedia tombol hapus mandiri oleh pengguna).
2. **Retensi cadangan & log**:
   - **Cadangan basis data (`G.1`)**: cron harian `02:35 WIB` (`/etc/cron.d/sijagung-backup-db`) menyimpan **5 salinan terakhir** (`.sql.gz` + `.sha256`, izin `600 root:root`) pada volume terpisah `/backup/database/mysql/sijagung_database/`.
   - **Log aplikasi & audit (`F.4`, `F.5`)**: `app.log` dan `audit.log` berizin `640 www:www` di luar webroot (`backend/runtime/logs/` mode `750`), rotasi otomatis maks `10 MB × 10 berkas`; arsip log lama disimpan di `/root/backup-sijagung/` (`600 root:root`).
   - **Sesi sementara (`G.2`)**: idle timeout `60 menit` (`authTimeout = 3600`), batas absolut `8 jam` (`absoluteAuthTimeout = 28800`), GC PHP `1/1000` (`gc_maxlifetime = 1440`), berkas sesi `600 www:www`; saat logout/ubah sandi sesi dicabut segera lewat `SessionRegistry`.

---

## 4. Aturan Audit & Integritas Log

1. **Cakupan audit terpadu (`common/components/AuditLogger.php`, `backend/runtime/logs/audit.log`)**:
   - Format JSON-lines dengan zona waktu `Asia/Jakarta` (`+07:00`), `logVars => []`, dan sanitasi kunci rahasia (`sanitizeContext()` → `***MASKED***`).
   - Mencatat: otentikasi (`auth.login_success`, `auth.login_failed`, `auth.recaptcha_failed`, `auth.logout`), otorisasi (`authz.denied` 403), sesi (`session.revoked`, `session.invalid_cookie_key`, `session.csrf_or_bad_request` 400), validasi (`validation.failed`, `validation.xss_blocked`), perubahan data (`data.insert`, `data.update`, `data.delete` — nama tabel, PK, & nama kolom saja tanpa nilai sensitif), dan ekspor data (`export.xlsx` — judul, jumlah lembar, rute, pengguna, IP).
   - Insiden serangan berulang (`lockout`, `throttle_reset`) turut dicatat di tabel `security_alert` serta dikirim notifikasi email ke administrator (`SecurityAlert::record()`).
2. **Verifikasi integritas & pemantauan**:
   - Rantai hash SHA-256 berkas log (`common/components/LogIntegrity.php`, CLI `php yii log-integrity/seal` & `verify`) dengan manifes milik `root` (`600`) di luar webroot.
   - Pemeriksaan status berkala lewat `php yii log/status` dan halaman admin `/site/security-alerts`.
