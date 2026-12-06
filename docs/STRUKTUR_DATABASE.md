# Struktur database

Database kasirwise_pos_db memakai nominal rupiah DECIMAL tanpa pecahan. Foreign key menjaga hubungan historis. Primary key transaksi sekaligus menjadi nomor tampilan KW- diikuti enam digit.

| Tabel | Fungsi dan relasi |
|---|---|
| users | Username unik, hash password, nama, status dan peran. Menjadi aktor stok, kasir dan pelanggan. |
| categories | Nama unik dan status aktif. Satu kategori memiliki banyak produk. |
| products | Harga berlaku, stok, minimum, satuan, gambar dan waktu pembaruan. SKU dan barcode unik. |
| orders | Satu dokumen untuk transaksi POS atau pesanan Online. Menyimpan pelanggan, kasir, status, waktu pembayaran, metode, total dan uang diterima. Token unik melindungi dari pengiriman ulang. |
| items | Detail pesanan atau struk dengan kunci gabungan order_id dan product_id. Snapshot nama, kategori, harga jual, harga beli dan jumlah menjaga laporan historis. |
| movements | Jurnal stok dengan delta bertanda, saldo setelah perubahan, alasan, aktor, referensi pesanan dan waktu. |
| audit | Catatan tindakan petugas dan pelanggan. Retur dicatat dengan alasan dan referensi KW. |
| settings | Nama toko, lokasi dan pesan penutup struk. |

**Alur transaksi.** POS menghitung harga resmi dan mengunci produk secara berurutan. Setelah pembayaran valid, status selesai, detail dan pergerakan stok disimpan dalam satu transaksi database. Kegagalan menyebabkan rollback. Pembeli langsung memiliki customer NULL. Data Online dan referensi pelanggan dari 1.0 bersifat historis.

**Retur.** Owner dapat memproses retur penuh dari Selesai ke Dikembalikan dan stok kembali satu kali.

**Laporan.** Penjualan = Σ(qty × harga jual snapshot). HPP = Σ(qty × harga beli snapshot). Keuntungan kotor = penjualan − HPP. Kembalian = diterima − total. Filter laporan memakai paid_at dan hanya menghitung status Selesai. Retur mengoreksi periode penjualan asal. Pembatalan pesanan belum dibayar tidak memiliki jurnal stok.
