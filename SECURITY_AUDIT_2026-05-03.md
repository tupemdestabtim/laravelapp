# Security Audit Report (Backend Laravel + Android)

Tanggal: **2026-05-03**  
Lokasi repo: `C:\laragon\www\pbb`  
Scope: Laravel 10 (web admin + REST API Sanctum) dan Android (Kotlin/Compose) di `mobileapp/PBB`.

Catatan: Ini audit **static review** (membaca kode & konfigurasi). Untuk hasil “paling lengkap”, idealnya dilanjutkan dengan dynamic testing (staging env), SAST, dependency scan, dan pentest API.

## Ringkasan Eksekutif

Status saat ini **belum aman untuk production** karena ada beberapa temuan **critical** yang bisa mengakibatkan:
- **MITM / pembajakan sesi** di mobile (TLS dimatikan secara efektif).
- **Remote action/operasional berbahaya** dari endpoint web yang bisa menjalankan perintah `artisan`.
- **Data tampering & data leak lintas wilayah** (terutama pada endpoint sync transaksi).
- **Stored XSS / file abuse** via upload (terutama base64 sync).

## Temuan P0 — Critical

### P0-1: Endpoint publik menjalankan `artisan storage:link`
- Bukti: `routes/web.php` (route `GET /create-storage-link`).
- Dampak:
  - Endpoint ini bisa dipanggil siapa saja (tanpa auth), menjalankan aksi server-side.
  - Secara prinsip ini termasuk “operational backdoor” dan memperbesar attack surface (bisa menjadi pola buruk untuk endpoint artisan lain).
- Rekomendasi:
  - **Hapus** route ini dari production; lakukan `php artisan storage:link` hanya saat deploy (CI/CD atau manual).
  - Jika tetap butuh, lindungi dengan **auth + admin + signed URL** dan batasi hanya pada environment non-production.

### P0-2: TLS “dimatikan” di mobile (trust-all certificate + hostnameVerifier true)
- Bukti: `mobileapp/PBB/app/src/main/java/com/em/pbb/data/api/RetrofitClient.kt`
  - `getUnsafeOkHttpClient()` memasang `X509TrustManager` yang menerima semua sertifikat.
  - `hostnameVerifier { _, _ -> true }`.
- Dampak:
  - Aplikasi bisa di-MITM di jaringan mana pun (Wi‑Fi publik, operator, proxy, dll).
  - Token Bearer dapat dicuri; seluruh request/response dapat dimodifikasi.
- Rekomendasi:
  - **Hapus total** trust-all pada release.
  - Jika butuh untuk dev, buat **debug-only** (build flavor / `BuildConfig.DEBUG`) dan gunakan Network Security Config khusus debug.

### P0-3: Endpoint sync transaksi tidak enforce scope `dusun_id`
- Bukti: `app/Http/Controllers/Api/TransaksiController.php` pada `sync()`
  - `WajibPajak::where('id_client', ...)` tidak dibatasi `dusun_id` milik user.
- Dampak:
  - Kadus bisa mengirim transaksi untuk WP dusun lain jika mengetahui `id_client` (UUID).
  - Risiko fraud (pembayaran/penagihan “masuk” ke objek pajak yang bukan wilayahnya) dan data integrity rusak.
- Rekomendasi:
  - Terapkan policy/scoping: jika user bukan admin, query WP harus `where('dusun_id', $user->dusun_id)`.
  - Tambahkan audit log untuk percobaan akses lintas dusun (opsional tapi sangat membantu investigasi).

## Temuan P1 — High

### P1-1: Upload base64 image tanpa allowlist tipe + tanpa limit ukuran (DOS + stored XSS)
- Bukti: `app/Http/Controllers/Api/TransaksiController.php` pada `saveBase64Image()`
  - Regex `data:image/(\\w+)` menerima tipe arbitrer (termasuk `svg`).
  - Tidak ada pembatasan ukuran payload base64 (berpotensi memory/CPU spike).
  - File disimpan ke `Storage::disk('public')` (publicly reachable bila path diketahui).
- Dampak:
  - **Stored XSS** jika SVG di-serve ke browser (admin panel) sebagai file di public storage.
  - **Denial of Service**: attacker mengirim base64 sangat besar untuk menghabiskan RAM/disk.
- Rekomendasi:
  - Terapkan allowlist tipe file: `jpg/jpeg/png/webp` saja (hindari SVG).
  - Batasi ukuran: validasi panjang string base64 dan/atau hitung ukuran decoded bytes sebelum `put()`.
  - Pertimbangkan simpan di disk **private** dan serve via controller yang diauth + authorization.

### P1-2: Upload `image` pada endpoint transaksi mengizinkan SVG (stored XSS jika dipakai di web)
- Bukti: `app/Http/Controllers/Api/TransaksiController.php` pada `store()`
  - Rule `image` saja (tanpa `mimes:`) biasanya mengizinkan `svg` pada Laravel.
- Dampak:
  - SVG berpotensi memuat skrip; jika di-render di browser, dapat mengeksekusi JS (tergantung cara ditampilkan).
- Rekomendasi:
  - Ganti validasi menjadi `mimes:jpg,jpeg,png,webp` untuk semua file upload bukti/ttd.

### P1-3: Token mobile disimpan plaintext di SharedPreferences
- Bukti: `mobileapp/PBB/app/src/main/java/com/em/pbb/utils/SessionManager.kt`
  - `SharedPreferences` biasa untuk `auth_token` dan data user.
