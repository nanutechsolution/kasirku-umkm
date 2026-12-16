<p align="center">
  <img alt="CI" src="https://github.com/nanutechsolution/kasirku-umkm/actions/workflows/ci.yml/badge.svg"> <img alt="PHP" src="https://img.shields.io/badge/PHP-8.4-777BB4?style=flat-square&logo=php&logoColor=white"> <img alt="SQLite" src="https://img.shields.io/badge/SQLite-4479A1?style=flat-square&logo=sqlite&logoColor=white"> <img alt="License" src="https://img.shields.io/badge/License-MIT-2ea44f?style=flat-square">
  <a href="https://wa.me/6287750124895"><img alt="Konsultasi WhatsApp" src="https://img.shields.io/badge/Konsultasi-WhatsApp%20%2B62%20877%205012%204895-25D366?style=flat-square&logo=whatsapp&logoColor=white"></a>
  <a href="https://github.com/nanutechsolution/nanutechsolution.github.io"><img alt="Katalog Produk" src="https://img.shields.io/badge/Katalog-Produk%20PT%20Nanu%20Tech%20Solution-0969da?style=flat-square"></a>
</p>

# KasirKu UMKM

> Kasir digital untuk warung, toko, dan UMKM

KasirKu UMKM adalah aplikasi kasir (point of sale) berbasis web untuk warung, toko kelontong, dan UMKM kuliner. Kasir mencatat penjualan lewat halaman kasir dengan keranjang belanja, stok produk berkurang otomatis, struk dapat dicetak, dan pemilik melihat omzet serta produk terlaris lewat laporan penjualan.

## Latar belakang & tujuan

Banyak warung dan toko kecil masih mencatat penjualan di buku tulis, sehingga stok dan omzet harian sulit diketahui dengan cepat. KasirKu menggantikan buku catatan itu dengan pencatatan digital yang ringan dan dapat dijalankan dari satu komputer atau laptop toko tanpa internet dan tanpa berlangganan.

## Target pengguna

Pemilik dan karyawan warung makan, toko kelontong, kedai kopi, toko snack, dan UMKM ritel yang ingin kasir digital sederhana.

## Fitur utama

- Halaman kasir (POS) dengan keranjang belanja interaktif: tambah/kurangi jumlah, hitung total dan kembalian otomatis.
- Stok produk berkurang otomatis setiap transaksi tersimpan dan menolak penjualan bila stok tidak mencukupi.
- Struk belanja yang dapat dicetak dari browser untuk diberikan kepada pembeli.
- Master data kategori produk, produk (harga beli, harga jual, stok, satuan, status), dan pelanggan.
- Dashboard pemilik: omzet hari ini, jumlah transaksi, produk aktif, dan peringatan stok menipis.
- Laporan penjualan: omzet 7 hari terakhir dan daftar produk terlaris.
- Login dengan peran Pemilik/Admin dan Kasir; proteksi CSRF dan kata sandi ter-hash.
- Modul Kategori Produk: tambah, tampil daftar, cari, ubah, hapus data kategori. Pengelompokan produk agar mudah dicari dan dilaporkan.
- Modul Produk: tambah, tampil daftar, cari, ubah, hapus data produk. Barang dagangan beserta harga dan stok. Stok berkurang otomatis saat penjualan.
- Modul Pelanggan: tambah, tampil daftar, cari, ubah, hapus data pelanggan. Pelanggan tetap toko untuk dicatat pada setiap transaksi.
- Menu Kasir / POS (`?r=custom&c=kasir`).
- Menu Riwayat Transaksi (`?r=custom&c=riwayat`).
- Laporan ringkasan semua data yang dapat dicetak dari browser (Ctrl+P).

## Teknologi

- PHP 8.4 (server aplikasi dan server bawaan `php -S`)
- PDO + SQLite (basis data lokal satu berkas, tanpa server basis data terpisah)
- HTML/CSS responsif (desktop & mobile), bahasa Indonesia.
- Pengujian otomatis: smoke test HTTP (`tests/smoke_test.py`) + screenshot browser asli (Playwright).

