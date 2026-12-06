# Update dari KasirWise POS 1.0 ke 1.1

Gunakan UPDATE_KasirWise_POS_1_1.zip untuk toko yang sudah berjalan. Tidak ada migrasi SQL. Seluruh konfigurasi koneksi, produk, gambar katalog atau unggahan, harga, saldo, transaksi, dan akun lama memakai instalasi yang sama.

1. Selesaikan transaksi berjalan. Jika masih ada pesanan online yang sungguh perlu dilayani, selesaikan di versi 1.0 sebelum pembaruan. Setelah pembaruan, dokumen yang belum lunas tetap berada di database sebagai arsip dan tidak bisa diproses dari UI.
2. Keluar dari aplikasi. Buat salinan seluruh folder C:/xampp/htdocs/kasirwise_pos ke folder cadangan bertanggal **di luar htdocs**. Untuk salinan data lokal terkini, buka phpMyAdmin → kasirwise_pos_db → Export → Quick → SQL → Export. Simpan berkas bersama cadangan.
3. Hentikan Apache di XAMPP sementara menyalin file. Ekstrak ZIP patch di folder sementara. Salin **isi** folder kasirwise_pos dari patch ke C:/xampp/htdocs/kasirwise_pos/. Pada Windows pilih **Replace the files in the destination**. Gabungkan isi folder, jangan hapus folder lama atau membuat folder kasirwise_pos kedua di dalamnya.
4. Jalankan Apache dan MySQL. Buka http://localhost/kasirwise_pos/ dan tekan Ctrl+F5. Gunakan akun Owner atau Kasir yang sudah ada. Biarkan database dan config/database.php memakai konfigurasi toko saat ini.
5. Cek nama toko, satu harga atau stok yang pernah diubah, dan satu struk lama. Pada POS, pindai kode dua kali. Periksa jumlah 2 lalu kosongkan keranjang jika hanya memeriksa pemasangan.

## Pemulihan versi

Hentikan Apache, pindahkan folder aplikasi 1.1 ke luar htdocs dan salin kembali folder cadangan 1.0. Jalankan Apache. Skema database kompatibel dengan kedua versi, sehingga rollback kode cukup untuk membatalkan patch. Mengimpor cadangan database lama juga akan memundurkan transaksi yang terjadi setelah waktu ekspor.

## Instalasi baru

Gunakan KasirWise_POS_1_1_Final.zip. Salin folder kasirwise_pos ke htdocs, jalankan Apache/MySQL, buat database kosong kasirwise_pos_db dan impor database.sql **sekali**. Lihat PANDUAN_KASIRWISE_POS.html untuk panduan bergambar.
