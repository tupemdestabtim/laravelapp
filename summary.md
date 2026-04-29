1\. Ringkasan Proyek



Sistem ini bertujuan untuk mendigitalisasi proses penagihan Pajak Bumi dan Bangunan (PBB) oleh Kepala Dusun (Kadus) menggunakan backend berbasis Laravel.



Semua proses — mulai dari input data wajib pajak, penagihan di lapangan, hingga verifikasi admin — terpusat dalam satu sistem berbasis web + API.



Pemeran Utama:



Admin Desa (Web Panel)

Kepala Dusun (Mobile App via API)





Teknologi Utama:

Backend: Laravel (API + Admin Panel)

Database: MySQL

Auth API: Laravel Sanctum atau Laravel Passport

Storage: Laravel Storage (Local / S3)

2\. Tujuan Pengembangan (Objectives)

✅ Sentralisasi Data

Mengelola data DHKP dalam database relasional menggunakan Eloquent ORM.

✅ Audit Trail Ketat

Setiap transaksi penagihan wajib memiliki:

Foto bukti

Koordinat GPS

Timestamp otomatis

Status verifikasi admin

✅ Efisiensi Pelaporan

Generate laporan otomatis:

Per dusun

Per tanggal

Per Kadus



3\. Struktur Database (Laravel Migration)

Gunakan migration Laravel (php artisan make:migration).



Tabel: dusun

id

nama\_dusun

created\_at

updated\_at



Tabel: users

id

name

email

password

role (admin | kadus)

dusun\_id (nullable)

created\_at

updated\_at



Tabel: wajib\_pajak

id

nama

nop (unique)

alamat

luas\_tanah

nominal\_pajak

dusun\_id

tahun

created\_at

updated\_at



Tabel: transaksi

id

wajib\_pajak\_id

user\_id (kadus)

foto\_bukti

latitude

longitude

status (pending | proses | lunas)

verified\_by (admin\_id nullable)

verified\_at (nullable)

created\_at

updated\_at



4\. Spesifikasi Backend (Laravel API)



Laravel akan berfungsi sebagai REST API + business logic utama.



🔐 Auth System

Gunakan:

Laravel Sanctum (lebih simpel, recommended)

Fitur:



Login (email/password)

Token-based authentication

Role-based access (admin vs kadus)



API Endpoint Utama

Auth

POST /api/login

POST /api/logout

GET  /api/me



Wajib Pajak

GET /api/wajib-pajak?dusun\_id=

GET /api/wajib-pajak/search?nop=



Transaksi Penagihan

POST /api/transaksi

(GET data + upload foto + GPS)

GET /api/transaksi/my (khusus kadus)

GET /api/transaksi/pending (admin)

PUT /api/transaksi/{id}/verify



Upload File (Laravel Storage)

Gunakan:

Storage::disk('public')->put('bukti', $file);

Struktur : storage/app/public/bukti/

Akses via:/storage/bukti/filename.jpg



Status Flow

BELUM BAYAR → PROSES → LUNAS

PROSES = setelah kadus submit

LUNAS = setelah admin verifikasi



5\. Panel Admin (Laravel Web

Gunakan:



Blade (simple \& cepat)

atau Admin template (AdminLTE / Filament)

👉 Rekomendasi:

Filament (biar ngebut banget)



📊 Fitur Admin

Dashboard

Total target pajak

Total realisasi

Grafik per dusun

Manajemen DHKP

Import Excel (pakai:

Laravel Excel)

)

CRUD wajib pajak

🔍 Modul Verifikasi

List transaksi pending

Preview:

Foto bukti

Lokasi (Google Maps link)

Tombol: \[VERIFIKASI] → status jadi LUNAS



📄 Laporan



Export:

PDF (pakai DomPDF)

Excel



6\. Output yang Diharapkan (Deliverables)

📘 REST API Documentation



Format:



Endpoint

Method

Request body

Response JSON

Auth header



🖥️ Web Dashboard

Responsive admin panel

Role-based access



☁️ Secure Storage

File tersimpan rapi

Bisa pakai:

Local storage



Automated Audit



Setiap transaksi menyimpan:



Siapa (user\_id)

Kapan (timestamp)

Di mana (GPS)

Bukti (foto)



8\. Tambahan Best Practice (Opsional tapi penting)

Gunakan Policy / Gate untuk role access

Gunakan Form Request Validation

Gunakan API Resource (Transformer)

Gunakan Queue untuk upload besar (opsional)

Logging transaksi (audit trail lebih detail)

