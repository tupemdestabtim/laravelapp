# 📱 Offline-First Mobile App (Kotlin) + Backend (Laravel)
## Sistem Tracking Penagihan PBB

## 🎯 Tujuan
Membangun aplikasi yang tetap bisa digunakan tanpa internet (offline), lalu melakukan sinkronisasi otomatis saat koneksi tersedia.

---

## 🧠 Konsep Utama: Offline-First
Semua proses utama HARUS bisa berjalan tanpa internet.

### ❌ Jangan lakukan:
Input → Kirim ke server → Sukses

### ✅ Gunakan:
Input → Simpan lokal → Tandai pending → Sync saat online

---

## 🧱 Arsitektur Sistem
[User Input]
↓
[Local Database]
↓
[Pending Sync Queue]
↓
[Background Sync Worker]
↓ (jika online)
[Laravel API]
↓
[Update Status Synced]


---

## 📦 1. Local Database (Android)
Gunakan database lokal untuk menyimpan semua data.

### Data yang wajib disimpan:
- Data wajib pajak
- Tagihan PBB
- Transaksi pembayaran
- Status pembayaran
- Kwitansi digital

### Struktur umum tabel:
- id (UUID dari client)
- data fields
- is_synced (boolean)
- updated_at (timestamp)

---

## 🔄 2. Sistem Sinkronisasi

### Konsep:
- Semua data baru = `is_synced = false`
- Saat online → kirim ke server
- Jika berhasil → update `is_synced = true`

### Gunakan:
- Background worker (auto retry)
- Queue data yang belum sync

---

## 🌐 3. Backend Laravel (API)

### Endpoint yang diperlukan:
- POST /sync (batch data dari client)
- GET /pull (ambil update dari server, optional)

### Backend harus:
- Menerima batch data
- Idempotent (tidak duplikat walau dikirim ulang)
- Gunakan UUID dari client (bukan auto increment)

---

## ⚠️ 4. Penanganan Konflik Data

### Masalah:
Data yang sama diubah di device berbeda

### Solusi sederhana:
- Gunakan `updated_at`
- Ambil data terbaru (last write wins)

---

## 🧾 5. Kwitansi Digital

### Saat offline:
- Generate di device (PDF / image)
- Simpan lokal

### Saat online:
- Upload file atau metadata ke server

---

## 📶 6. Deteksi Koneksi

Gunakan pengecekan koneksi, tapi:
> Jangan bergantung penuh — selalu anggap bisa offline

---

## 🎨 7. Status di UI

Tambahkan indikator:
- 🟡 Pending (belum sync)
- 🟢 Synced
- 🔴 Gagal

---

## 📥 8. Preload Data

Sebelum digunakan di lapangan:
- Download semua data wajib pajak
- Simpan ke lokal

---

## 🔁 9. Retry & Auto Sync

- Sync otomatis saat internet tersedia
- Retry jika gagal
- Jangan hapus data sebelum sukses sync

---

## 🚨 10. Risiko & Solusi

### Risiko:
- Data dobel
- Konflik data
- App dihapus sebelum sync
- Device rusak

### Solusi:
- Gunakan UUID
- Idempotent API
- Sync sesering mungkin
- Backup berkala (opsional)

---

## 🪜 Tahapan Implementasi (Step-by-Step)

### Step 1: Setup Local DB
- Buat tabel utama
- Implement CRUD lokal

### Step 2: Simpan Data Offline
- Semua input masuk ke local DB
- Set `is_synced = false`

### Step 3: Buat Sync Worker
- Cek koneksi
- Kirim data pending ke server

### Step 4: Buat API Laravel
- Endpoint sync
- Validasi & simpan data

### Step 5: Update Status Sync
- Jika sukses → update `is_synced = true`

### Step 6: Tambahkan UI Status
- Tampilkan status sync ke user

---

## ✅ Prinsip Penting

- Offline = prioritas utama
- Server = sinkronisasi, bukan pusat proses
- Semua data harus aman di device dulu
- Sync = proses tambahan, bukan utama

---

## 🧩 Catatan Tambahan

- Gunakan UUID untuk semua data
- Hindari auto increment di client-server sync
- Pastikan API tahan terhadap retry (idempotent)
- Logging penting untuk debugging

---

## 🚀 Goal Akhir

Aplikasi tetap berjalan lancar:
- Tanpa internet ✔
- Data aman ✔
- Sinkronisasi stabil ✔
- Minim error ✔