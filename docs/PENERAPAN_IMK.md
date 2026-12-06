# Penerapan IMK

Pemetaan desain untuk bahan observasi mahasiswa. Tidak ada pengukuran usability dengan partisipan dalam paket ini.

| Delapan aturan Shneiderman | Implementasi dan lokasi |
|---|---|
| Konsistensi | Tombol hijau untuk aksi utama, format rupiah, menu tetap per role. |
| Universal usability | Label Indonesia, POS responsif, fokus keyboard, scanner dapat digantikan keyboard. |
| Feedback informatif | Toast penambahan produk, total dan kekurangan uang diperbarui langsung. |
| Dialog dengan akhir jelas | Pembayaran selesai menghasilkan nomor transaksi dan struk. |
| Pencegahan kesalahan | Validasi harga di server, stok dikunci saat penjualan, tombol bayar dibatasi oleh validasi. |
| Pembalikan tindakan | Ubah jumlah, hapus barang, retur penuh dengan alasan. |
| Kendali pengguna | Pengguna memilih kategori, metode pembayaran dan waktu konfirmasi. |
| Kurangi beban ingatan | Foto, nama, harga, jumlah, stok dan total tersedia saat memilih barang. |

| Prinsip Norman | Contoh |
|---|---|
| Visibility | Total pembayaran, saldo stok dan status transaksi terlihat. |
| Feedback | Kembalian, notifikasi simpan dan status berhasil. |
| Affordance | Tombol Tambah, input barcode dan kontrol jumlah diberi label. |
| Constraints | Stok habis, hak akses dan status alur membatasi aksi. |
| Consistency | Komponen label, ikon, kartu dan tabel dipakai lintas halaman. |
| Mapping | Tombol + dan − berada di samping kuantitas barang yang diubah. |

| Heuristik Nielsen | Contoh di aplikasi |
|---|---|
| Visibilitas status | Keranjang menampilkan kuantitas dan total. |
| Kesesuaian dengan dunia pengguna | Istilah kasir, uang pas, kembalian, dan struk. |
| Kendali dan kebebasan | Hapus barang atau koreksi kuantitas sebelum membayar. |
| Konsistensi dan standar | Format rupiah dan navigasi per peran. |
| Pencegahan kesalahan | Periksa kekurangan uang, SKU unik dan stok. |
| Pengenalan dibanding hafalan | Foto, kategori dan pintasan akun demonstrasi. |
| Fleksibilitas dan efisiensi | Input barcode Enter serta nominal cepat. |
| Estetika minimalis | Dashboard kasir berfokus pada pekerjaan operasional. |
| Mengenali dan memulihkan kesalahan | Pesan kekurangan uang atau stok meminta koreksi spesifik. |
| Bantuan dan dokumentasi | Panduan interaktif per peran dan panduan HTML offline. |

## Kontras yang diperiksa

Perhitungan numerik sRGB dengan linearitas per kanal, luminans relatif dan (L terang + 0,05)/(L gelap + 0,05). Pemeriksaan ini mencakup pasangan teks di bawah.

| Teks | Latar | Rasio | Ambang 4,5 |
|---|---|---:|---|
| #FFFFFF | #047857 | 5.48:1 | PASS |
| #FFFFFF | #064E3B | 9.72:1 | PASS |
| #1E293B | #FFFFFF | 14.63:1 | PASS |
| #475569 | #F8FAFC | 7.24:1 | PASS |
| #064E3B | #E6F3E9 | 8.50:1 | PASS |
| #8E1717 | #FCE6E4 | 7.69:1 | PASS |
| #79420C | #FFF2CD | 7.25:1 | PASS |
| #284A71 | #E5EDF7 | 7.71:1 | PASS |

## Halaman untuk screenshot mahasiswa

Beranda → Masuk petugas → Mulai transaksi. Dashboard Owner → grafik 7/30 hari → Laporan. POS → barcode → nominal uang kurang → struk → Riwayat stok. Gunakan akun demo dan beri keterangan simulasi akademik pada gambar.
