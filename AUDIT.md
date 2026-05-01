# Audit Proyek PBB (Laravel + Android)

Tanggal audit: 2026-04-28 (lokal)  
Scope: kode yang ada di `C:\laragon\www\pbb` (backend Laravel 10 + Sanctum, panel admin web, REST API, dan aplikasi Android Compose).

## Ringkasan Eksekutif

Fitur inti sudah terlihat lengkap (master dusun & wajib pajak, penagihan via mobile, verifikasi admin, laporan, kwitansi PDF + QR verify). Namun **belum aman untuk production** terutama pada **authorization (role/akses)** dan **integritas data**. Isu-isu ini juga yang paling “ngedrop” valuasi kalau mau dijual ke vendor.

## Temuan Prioritas (yang paling ngaruh ke keamanan & valuasi)

### P0 — Critical

1) **Panel admin web belum dibatasi role (admin vs kadus).**  
   - `routes\web.php` melindungi halaman admin hanya dengan middleware `auth`, tanpa cek `role`.  
   - Dampak: user `kadus` yang punya akun (tabel `users`) *berpotensi* login web dan mengakses fitur admin (import/truncate data, kelola kadus, verifikasi transaksi, laporan, dll).

2) **API membuka akses lintas dusun (data leak & fraud risk).**  
   - `GET /api/wajib-pajak` menerima `dusun_id` dari client dan tidak memaksa scope sesuai user.  
   - `GET /api/wajib-pajak/search?nop=` dan `GET /api/wajib-pajak/{id}` mengembalikan data tanpa pembatasan dusun.  
   - `POST /api/transaksi` tidak memastikan `wajib_pajak_id` yang diposting memang milik `dusun_id` si kadus.  
   - Dampak: kadus bisa melihat/menagih WP dusun lain, atau membuat transaksi pada WP yang bukan wilayahnya.

3) **Import Excel berpotensi merusak integritas data (orphan records).**  
   - `WebController::importWajibPajak()` mematikan FK checks, lalu `truncate()` `wajib_pajak` dan `dusun` tanpa membersihkan `transaksi`.  
   - Dampak: data transaksi bisa jadi yatim (mengarah ke `wajib_pajak_id` yang sudah hilang), dan laporan/kwitansi bisa rusak.

4) **Download kwitansi (web) tidak punya authorization per transaksi.**  
   - Route `GET /kwitansi/{id}/download` berada di group `auth` saja. Tidak cek pemilik transaksi/role.  
   - Dampak: user login bisa mengunduh kwitansi transaksi lain (termasuk tanda tangan/foto bukti).

### P1 — High

5) **Mobile app tidak siap production (keamanan koneksi + token).**  
   - `RetrofitClient.kt` pakai base URL HTTP hardcoded dan interceptor logging level `BODY`.  
   - `AndroidManifest.xml` mengaktifkan `usesCleartextTraffic="true"` dan `allowBackup="true"`.  
   - `SessionManager.kt` menyimpan token di `SharedPreferences` biasa (plaintext).  
   - Dampak: token & data request/response mudah bocor dari log/backup, dan raw traffic bisa disadap di jaringan.

6) **CORS terlalu permisif untuk production web client.**  
   - `config\cors.php` mengizinkan `allowed_origins: ['*']`.  
   - Catatan: untuk mobile native biasanya bukan isu besar, tapi kalau nanti ada frontend web, ini perlu dikunci.

7) **Input handling di panel admin: mass assignment yang tidak perlu.**  
   - `WebController::storeMetodePembayaran()` memakai `MetodePembayaran::create($request->all())`.  
   - Dampak: field yang tidak divalidasi (mis. `is_active`) tetap bisa “nyempil” jika endpoint dieksploitasi oleh user yang tidak semestinya.

### P2 — Medium

8) **Model data WP kurang fleksibel untuk multi-tahun.**  
   - `wajib_pajak.nop` dibuat `unique`, tetapi ada kolom `tahun`.  
   - Dampak: satu NOP tidak bisa disimpan untuk tahun berbeda; ini membatasi skenario PBB tahunan.

9) **Duplikasi transaksi per WP tidak dicegah.**  
   - Tidak ada constraint/guard yang mencegah multi transaksi aktif untuk 1 WP (mis. status `proses` dobel).  
   - Dampak: data “double bayar”/double input, laporan tidak konsisten.

10) **Beban PDF: gambar di-embed base64.**  
   - Kwitansi meng-embed gambar bukti & tanda tangan via base64 (DomPDF).  
   - Dampak: beban RAM/CPU meningkat (terutama kalau file mendekati limit), berisiko timeouts di shared hosting/VPS kecil.

### P3 — Low / Kerapihan Produk

11) **Dokumentasi production & handover belum terlihat.**  
   - Belum ada panduan deploy/backup/restore, SOP admin-kadus, seed demo, dan checklist hardening.

## Rekomendasi Perbaikan (urutan yang paling cepat menaikkan “nilai jual”)

1) Tambahkan **role-based authorization** untuk semua route web admin (minimal middleware `admin`).  
2) Tambahkan **scope enforcement** di API untuk user `kadus`: semua query WP dan transaksi harus dibatasi ke `dusun_id` user.  
3) Perbaiki alur **import**: jangan matikan FK checks sembarangan; truncate harus konsisten (termasuk `transaksi`) atau gunakan strategi upsert tanpa hapus transaksi.  
4) Tambahkan authorization untuk **kwitansi download web** (admin-only atau pemilik transaksi).  
5) Hardening mobile: **HTTPS**, matikan cleartext, logging hanya di debug, token storage aman (EncryptedSharedPreferences/Keystore), dan set `allowBackup=false` atau pastikan data sensitif tidak ikut backup.

## Checklist “Ready Production” (high-level)

- Backend: `APP_ENV=production`, `APP_DEBUG=false`, log level non-debug, HTTPS, storage link, backup/restore, monitoring/log rotation.
- Security: RBAC (admin/kadus), rate limit login, audit log aksi admin, validasi input & upload, pembatasan akses lintas dusun.
- Data: constraint untuk mencegah transaksi dobel, strategi data multi-tahun (NOP+tahun), prosedur import yang aman.
- Mobile: base URL configurable per environment, TLS only, logging debug-only, secure token storage, backup policy.

