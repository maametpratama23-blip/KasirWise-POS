# KasirWise POS 1.1 · Catatan perubahan

- Owner dan Admin/Kasir merupakan dua peran operasional. Saat aplikasi menerima permintaan berikutnya, sesi pelanggan versi lama kehilangan akses.
- Beranda menjadi pengenalan sistem minimarket. Login menampilkan pintasan owner, admin, dan kasir2. Daftar akun internal hanya berisi staf.
- Registrasi, katalog belanja publik, keranjang pelanggan, checkout, daftar/detail pesanan online serta aksi terima, siapkan, bayar dan batalkan pesanan online dinonaktifkan di server.
- POS menyimpan transaksi untuk Pelanggan Umum. Kolom barcode mendapat fokus ketika dibuka dan sesudah penambahan produk. Pindai ulang menambah kuantitas satu unit. Total pembayaran diperbesar.
- Dashboard, laporan, struk, jurnal stok dan perhitungan historis tetap memakai tabel 1.0. Detail transaksi yang telah dibayar tersedia dari Riwayat transaksi. Nama pelanggan pada transaksi lama masih dapat dibaca petugas berwenang. Retur penuh tersedia bagi Owner.
- Paket patch berisi file aplikasi serta panduan yang berubah. Skema dan seed SQL pada paket lengkap identik dengan versi 1.0. Lima record akun pelanggan lama dipertahankan demi relasi dan tidak bisa dipakai untuk masuk.
