# BookVault

Aplikasi manajemen daftar buku pribadi berbasis web yang dibangun menggunakan PHP Native (PDO), MySQL, dan Vanilla JavaScript dengan arsitektur REST-like API.

## Fitur Utama & Standar Keamanan
- **Autentikasi Session-Based:** Register, Login, dan Logout dengan `password_hash()` serta proteksi *Session Fixation* (`session_regenerate_id`).
- **RESTful HTTP Response:** Mengimplementasikan HTTP Method (`GET`, `POST`, `PUT`, `DELETE`) dan Status Code standar (`200`, `201`, `400`, `401`, `403`, `404`, `405`, `409`, `500`).
- **Keamanan Aplikasi:**
  - Anti SQL Injection menggunakan PDO *Prepared Statements*.
  - Authorization Guard (anti-IDOR) untuk mencegah user mengubah/menghapus data user lain.
  - Anti XSS saat merender data ke DOM HTML.
  - Manajemen konfigurasi melalui file `.env`.

## Cara Menjalankan di Lokal
1. Salin `.env.example` menjadi `.env` dan sesuaikan kredensial MySQL.
2. Import skema database dari `database.sql` ke MySQL.
3. Jalankan server lokal (XAMPP/Laragon atau `php -S localhost:8000`) dan buka `public/index.html`.
