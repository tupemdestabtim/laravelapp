# PANDUAN DEPLOYMENT SISTEM PBB

## 1. Persiapan Server (Shared Hosting / VPS)
- PHP Versi: 8.1 atau 8.2
- Ekstensi PHP: BCMath, Ctype, Fileinfo, JSON, Mbstring, OpenSSL, PDO, Tokenizer, XML, GD (Penting untuk Gambar)
- Database: MySQL / MariaDB

## 2. Struktur Folder (Penting untuk Shared Hosting)
Jika Anda menggunakan Shared Hosting, letakkan isi folder `public` Laravel ke dalam `public_html`. Sisanya (app, config, vendor, dll) letakkan di luar `public_html` untuk keamanan maksimal.

## 3. Konfigurasi .env (Produksi)
Pastikan mengubah nilai berikut di server:
- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL=https://nama-domain-anda.com`
- `DB_CONNECTION=mysql`
- `DB_HOST=127.0.0.1` (atau sesuai hosting)
- `DB_DATABASE=nama_db_anda`
- `DB_USERNAME=user_db_anda`
- `DB_PASSWORD=pass_db_anda`

## 4. Langkah Pasca Upload
Jalankan perintah berikut via SSH (jika ada) atau Terminal di Hosting:
```bash
composer install --optimize-autoloader --no-dev
php artisan migrate --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## 5. Keamanan
- File `.env` JANGAN PERNAH di-push ke GitHub (sudah diatur di .gitignore).
- Folder `storage` dan `bootstrap/cache` harus memiliki izin akses (chmod) 775 atau 755.
- Gunakan HTTPS (SSL) untuk keamanan data transaksi dan login.

## 6. Sinkronisasi Mobile App
Setelah hosting aktif, jangan lupa perbarui `BASE_URL` di `RetrofitClient.kt` aplikasi Android Anda menjadi alamat domain baru Anda.
