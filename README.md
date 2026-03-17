# Aplikasi Pembayaran + Bukti Pembayaran (Foto Nota)

Aplikasi PHP sederhana untuk:
- Mencatat pembayaran pelanggan.
- Menyimpan foto nota sebagai bukti pembayaran.
- Menampilkan riwayat transaksi lengkap dengan thumbnail foto nota.

## Fitur
- Form input pembayaran: nama pelanggan, nominal, metode, tanggal bayar, catatan.
- Upload foto nota (`JPG`, `PNG`, `WEBP`).
- Penyimpanan data menggunakan SQLite (`database.sqlite`).
- Riwayat pembayaran langsung tampil di halaman utama.

## Cara Menjalankan
1. Pastikan PHP 8+ tersedia.
2. Jalankan server lokal:
   ```bash
   php -S 0.0.0.0:8000 router.php
   ```
3. Buka browser: `http://localhost:8000`.

## Struktur
- `index.php` : logika aplikasi + UI.
- `uploads/` : lokasi foto nota tersimpan.
- `database.sqlite` : database SQLite (otomatis dibuat saat pertama dijalankan).


## Troubleshooting (kalau muncul "Not Found")
- Jalankan perintah dari folder project ini (`/workspace/nota`).
- Pastikan start command memakai `router.php` seperti contoh di atas.
- Akses URL persis: `http://localhost:8000/` (gunakan trailing slash).