## Arsitektur

Aplikasi memakai pola MVC ringan: `public/index.php` adalah front controller/router, `modules/` berisi controller+view per domain (CRUD generik dan alur khusus), `core/` berisi layanan bersama (koneksi DB, keamanan, layout), dan data disimpan di SQLite melalui PDO. Pola ini sengaja dibuat tanpa dependensi eksternal agar instalasi sesederhana menjalankan `php -S`.

## Persyaratan sistem

- PHP 8.4+ dengan ekstensi PDO SQLite (`pdo_sqlite`) — atau Node.js 26+ untuk aplikasi Node.
- Browser modern (Chrome/Edge/Firefox). Tidak memerlukan server basis data terpisah dan tidak wajib memakai internet.

## Instalasi & menjalankan

```bash
php seed.php --force   # opsional: buat ulang database + data demo dari nol
php -S 127.0.0.1:8791 -t public
# buka http://127.0.0.1:8791
```
Database `database/app.sqlite` juga dibuat otomatis saat aplikasi pertama kali dibuka; `seed.php` dipakai bila ingin mengatur ulang ke data demo awal dari nol. Tidak ada `composer install` karena aplikasi tidak memakai dependensi eksternal.

## Akun demo awal

| Username | Kata sandi awal | Peran | Nama |
|---|---|---|---|
| `admin` | `admin123` | Pemilik / Admin | Pemilik Toko |
| `staff` | `staff123` | Kasir | Sari Kasir |

> Kata sandi di atas adalah kata sandi demo awal. Ganti sebelum dipakai dengan data nyata.

## Konfigurasi environment

Lihat `.env.example`. Aplikasi SQLite berjalan tanpa konfigurasi wajib; berkas `.env` tidak diperlukan untuk menjalankan demo. Jangan pernah meng-commit berkas `.env` atau kredensial nyata.

## Database setup

Skema dibuat otomatis saat pertama kali aplikasi dibuka (atau jalankan `php seed.php --force`). Struktur tabel:

Tabel `users`: `id`, `username` (unik), `password_hash`, `name`, `role`, `created_at`.
- `kategori` — Kategori Produk: `id`, `nama` (text), `keterangan` (textarea), `created_at`, `updated_at`.
- `produk` — Produk: `id`, `nama` (text), `kategori_id` (ref), `harga_beli` (money), `harga_jual` (money), `stok` (number), `satuan` (text), `status` (options), `created_at`, `updated_at`.
- `pelanggan` — Pelanggan: `id`, `nama` (text), `telepon` (text), `alamat` (textarea), `created_at`, `updated_at`.
- `transaksi` — tabel pendukung alur khusus (lihat `spec.json`).
- `detail_transaksi` — tabel pendukung alur khusus (lihat `spec.json`).

Relasi antar tabel memakai foreign key logis pada field bertipe `ref` (mis. produk → kategori). Detail skema lengkap ada di `docs/Technical-Documentation.pdf`.

## Cara menggunakan (ringkas)

1. Buka aplikasi, masuk dengan akun demo di atas.
2. Mulai dari Dashboard untuk melihat ringkasan.
3. Kelola data lewat menu modul di sidebar; gunakan kotak pencarian untuk menyaring daftar.
4. Cetak laporan dari menu Laporan dengan tombol Cetak / Ctrl+P pada browser.

Panduan lengkap per fitur ada di `docs/User-Manual.pdf`.

## Testing

```bash
# terminal 1: jalankan server (sesuai bagian Instalasi)
# terminal 2:
python tests/smoke_test.py 8791
```

Smoke test memeriksa: akses tanpa login ditolak, kata sandi salah ditolak, login berhasil, dashboard tampil, tambah/ubah/hapus data pada modul utama, dan logout mengakhiri sesi. Hasil terakhir tersimpan di `tests/results.json`.

