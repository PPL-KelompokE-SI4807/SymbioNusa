# PBI-06 · Penerbitan invoice

Dhafi · Rencana, belum dijalankan · origin/staging ddabd60 · SYM-10

## Dasar dan jalur uji

Sumber bisnis di docs/design/Proposal_SymbioNusa_lengkap.md baris PBI-06. Kode AC di bawah adalah pengelompokan kerja lokal. Cocokkan routes/web.php dengan /seller/invoices/daftar serta berkas berikut. Semua nama pengujian mengacu pada tests/Feature kecuali bila ditulis lain.

InvoiceController, InvoicePolicy, StoreInvoiceRequest, VoidInvoiceRequest, IndexSellerInvoiceRequest, Services/Invoice/{InvoiceService,InvoiceNumberGenerator,SellerInvoiceList}. Bandingkan Invoice*Test, SellerInvoiceListTest dan BuyerInvoiceListTest. Blade invoices/create, seller-actions, download-link, pdf. Field purchase_orders_id_purchase_order dan alasan. Usulan @invoice-issue, @invoice-download, @invoice-void-confirm.

**Data dasar** — 800 kg × Rp600, D = 13 Desember 2026 WIB dengan jam terkontrol, belum ada invoice tahun 2026. D adalah tanggal lokal Asia/Jakarta. N×A berarti teks A berulang N karakter. Setiap variasi memakai salinan data bersih.

1. Masuk S, buka /seller/invoices/terbitkan
2. Pilih PO dan cocokkan pembeli, volume, harga, total serta tempo
3. Terbitkan, buka daftar dan cari nomor baru
4. Buka /invoices/{id}, klik tautan PDF dan tunggu file selesai
5. Masuk B di /buyer/invoices/daftar, cocokkan detail dan aksi pembayaran

Untuk variasi field, jalankan urutan utama sampai form terkait, ganti satu nilai, lanjutkan aksi pada baris. Untuk penolakan periksa pesan di field atau validitas HTML, lalu pastikan jumlah dan isi rekaman tetap. Untuk sukses cocokkan identitas, angka dan status di detail atau daftar setelah refresh. Jika masukan tidak dapat diwakili kontrol browser, pisahkan bukti pembatasan UI dan uji server lewat PHPUnit. Verifikasi database, waktu terkontrol dan transaksi bersamaan selalu memakai pengujian pendamping. Simpan bukti dengan ID kasus, bersihkan sesi, berkas dan data sintetis setelah setiap kasus.

## Risiko dan keputusan

Void aktif di config/invoices.php pada baseline. PO tetap INVOICED setelah void menurut InvoiceVoidTest. Klarifikasi jalur penagihan pengganti sebelum menuntut terbit ulang. Pisahkan keberhasilan klik unduh dari respons PDF, konten dan otorisasi server.

## Peta cakupan

- Penerbitan — 001
- Validasi purchase_orders_id_purchase_order — 002 s.d. 006
- Integritas — 007 s.d. 015
- Daftar q — 016
- Daftar buyer — 017
- Daftar period — 018
- Daftar status — 019
- Filter — 020 s.d. 024
- Umur tagihan — 025 s.d. 032
- PDF — 033 s.d. 034
- Void alasan — 035 s.d. 039
- Larangan void — 040 s.d. 044
- Void — 045 s.d. 046
- Akses — 047 s.d. 052

## Kasus

