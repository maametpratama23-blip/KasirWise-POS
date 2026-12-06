# Isi awal KasirWise Mart

| Kategori | Produk | Kategori | Produk |
|---|---:|---|---:|
| Minuman | 20 | Kebutuhan Rumah Tangga | 12 |
| Makanan Ringan | 20 | Susu dan Olahan | 10 |
| Sembako | 15 | Bumbu Masak | 10 |
| Mi Instan | 15 | Kopi dan Teh | 8 |
| Biskuit dan Roti | 15 | Makanan Kaleng | 8 |
| Perawatan Tubuh | 12 | Alat Tulis | 5 |

Total 150 produk, 12 kategori, 3 akun petugas yang dapat masuk (1 Owner dan 2 kasir), serta 5 record pelanggan historis tanpa akses. Seed memuat 80 transaksi lunas dengan 240 baris detail, serta 10 pesanan tambahan dengan 30 baris detail. Sepuluh pesanan arsip versi 1.0 terdiri atas 3 menunggu diproses, 3 sedang diproses, 2 menunggu pembayaran dan 2 dibatalkan. Transaksi lunas mencakup 26 pesanan online selesai. Data relatif terhadap tanggal impor (30 hari kalender termasuk hari impor).

Setiap produk mendapat satu jurnal stok masuk awal. Terdapat 240 jurnal pengeluaran barang. Saldo akhir sama dengan jumlah seluruh delta setiap produk. Tiga produk habis dan delapan produk menipis. Barcode internal adalah angka 2900000000000 + ID produk untuk data awal. Contoh 2900000000001 untuk Air Mineral 600 ml. Barcode ini hanya kode internal.

**Asal aset.** Sebanyak 150 SVG katalog digambar secara programatis khusus demo, dengan teks, siluet, warna dan ukuran kemasan yang bervariasi. SVG bukan foto atau kemasan resmi merek. Fallback terpisah untuk aset gagal dimuat. Bootstrap CSS 5.3.3, Bootstrap Icons 1.11.3 dan Chart.js 4.4.8 disertakan lokal di assets/vendor. Pustaka berlisensi MIT, pemberitahuan lisensi disertakan. Tidak ada ketergantungan layanan gambar daring.

Seluruh identitas toko, harga, stok, transaksi dan aktivitas awal adalah simulasi akademik.
