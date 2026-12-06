# Hasil regresi KasirWise POS 1.1

40 PASS, 0 FAIL, 0 NOT RUN pada skenario bernomor di bawah. Lingkungan Linux, PHP 8.4 dengan PDO MySQL, MariaDB 11.8, Chromium headless. tests/integrasi.py menggunakan HTTP, browser dan pembanding SQL terhadap database uji terpisah.

| ID | Pemeriksaan aktual | Hasil |
|---|---|---|
| T01 | Login Owner | PASS |
| T02 | Login kasir utama | PASS |
| T03 | Login kasir kedua dan penolakan login pelanggan lama | PASS |
| T04 | Rute belanja lama dan aksi online ditolak untuk tamu, kasir dan Owner | PASS |
| T05 | Tamu ditolak di dashboard | PASS |
| T06 | Kasir ditolak di manajemen produk | PASS |
| T07 | Kasir ditolak di laporan Owner | PASS |
| T08 | 12 kategori dan fokus awal pada barcode | PASS |
| T09 | 150 nama produk unik | PASS |
| T10 | 150 ilustrasi lokal berhasil dimuat dan diparse | PASS |
| T11 | Cari nama produk | PASS |
| T12 | Filter kategori Alat Tulis | PASS |
| T13 | Pemindaian barcode via keyboard dan Enter | PASS |
| T14 | Scan berulang menggandakan kuantitas, fokus kembali, input kosong | PASS |
| T15 | Kurangi jumlah satu unit | PASS |
| T16 | Hapus barang dan periksa keranjang kosong | PASS |
| T17 | Subtotal dua air mineral Rp7.000 | PASS |
| T18 | Pembayaran tunai menghasilkan struk | PASS |
| T19 | Kembalian Rp3.000 dari Rp10.000 | PASS |
| T20 | Backend menolak uang kurang | PASS |
| T21 | QRIS simulasi berhasil | PASS |
| T22 | Saldo stok berkurang sesuai kuantitas | PASS |
| T23 | Backend menolak jumlah melebihi stok | PASS |
| T24 | Pengiriman ulang token tidak menambah penjualan atau mengurangi stok kedua kali | PASS |
| T25 | Struk dan angka kembalian | PASS |
| T26 | Pembeli tanpa identitas, customer NULL dan kanal POS | PASS |
| T27 | Kasir kedua ditolak dari struk milik kasir lain | PASS |
| T28 | Owner membuka detail transaksi online lunas versi lama | PASS |
| T29 | Detail pesanan arsip belum dibayar ditolak | PASS |
| T30 | PDF struk 80 mm dan sidebar tersembunyi saat cetak | PASS |
| T31 | Owner menambah produk | PASS |
| T32 | Owner mengedit harga | PASS |
| T33 | Owner menerima stok masuk | PASS |
| T34 | Pendapatan dan keuntungan dibandingkan dengan agregasi SQL | PASS |
| T35 | Filter tanggal, metode dan kasir | PASS |
| T36 | Ekspor CSV | PASS |
| T37 | POS mobile 390 × 844, tambah barang dan akses keranjang | PASS |
| T38 | Logout melalui menu mobile dan penolakan akses berikutnya | PASS |
| T39 | Rekonsiliasi total transaksi dan semua saldo persediaan | PASS |
| T40 | Seed versi lama berhasil diimpor dengan 80 transaksi lunas dan 240 detail | PASS |

## Uji khusus pembaruan

- PASS — pasang patch di atas salinan aplikasi asli saat sesi pelanggan 1.0 masih aktif. Permintaan berikutnya kehilangan akses pelanggan dan rute belanja langsung ditolak.
- PASS — hash isi baris dari seluruh delapan tabel sama sebelum dan setelah patch, termasuk harga produk serta nama toko yang telah disesuaikan untuk uji. Skema, seed dan 150 gambar produk sama persis dengan sumber versi 1.0.
- PASS — retur penuh mengembalikan stok sekali, pengajuan kedua ditolak. CSRF salah ditolak. Grafik 30 hari menampilkan 30 label dan halaman manajemen dapat dibuka Owner.
- PASS — pemeriksaan sintaks tujuh file PHP. Integritas ZIP diperiksa, dan hasil penggabungan patch dengan 1.0 dibandingkan dengan isi paket lengkap.

## Batas verifikasi

NOT RUN — XAMPP Windows secara langsung, scanner USB fisik dan printer thermal fisik. Input scanner diuji sebagai rangkaian tombol diakhiri Enter. Cetak diuji hingga PDF dari browser. Uji ini tidak mencakup pengujian usability oleh responden.
