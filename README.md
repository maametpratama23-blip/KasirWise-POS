# KasirWise POS 1.1 Academic MVP

**Simple. Fast. Reliable.** KasirWise Mart merupakan minimarket simulasi di Kota Batam. Kasir melayani pembelian langsung. Owner memantau penjualan, laporan, dan persediaan. Untuk instalasi lama ikuti PANDUAN_UPDATE_1_1.md.

**Judul** — Perancangan dan Evaluasi UI/UX KasirWise POS Berbasis Website Menggunakan Pendekatan User-Centered Design untuk UMKM di Kota Batam.

Slamet Hidayat · 2422043 · Semester 5 · Teknik Komputer · Institut Teknologi Batam (ITEBA)  
Interaksi Manusia dan Komputer (IMK) · Zainul Munir, MeTC · 2026/2027

## Instalasi di Windows

1. Ekstrak ZIP. Salin folder **kasirwise_pos** ke **C:/xampp/htdocs/**. Periksa bahwa **C:/xampp/htdocs/kasirwise_pos/index.php** ada tepat di lokasi tersebut.
2. Jalankan Apache dan MySQL dari XAMPP Control Panel. Gunakan PHP 8.2+ dengan PDO MySQL.
3. Buka http://localhost/phpmyadmin/ dan buat database kosong **kasirwise_pos_db** dengan utf8mb4. Pilih database, klik **Import**, pilih **database.sql** dari folder aplikasi, lalu **Go / Impor** sekali. Seed sudah berisi semua akun, gambar yang dirujuk, serta transaksi. Impor ulang ke database berisi data akan ditolak.
4. Buka http://localhost/kasirwise_pos/ → **Masuk** → pilih tombol akun demo → **Masuk**. Untuk membuka source di VS Code pilih **File → Open Folder → kasirwise_pos**.
5. Bila password MySQL atau port berbeda, sesuaikan **config/database.php**. Bawaan localhost, root, password kosong. Jika Apache memakai port 8080, gunakan http://localhost:8080/kasirwise_pos/.

## Akun demonstrasi lokal

| Username | Password | Fungsi |
|---|---|---|
| owner | Owner123! | Dashboard, POS, produk, kategori, stok, akun, retur penuh, laporan, pengaturan |
| admin | Admin123! | Kasir, pesanan masuk dan transaksi yang ditangani |
| kasir2 | Kasir123! | Kasir kedua |

Kredensial bersifat publik untuk demo lokal. Ganti sebelum penggunaan publik dan hapus pintasan kredensial di halaman login. Owner membuat akun kasir. Akun nonaktif kehilangan akses pada permintaan berikutnya.

## Arsitektur dan penggunaan

PHP modular, PDO, MariaDB/MySQL InnoDB, Bootstrap 5, Bootstrap Icons, JavaScript dan Chart.js. Aset frontend lokal. Browser memproses pencarian, filter, paginasi, perhitungan pratinjau dan keranjang. PHP memverifikasi hak akses, kuantitas, harga, stok dan pembayaran. Instalasi biasa cukup menggunakan XAMPP dan browser dengan JavaScript aktif.

| Lokasi | Isi |
|---|---|
| index.php | Router, otorisasi halaman, navigasi dan layout bersama |
| config/database.php | Konfigurasi PDO |
| app/core.php, actions.php | Sesi, validasi, hak akses dan perubahan data atomik |
| app/views.php, manage.php, guides.php | POS, laporan dan pengelolaan toko |
| assets | CSS, JavaScript, ilustrasi dan pustaka lokal |
| database.sql | Skema, relasi, snapshot transaksi dan seed |
| docs | Struktur database, IMK, pengujian, skenario dan sumber aset |
| tests/integrasi.py | Uji pengembang untuk database uji terisolasi |
| PANDUAN_KASIRWISE_POS.html | Panduan instalasi dan penggunaan yang dapat dibuka langsung |

Tabel users, categories, products, orders, items, movements, audit dan settings dijelaskan di docs/STRUKTUR_DATABASE.md.

## Batas penggunaan

Waktu transaksi WIB. Semua pembayaran adalah demonstrasi. QR tidak memindahkan uang. Stok diperiksa kembali saat kasir mengonfirmasi pembayaran. Keranjang disimpan per akun dan tab browser. Retur penuh mengeluarkan transaksi dari penjualan untuk periode transaksi asal. Diskon bernilai nol di MVP. PDF melalui dialog cetak browser. Tidak ada pengiriman, reservasi stok, biaya operasional, retur parsial, atau payment gateway. Gunakan database uji tersendiri untuk skrip integrasi karena skenario melakukan penjualan dan perubahan produk.

## Transparansi akademik

AI membantu menghasilkan source code, ilustrasi kemasan, data simulasi, dokumentasi dan skrip uji teknis. Mahasiswa bertanggung jawab atas peninjauan, Figma, evaluasi dengan partisipan dan laporan penelitian. Seluruh identitas toko, harga, persediaan serta transaksi adalah data simulasi akademik. Tidak ada data responden atau skor SUS.