| ID | AC | Prioritas | Layer | Aktor | Prasyarat | Data | Langkah | Ekspektasi | Bukti |
|---|---|---|---|---|---|---|---|---|---|
| DSK-PBI06-001 | Penerbitan | P0 | Dusk | Seller + Buyer | PO B milik S lolos inspeksi tanpa invoice | Dasar | Jalankan 1–5 | INV-2026-0001 TERBIT Rp480.000 tempo 16 Des, PO INVOICED | Tangkapan + detail setelah muat ulang |
| DSK-PBI06-002 | Validasi purchase_orders_id_purchase_order | P1 | Dusk | Seller | PO B milik S lolos inspeksi tanpa invoice | purchase_orders_id_purchase_order = kosong | Kirim formulir utama dengan satu perubahan, cek purchase_orders_id_purchase_order dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI06-003 | Validasi purchase_orders_id_purchase_order | P1 | PHPUnit | Seller | PO B milik S lolos inspeksi tanpa invoice | purchase_orders_id_purchase_order = ID hilang | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI06-004 | Validasi purchase_orders_id_purchase_order | P1 | PHPUnit | Seller | PO B milik S lolos inspeksi tanpa invoice | purchase_orders_id_purchase_order = PO Seller lain | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI06-005 | Validasi purchase_orders_id_purchase_order | P1 | PHPUnit | Seller | PO B milik S lolos inspeksi tanpa invoice | purchase_orders_id_purchase_order = belum lolos | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI06-006 | Validasi purchase_orders_id_purchase_order | P1 | PHPUnit | Seller | PO B milik S lolos inspeksi tanpa invoice | purchase_orders_id_purchase_order = sudah ditagih | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI06-007 | Integritas | P0 | PHPUnit | Seller | Data sesuai kasus | INV-2026-0009 VOID | Terbitkan baru | Berikutnya 0010 | Respons + selisih basis data |
| DSK-PBI06-008 | Integritas | P0 | PHPUnit | Seller | Data sesuai kasus | 1 Jan 2027 | Terbitkan pertama tahun baru | INV-2027-0001 | Respons + selisih basis data |
| DSK-PBI06-009 | Integritas | P0 | PHPUnit | Seller | Data sesuai kasus | Nomor bentrok | Simulasikan benturan indeks | Nomor berikutnya unik | Respons + selisih basis data |
| DSK-PBI06-010 | Integritas | P0 | PHPUnit | Seller | Data sesuai kasus | Notifikasi gagal | Paksa kegagalan saat terbit | Rollback invoice dan PO | Respons + selisih basis data |
| DSK-PBI06-011 | Integritas | P0 | PHPUnit | Seller | Data sesuai kasus | Riwayat gagal | Paksa kegagalan saat terbit | Tidak ada invoice parsial | Respons + selisih basis data |
| DSK-PBI06-012 | Integritas | P0 | PHPUnit | Seller | Data sesuai kasus | Buyer aktif dan nonaktif | Terbitkan dan periksa penerima | Hanya B aktif perusahaan terkait | Respons + selisih basis data |
| DSK-PBI06-013 | Integritas | P0 | Dusk | Seller | Data sesuai kasus | Penyesuaian −Rp6000 | Selesaikan penerimaan, buka tagihan | Total asli Rp480.000 tetap | Tangkapan + detail setelah muat ulang |
| DSK-PBI06-014 | Integritas | P0 | Dusk | Seller | Data sesuai kasus | Dua tab | Terbitkan dari keduanya | Satu invoice dan satu transisi | Tangkapan + detail setelah muat ulang |
| DSK-PBI06-015 | Integritas | P0 | Dusk | Seller | Data sesuai kasus | 21 tagihan | Buka halaman kedua | 20 lalu 1 tanpa duplikasi | Tangkapan + detail setelah muat ulang |
| DSK-PBI06-016 | Daftar q | P2 | Dusk | Seller | Dua pembeli dan periode berbeda | q = INV-2026-0001 | Buka daftar, terapkan filter, periksa baris, bersihkan filter | Hanya baris cocok lalu seluruh baris berizin kembali | Daftar sebelum dan sesudah |
| DSK-PBI06-017 | Daftar buyer | P2 | Dusk | Seller | Dua pembeli dan periode berbeda | buyer = B | Buka daftar, terapkan filter, periksa baris, bersihkan filter | Hanya baris cocok lalu seluruh baris berizin kembali | Daftar sebelum dan sesudah |
| DSK-PBI06-018 | Daftar period | P2 | Dusk | Seller | Dua pembeli dan periode berbeda | period = 2026-12 | Buka daftar, terapkan filter, periksa baris, bersihkan filter | Hanya baris cocok lalu seluruh baris berizin kembali | Daftar sebelum dan sesudah |
| DSK-PBI06-019 | Daftar status | P2 | Dusk | Seller | Dua pembeli dan periode berbeda | status = TERBIT | Buka daftar, terapkan filter, periksa baris, bersihkan filter | Hanya baris cocok lalu seluruh baris berizin kembali | Daftar sebelum dan sesudah |
| DSK-PBI06-020 | Filter | P1 | PHPUnit | Seller | Daftar tersedia | q 101×A | Kirim filter daftar | Validasi filter | Respons + selisih basis data |
| DSK-PBI06-021 | Filter | P1 | PHPUnit | Seller | Daftar tersedia | buyer 0 | Kirim filter daftar | Validasi filter | Respons + selisih basis data |
| DSK-PBI06-022 | Filter | P1 | PHPUnit | Seller | Daftar tersedia | buyer 2147483648 | Kirim filter daftar | Validasi filter | Respons + selisih basis data |
| DSK-PBI06-023 | Filter | P1 | PHPUnit | Seller | Daftar tersedia | status salah | Kirim filter daftar | Validasi filter | Respons + selisih basis data |
| DSK-PBI06-024 | Filter | P1 | PHPUnit | Seller | Daftar tersedia | period 12-2026 | Kirim filter daftar | Validasi filter | Respons + selisih basis data |
| DSK-PBI06-025 | Umur tagihan | P1 | Dusk | Seller | Satu invoice sesuai kondisi | D+1 | Buka rekap dan cek jumlah serta nominal | Rp480.000 belum lewat | Tangkapan + detail setelah muat ulang |
| DSK-PBI06-026 | Umur tagihan | P1 | Dusk | Seller | Satu invoice sesuai kondisi | D | Buka rekap dan cek jumlah serta nominal | Rp480.000 belum lewat | Tangkapan + detail setelah muat ulang |
| DSK-PBI06-027 | Umur tagihan | P1 | Dusk | Seller | Satu invoice sesuai kondisi | D−1 | Buka rekap dan cek jumlah serta nominal | Rp480.000 terlambat singkat | Tangkapan + detail setelah muat ulang |
| DSK-PBI06-028 | Umur tagihan | P1 | Dusk | Seller | Satu invoice sesuai kondisi | D−3 | Buka rekap dan cek jumlah serta nominal | Rp480.000 terlambat singkat | Tangkapan + detail setelah muat ulang |
| DSK-PBI06-029 | Umur tagihan | P1 | Dusk | Seller | Satu invoice sesuai kondisi | D−4 | Buka rekap dan cek jumlah serta nominal | Rp480.000 terlambat panjang | Tangkapan + detail setelah muat ulang |
| DSK-PBI06-030 | Umur tagihan | P1 | Dusk | Seller | Satu invoice sesuai kondisi | tanpa tempo | Buka rekap dan cek jumlah serta nominal | Rp480.000 hanya total | Tangkapan + detail setelah muat ulang |
| DSK-PBI06-031 | Umur tagihan | P1 | Dusk | Seller | Satu invoice sesuai kondisi | DIBAYAR | Buka rekap dan cek jumlah serta nominal | Rp480.000 lunas | Tangkapan + detail setelah muat ulang |
| DSK-PBI06-032 | Umur tagihan | P1 | Dusk | Seller | Satu invoice sesuai kondisi | VOID | Buka rekap dan cek jumlah serta nominal | Rp480.000 dikecualikan | Tangkapan + detail setelah muat ulang |
| DSK-PBI06-033 | PDF | P0 | Dusk | Buyer | Invoice terkait | TERBIT | Unduh PDF, cek file dan nomor | PDF tidak kosong memuat nomor, pihak dan Rp480.000 | Nama file dan isi PDF sintetis |
| DSK-PBI06-034 | PDF | P0 | Dusk | Seller | Invoice terkait | TERBIT | Unduh PDF, cek file dan nomor | PDF tidak kosong memuat nomor, pihak dan Rp480.000 | Nama file dan isi PDF sintetis |
| DSK-PBI06-035 | Void alasan | P1 | Dusk | Seller | TERBIT tanpa pembayaran | alasan = 1×A | Konfirmasi void dengan satu perubahan, cek alasan dan muat ulang | VOID dengan alasan, PO tetap INVOICED | Hasil aksi + nilai tersimpan |
| DSK-PBI06-036 | Void alasan | P1 | Dusk | Seller | TERBIT tanpa pembayaran | alasan = 500×A | Konfirmasi void dengan satu perubahan, cek alasan dan muat ulang | VOID dengan alasan, PO tetap INVOICED | Hasil aksi + nilai tersimpan |
| DSK-PBI06-037 | Void alasan | P1 | Dusk | Seller | TERBIT tanpa pembayaran | alasan = kosong | Konfirmasi void dengan satu perubahan, cek alasan dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI06-038 | Void alasan | P1 | Dusk | Seller | TERBIT tanpa pembayaran | alasan = spasi | Konfirmasi void dengan satu perubahan, cek alasan dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI06-039 | Void alasan | P1 | PHPUnit | Seller | TERBIT tanpa pembayaran | alasan = 501×A | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI06-040 | Larangan void | P0 | PHPUnit | Seller | Invoice sesuai kondisi | DIBAYAR | Periksa aksi dan uji penolakan route | Void diblokir, status tetap | Respons + selisih basis data |
| DSK-PBI06-041 | Larangan void | P0 | PHPUnit | Seller | Invoice sesuai kondisi | Bukti MENUNGGU | Periksa aksi dan uji penolakan route | Void diblokir, status tetap | Respons + selisih basis data |
| DSK-PBI06-042 | Larangan void | P0 | PHPUnit | Seller | Invoice sesuai kondisi | Bukti VALID | Periksa aksi dan uji penolakan route | Void diblokir, status tetap | Respons + selisih basis data |
| DSK-PBI06-043 | Larangan void | P0 | PHPUnit | Seller | Invoice sesuai kondisi | Sudah VOID | Periksa aksi dan uji penolakan route | Void diblokir, status tetap | Respons + selisih basis data |
| DSK-PBI06-044 | Larangan void | P0 | PHPUnit | Seller | Invoice sesuai kondisi | Konfigurasi void mati | Periksa aksi dan uji penolakan route | Void diblokir, status tetap | Respons + selisih basis data |
| DSK-PBI06-045 | Void | P1 | Dusk | Seller | TERBIT | Salah tagih | Buka dialog void lalu batalkan | TERBIT tanpa audit void | Tangkapan + detail setelah muat ulang |
| DSK-PBI06-046 | Void | P0 | Dusk | Seller + Buyer | TERBIT | Salah tagih | Konfirmasi void, masuk sebagai B, cek detail | Masih dapat dibaca tanpa PDF dan unggah bukti | Tangkapan + detail setelah muat ulang |
| DSK-PBI06-047 | Akses | P0 | Dusk | Tamu | ID sah, sesi sesuai aktor | /invoices/{id B} | Buka langsung, periksa tujuan dan isi | Diarahkan ke login tanpa data | Tujuan akhir dan halaman penolakan |
| DSK-PBI06-048 | Akses | P0 | Dusk | Buyer luar | ID sah, sesi sesuai aktor | /invoices/{id B} | Buka langsung, periksa tujuan dan isi | Akses ditolak tanpa detail atau tombol mutasi | Tujuan akhir dan halaman penolakan |
| DSK-PBI06-049 | Akses | P0 | Dusk | Seller luar | ID sah, sesi sesuai aktor | /invoices/{id B} | Buka langsung, periksa tujuan dan isi | Akses ditolak tanpa detail atau tombol mutasi | Tujuan akhir dan halaman penolakan |
| DSK-PBI06-050 | Akses | P0 | Dusk | Admin | ID sah, sesi sesuai aktor | /invoices/{id B} | Buka langsung, periksa tujuan dan isi | Akses ditolak tanpa detail atau tombol mutasi | Tujuan akhir dan halaman penolakan |
| DSK-PBI06-051 | Akses | P0 | Dusk | Inspector | ID sah, sesi sesuai aktor | /invoices/{id B} | Buka langsung, periksa tujuan dan isi | Akses ditolak tanpa detail atau tombol mutasi | Tujuan akhir dan halaman penolakan |
| DSK-PBI06-052 | Akses | P0 | Dusk | Buyer | ID sah, sesi sesuai aktor | /seller/invoices/terbitkan | Buka langsung, periksa tujuan dan isi | Akses ditolak tanpa detail atau tombol mutasi | Tujuan akhir dan halaman penolakan |

## Arahan implementasi untuk Dhafi

> Baca AGENTS.md dan ulangi pemeriksaan sumber PBI-06 pada SHA yang akan diuji. Siapkan tests/Browser/PBI06/PBI06Test.php dan Pages/PBI06Page.php sebagai usulan. Gunakan test_pbi06_NNN sesuai nomor kasus. Dahulukan P0 lalu P1, perluas P2 setelah stabil. Kaitkan tiap hasil dengan ID dan bukti, gunakan akun terpisah dan tunggu perubahan DOM yang spesifik. Jangan membuat ulang pengujian server yang sudah memadai. Catat ketidaksesuaian untuk PM sebelum menetapkan ekspektasi baru.