- Dampak:
  - Token mudah diambil dari backup/adb/rooted device; risiko account takeover.
- Rekomendasi:
  - Pindahkan ke `EncryptedSharedPreferences` (AndroidX Security Crypto) atau simpan token dengan Keystore.
  - Hindari menyimpan data sensitif yang tidak perlu (minimalkan PII).

### P1-4: Network Security Config mengizinkan cleartext + trust user CAs (berbahaya untuk prod)
- Bukti: `mobileapp/PBB/app/src/main/res/xml/network_security_config.xml`
  - `cleartextTrafficPermitted="true"` untuk beberapa domain termasuk domain hostingersite.
  - `<certificates src="user" />` mengizinkan CA yang diinstall user.
- Dampak:
  - HTTP (tanpa TLS) memungkinkan penyadapan/modifikasi.
  - User-installed CA memudahkan MITM (sering dipakai tool intercept).
- Rekomendasi:
  - Pisahkan config debug vs release; release harus:
    - `cleartextTrafficPermitted="false"` untuk domain production.
    - Hanya `certificates src="system"` (kecuali ada alasan kuat).

### P1-5: Logging berpotensi membocorkan data sensitif
- Bukti:
  - `mobileapp/PBB/app/src/main/java/com/em/pbb/data/api/RetrofitClient.kt` memakai `HttpLoggingInterceptor.Level.HEADERS` (Authorization bisa ikut ter-log).
  - Beberapa screen menulis `errorBody()?.string()` ke log: `mobileapp/PBB/app/src/main/java/com/em/pbb/ui/screens/HistoryScreen.kt`.
- Dampak:
  - Token/PII bisa terekam di logcat (terutama di debug/test devices).
- Rekomendasi:
  - Set logging `NONE` pada release (atau filter header `Authorization`).
  - Bungkus log sensitif dengan `if (BuildConfig.DEBUG) { ... }`.

## Temuan P2 — Medium

### P2-1: Informasi internal bocor lewat pesan error API
- Bukti: `app/Http/Controllers/Api/WajibPajakController.php` pada `index()`
  - `catch` mengembalikan `['error' => $e->getMessage()]`.
- Dampak:
  - Bisa membocorkan struktur query, nama kolom, path file, dsb, yang membantu attacker.
- Rekomendasi:
  - Di production: return pesan generik (“Internal server error”) dan log detailnya ke server logs saja.

### P2-2: URL backend & verify URL hardcoded di mobile
- Bukti:
  - `mobileapp/PBB/app/src/main/java/com/em/pbb/data/api/RetrofitClient.kt` (`BASE_URL`).
  - `mobileapp/PBB/app/src/main/java/com/em/pbb/ui/screens/KwitansiScreen.kt` (verify URL).
- Dampak:
  - Sulit melakukan rotasi domain, staging/prod split, dan dapat memaksa update app untuk perubahan endpoint.
- Rekomendasi:
  - Pindahkan endpoint ke `BuildConfig` (productFlavors) atau remote-config yang ditandatangani.

### P2-3: Release build tanpa minify/shrink (mempermudah reverse engineering)
- Bukti: `mobileapp/PBB/app/build.gradle.kts` → `release { isMinifyEnabled = false }`
- Dampak:
  - Lebih mudah mengekstrak string endpoint, struktur API, dsb.
- Rekomendasi:
  - Aktifkan R8 (`isMinifyEnabled = true`) + `shrinkResources = true` dan rapikan `proguard-rules.pro`.

## Temuan P3 — Low / Hardening

### P3-1: CORS wildcard
- Bukti: `config/cors.php` → `allowed_origins => ['*']`
- Dampak:
  - Jika nanti ada web SPA, konfigurasi ini terlalu permisif.
- Rekomendasi:
  - Kunci origin sesuai domain yang diperlukan.

### P3-2: Header security perlu penyesuaian
- Bukti: `app/Http/Middleware/SecurityHeaders.php`
  - `X-XSS-Protection` sudah deprecated di browser modern.
  - `Permissions-Policy` saat ini terlalu permisif (`geolocation=*`, `camera=*`).
- Rekomendasi:
  - Tambahkan `Content-Security-Policy` (CSP) untuk web admin.
  - Perketat `Permissions-Policy` (mis. hanya `self`).

## Rekomendasi Fix (Prioritas Implementasi)

1) **Mobile P0**: hapus trust-all TLS & hostname verifier di release, matikan logging sensitif di release, amankan token storage.  
2) **Backend P0**: hapus/proteksi `GET /create-storage-link`.  
3) **Backend P0/P1**: enforce dusun scoping pada `sync()` dan amankan upload base64 + allowlist mime.  
4) **Backend P1**: batasi tipe file upload (hindari SVG), pertimbangkan storage private untuk bukti/ttd.  
5) **Hardening**: rate limit login, token expiry/rotation, CORS lock-down, error handling production.

## Langkah Lanjutan (Checklist “audit lengkap”)

- Jalankan dependency audit:
  - PHP: `composer audit` (butuh internet/advisory DB).
  - Node: `npm audit` (butuh internet).
  - Android: OWASP Dependency-Check / Gradle Version Catalog review.
- Dynamic testing:
  - Uji IDOR / akses lintas dusun pada semua endpoint.
  - Uji upload (SVG, polyglot file, oversized payload).
  - Uji brute force login (web + API `/login`).
  - Uji MITM pada mobile (harus gagal pada release).