## Struktur direktori

```
public/index.php      front controller (router + halaman login)
public/assets/style.css  tema tampilan (warna utama per aplikasi)
core/db.php           koneksi PDO SQLite, skema, dan seed awal
core/config.php       konfigurasi aplikasi & definisi modul
core/helpers.php      escaping, CSRF, flash message, format Rupiah/tanggal
core/layout.php       sidebar, topbar, kartu statistik
modules/generic.php   CRUD generik (daftar/cari/tambah/ubah/hapus + laporan)
modules/dashboard.php dashboard khusus aplikasi ini
modules/custom.php    alur bisnis khusus aplikasi ini (bila ada)
seed.php              buat ulang database demo (CLI)
tests/                smoke_test.py + config.json + results.json
docs/screenshots/     screenshot aplikasi yang benar-benar berjalan
docs/*.pdf            user manual & dokumentasi teknis
spec.json             definisi produk (modul, field, pengguna demo)
database/             app.sqlite (dibuat otomatis, tidak di-commit)
```

## Screenshot

![01-login.png](docs/screenshots/01-login.png)
![02-dashboard.png](docs/screenshots/02-dashboard.png)
![03-kategori.png](docs/screenshots/03-kategori.png)
![04-produk.png](docs/screenshots/04-produk.png)
![05-pelanggan.png](docs/screenshots/05-pelanggan.png)
![06-kasir.png](docs/screenshots/06-kasir.png)
![07-riwayat.png](docs/screenshots/07-riwayat.png)
![08-form-tambah.png](docs/screenshots/08-form-tambah.png)
![09-laporan.png](docs/screenshots/09-laporan.png)
![99-mobile-dashboard.png](docs/screenshots/99-mobile-dashboard.png)

## Batasan yang diketahui

- M
- e
- t
- o
- d
- e
-  
- p
- e
- m
- b
- a
- y
- a
- r
- a
- n
-  
- y
- a
- n
- g
-  
- d
- i
- c
- a
- t
- a
- t
-  
- s
- a
- a
- t
-  
- i
- n
- i
-  
- t
- u
- n
- a
- i
- .
-  
- K
- e
- m
- b
- a
- l
- i
- a
- n
-  
- d
- a
- n
-  
- t
- o
- t
- a
- l
-  
- d
- i
- h
- i
- t
- u
- n
- g
-  
- o
- t
- o
- m
- a
- t
- i
- s
-  
- d
- a
- r
- i
-  
- n
- o
- m
- i
- n
- a
- l
-  
- b
- a
- y
- a
- r
-  
- y
- a
- n
- g
-  
- d
- i
- i
- n
- p
- u
- t
-  
- k
- a
- s
- i
- r
- .

## Status proyek

- Status: **berfungsi penuh untuk skala kecil-menengah** (MVP produksi ringan). Teruji dengan smoke test otomatis dan diverifikasi lewat screenshot aplikasi yang benar-benar berjalan.
- Dokumentasi: `docs/User-Manual.pdf` dan `docs/Technical-Documentation.pdf`.

## Lisensi

Penggunaan dan modifikasi bebas untuk keperluan internal dan pengembangan lanjutan. Sertakan atribusi bila didistribusikan ulang.

---

## Konsultasi & Implementasi

Produk ini dikembangkan dan didukung oleh **PT Nanu Tech Solution** (Sumba, NTT).
Untuk kebutuhan **implementasi di institusi Anda, pelatihan pengguna, pendampingan deployment**, atau pengembangan lanjutan:

- **WhatsApp:** [+62 877-5012-4895](https://wa.me/6287750124895)
- **Email:** ranusate151126@gmail.com
- **Website:** [nanutechsolution.com](https://nanutechsolution.com)
- **Katalog produk:** [github.com/nanutechsolution/nanutechsolution.github.io](https://github.com/nanutechsolution/nanutechsolution.github.io)

