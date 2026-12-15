# PBI-04 · RFQ dan negosiasi

Dhafi · Rencana, belum dijalankan · origin/staging ddabd60 · SYM-8

## Dasar dan jalur uji

Sumber bisnis di docs/design/Proposal_SymbioNusa_lengkap.md baris PBI-04. Kode AC di bawah adalah pengelompokan kerja lokal. Cocokkan routes/web.php dengan /rfq serta berkas berikut. Semua nama pengujian mengacu pada tests/Feature kecuali bila ditulis lain.

RfqController, RfqPolicy, StoreRfqRequest, CounterOfferRfqRequest, RejectRfqRequest, app/Services/Rfq/RfqService.php, RfqTest. Blade rfq/create dan show, #listings_id_listings, #volume_kg, #harga_per_kg, #tenggat_hari, #catatan. Usulan @rfq-offer-{id}, @rfq-accept, @rfq-withdraw.

**Data dasar** — Kain milik S stok 1000 kg, B mengajukan 800 kg × Rp600, 3 hari, catatan Kering. Kontra S 750 kg × Rp700. D adalah tanggal lokal Asia/Jakarta. N×A berarti teks A berulang N karakter. Setiap variasi memakai salinan data bersih.

1. Masuk B, buka /rfq/create, pilih Kain dan tunggu reload listing_id
2. Isi volume, harga, tenggat dan catatan lalu kirim
3. Buka nomor RFQ di daftar B dan S dalam sesi terpisah
4. S buka detail, pilih penawaran balik, isi nilai kontra dan kirim
5. B muat ulang utas lalu terima, S muat ulang dan cek ringkasan

Untuk variasi field, jalankan urutan utama sampai form terkait, ganti satu nilai, lanjutkan aksi pada baris. Untuk penolakan periksa pesan di field atau validitas HTML, lalu pastikan jumlah dan isi rekaman tetap. Untuk sukses cocokkan identitas, angka dan status di detail atau daftar setelah refresh. Jika masukan tidak dapat diwakili kontrol browser, pisahkan bukti pembatasan UI dan uji server lewat PHPUnit. Verifikasi database, waktu terkontrol dan transaksi bersamaan selalu memakai pengujian pendamping. Simpan bukti dengan ID kasus, bersihkan sesi, berkas dan data sintetis setelah setiap kasus.

## Risiko dan keputusan

Form awal min=1 dengan step 0,01 sedangkan request gt:0. Konfirmasikan kebijakan pecahan di bawah 1. UI menawarkan 1,2,3,5,7 hari sementara request mengizinkan 1–7. Jangan anggap status kedaluwarsa tersimpan sebelum penjadwal.

## Peta cakupan

- Pengajuan — 001
- Kesepakatan — 002
- Pengajuan volume_kg — 003 s.d. 009
- Pengajuan harga_per_kg — 010 s.d. 015
- Pengajuan catatan — 016 s.d. 018
- Kontra volume_kg — 019 s.d. 025
- Kontra harga_per_kg — 026 s.d. 031
- Kontra catatan — 032 s.d. 034
- Validasi tenggat_hari — 035 s.d. 044
- Validasi listings_id_listings — 045 s.d. 047
- Penolakan alasan_penolakan — 048 s.d. 052
- Daftar q — 053 s.d. 054
- Negosiasi — 055 s.d. 067
- Akses — 068 s.d. 071

## Kasus

| ID | AC | Prioritas | Layer | Aktor | Prasyarat | Data | Langkah | Ekspektasi | Bukti |
|---|---|---|---|---|---|---|---|---|---|
| DSK-PBI04-001 | Pengajuan | P0 | Dusk | Buyer | Buyer B dan Seller S terverifikasi, listing tersedia | Dasar | Jalankan 1–3 | TERBUKA dengan nilai awal, tenggat 3 hari | Tangkapan + detail setelah muat ulang |
| DSK-PBI04-002 | Kesepakatan | P0 | Dusk | Buyer + Seller | Buyer B dan Seller S terverifikasi, listing tersedia | Kontra S | Jalankan 1–5 | DISEPAKATI 750 × 700, utas berurutan, tanpa aksi balas | Tangkapan + detail setelah muat ulang |
| DSK-PBI04-003 | Pengajuan volume_kg | P1 | Dusk | Buyer | Buyer B dan Seller S terverifikasi, listing tersedia | volume_kg = 1 | Ajukan RFQ dengan satu perubahan, cek volume_kg dan muat ulang | TERBUKA dan nilai sesuai | Hasil aksi + nilai tersimpan |
| DSK-PBI04-004 | Pengajuan volume_kg | P1 | Dusk | Buyer | Buyer B dan Seller S terverifikasi, listing tersedia | volume_kg = 1000 | Ajukan RFQ dengan satu perubahan, cek volume_kg dan muat ulang | TERBUKA dan nilai sesuai | Hasil aksi + nilai tersimpan |
| DSK-PBI04-005 | Pengajuan volume_kg | P1 | Dusk | Buyer | Buyer B dan Seller S terverifikasi, listing tersedia | volume_kg = kosong | Ajukan RFQ dengan satu perubahan, cek volume_kg dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI04-006 | Pengajuan volume_kg | P1 | Dusk | Buyer | Buyer B dan Seller S terverifikasi, listing tersedia | volume_kg = 0 | Ajukan RFQ dengan satu perubahan, cek volume_kg dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI04-007 | Pengajuan volume_kg | P1 | Dusk | Buyer | Buyer B dan Seller S terverifikasi, listing tersedia | volume_kg = -1 | Ajukan RFQ dengan satu perubahan, cek volume_kg dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI04-008 | Pengajuan volume_kg | P1 | Dusk | Buyer | Buyer B dan Seller S terverifikasi, listing tersedia | volume_kg = 1000.01 | Ajukan RFQ dengan satu perubahan, cek volume_kg dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI04-009 | Pengajuan volume_kg | P1 | PHPUnit | Buyer | Buyer B dan Seller S terverifikasi, listing tersedia | volume_kg = abc | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI04-010 | Pengajuan harga_per_kg | P1 | Dusk | Buyer | Buyer B dan Seller S terverifikasi, listing tersedia | harga_per_kg = 1 | Ajukan RFQ dengan satu perubahan, cek harga_per_kg dan muat ulang | TERBUKA dan nilai sesuai | Hasil aksi + nilai tersimpan |
| DSK-PBI04-011 | Pengajuan harga_per_kg | P1 | Dusk | Buyer | Buyer B dan Seller S terverifikasi, listing tersedia | harga_per_kg = 1.01 | Ajukan RFQ dengan satu perubahan, cek harga_per_kg dan muat ulang | TERBUKA dan nilai sesuai | Hasil aksi + nilai tersimpan |
| DSK-PBI04-012 | Pengajuan harga_per_kg | P1 | Dusk | Buyer | Buyer B dan Seller S terverifikasi, listing tersedia | harga_per_kg = kosong | Ajukan RFQ dengan satu perubahan, cek harga_per_kg dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI04-013 | Pengajuan harga_per_kg | P1 | Dusk | Buyer | Buyer B dan Seller S terverifikasi, listing tersedia | harga_per_kg = 0 | Ajukan RFQ dengan satu perubahan, cek harga_per_kg dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI04-014 | Pengajuan harga_per_kg | P1 | Dusk | Buyer | Buyer B dan Seller S terverifikasi, listing tersedia | harga_per_kg = -1 | Ajukan RFQ dengan satu perubahan, cek harga_per_kg dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI04-015 | Pengajuan harga_per_kg | P1 | PHPUnit | Buyer | Buyer B dan Seller S terverifikasi, listing tersedia | harga_per_kg = abc | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI04-016 | Pengajuan catatan | P1 | Dusk | Buyer | Buyer B dan Seller S terverifikasi, listing tersedia | catatan = kosong | Ajukan RFQ dengan satu perubahan, cek catatan dan muat ulang | TERBUKA dan nilai sesuai | Hasil aksi + nilai tersimpan |
| DSK-PBI04-017 | Pengajuan catatan | P1 | Dusk | Buyer | Buyer B dan Seller S terverifikasi, listing tersedia | catatan = 255×A | Ajukan RFQ dengan satu perubahan, cek catatan dan muat ulang | TERBUKA dan nilai sesuai | Hasil aksi + nilai tersimpan |
| DSK-PBI04-018 | Pengajuan catatan | P1 | Dusk | Buyer | Buyer B dan Seller S terverifikasi, listing tersedia | catatan = 256×A | Ajukan RFQ dengan satu perubahan, cek catatan dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI04-019 | Kontra volume_kg | P1 | Dusk | Seller | RFQ baru B | volume_kg = 1 | Kirim kontra dengan satu perubahan, cek volume_kg dan muat ulang | NEGOSIASI dan satu tawaran tambahan | Hasil aksi + nilai tersimpan |
| DSK-PBI04-020 | Kontra volume_kg | P1 | Dusk | Seller | RFQ baru B | volume_kg = 1000 | Kirim kontra dengan satu perubahan, cek volume_kg dan muat ulang | NEGOSIASI dan satu tawaran tambahan | Hasil aksi + nilai tersimpan |
| DSK-PBI04-021 | Kontra volume_kg | P1 | Dusk | Seller | RFQ baru B | volume_kg = kosong | Kirim kontra dengan satu perubahan, cek volume_kg dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI04-022 | Kontra volume_kg | P1 | Dusk | Seller | RFQ baru B | volume_kg = 0 | Kirim kontra dengan satu perubahan, cek volume_kg dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI04-023 | Kontra volume_kg | P1 | Dusk | Seller | RFQ baru B | volume_kg = -1 | Kirim kontra dengan satu perubahan, cek volume_kg dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI04-024 | Kontra volume_kg | P1 | Dusk | Seller | RFQ baru B | volume_kg = 1000.01 | Kirim kontra dengan satu perubahan, cek volume_kg dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI04-025 | Kontra volume_kg | P1 | PHPUnit | Seller | RFQ baru B | volume_kg = abc | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI04-026 | Kontra harga_per_kg | P1 | Dusk | Seller | RFQ baru B | harga_per_kg = 1 | Kirim kontra dengan satu perubahan, cek harga_per_kg dan muat ulang | NEGOSIASI dan satu tawaran tambahan | Hasil aksi + nilai tersimpan |
| DSK-PBI04-027 | Kontra harga_per_kg | P1 | Dusk | Seller | RFQ baru B | harga_per_kg = 1.01 | Kirim kontra dengan satu perubahan, cek harga_per_kg dan muat ulang | NEGOSIASI dan satu tawaran tambahan | Hasil aksi + nilai tersimpan |
| DSK-PBI04-028 | Kontra harga_per_kg | P1 | Dusk | Seller | RFQ baru B | harga_per_kg = kosong | Kirim kontra dengan satu perubahan, cek harga_per_kg dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI04-029 | Kontra harga_per_kg | P1 | Dusk | Seller | RFQ baru B | harga_per_kg = 0 | Kirim kontra dengan satu perubahan, cek harga_per_kg dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI04-030 | Kontra harga_per_kg | P1 | Dusk | Seller | RFQ baru B | harga_per_kg = -1 | Kirim kontra dengan satu perubahan, cek harga_per_kg dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI04-031 | Kontra harga_per_kg | P1 | PHPUnit | Seller | RFQ baru B | harga_per_kg = abc | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI04-032 | Kontra catatan | P1 | Dusk | Seller | RFQ baru B | catatan = kosong | Kirim kontra dengan satu perubahan, cek catatan dan muat ulang | NEGOSIASI dan satu tawaran tambahan | Hasil aksi + nilai tersimpan |
| DSK-PBI04-033 | Kontra catatan | P1 | Dusk | Seller | RFQ baru B | catatan = 255×A | Kirim kontra dengan satu perubahan, cek catatan dan muat ulang | NEGOSIASI dan satu tawaran tambahan | Hasil aksi + nilai tersimpan |
| DSK-PBI04-034 | Kontra catatan | P1 | Dusk | Seller | RFQ baru B | catatan = 256×A | Kirim kontra dengan satu perubahan, cek catatan dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI04-035 | Validasi tenggat_hari | P1 | Dusk | Buyer | Buyer B dan Seller S terverifikasi, listing tersedia | tenggat_hari = 1 | Kirim formulir utama dengan satu perubahan, cek tenggat_hari dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI04-036 | Validasi tenggat_hari | P1 | Dusk | Buyer | Buyer B dan Seller S terverifikasi, listing tersedia | tenggat_hari = 2 | Kirim formulir utama dengan satu perubahan, cek tenggat_hari dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI04-037 | Validasi tenggat_hari | P1 | Dusk | Buyer | Buyer B dan Seller S terverifikasi, listing tersedia | tenggat_hari = 3 | Kirim formulir utama dengan satu perubahan, cek tenggat_hari dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI04-038 | Validasi tenggat_hari | P1 | PHPUnit | Buyer | Buyer B dan Seller S terverifikasi, listing tersedia | tenggat_hari = 4 | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Lolos validasi dan tersimpan satu kali | Respons + selisih basis data |
| DSK-PBI04-039 | Validasi tenggat_hari | P1 | Dusk | Buyer | Buyer B dan Seller S terverifikasi, listing tersedia | tenggat_hari = 5 | Kirim formulir utama dengan satu perubahan, cek tenggat_hari dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI04-040 | Validasi tenggat_hari | P1 | PHPUnit | Buyer | Buyer B dan Seller S terverifikasi, listing tersedia | tenggat_hari = 6 | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Lolos validasi dan tersimpan satu kali | Respons + selisih basis data |
| DSK-PBI04-041 | Validasi tenggat_hari | P1 | Dusk | Buyer | Buyer B dan Seller S terverifikasi, listing tersedia | tenggat_hari = 7 | Kirim formulir utama dengan satu perubahan, cek tenggat_hari dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI04-042 | Validasi tenggat_hari | P1 | PHPUnit | Buyer | Buyer B dan Seller S terverifikasi, listing tersedia | tenggat_hari = 0 | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI04-043 | Validasi tenggat_hari | P1 | PHPUnit | Buyer | Buyer B dan Seller S terverifikasi, listing tersedia | tenggat_hari = 8 | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI04-044 | Validasi tenggat_hari | P1 | PHPUnit | Buyer | Buyer B dan Seller S terverifikasi, listing tersedia | tenggat_hari = 1.5 | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI04-045 | Validasi listings_id_listings | P1 | Dusk | Buyer | Buyer B dan Seller S terverifikasi, listing tersedia | listings_id_listings = kosong | Kirim formulir utama dengan satu perubahan, cek listings_id_listings dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI04-046 | Validasi listings_id_listings | P1 | PHPUnit | Buyer | Buyer B dan Seller S terverifikasi, listing tersedia | listings_id_listings = milik sendiri | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI04-047 | Validasi listings_id_listings | P1 | PHPUnit | Buyer | Buyer B dan Seller S terverifikasi, listing tersedia | listings_id_listings = ID hilang | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI04-048 | Penolakan alasan_penolakan | P1 | Dusk | Seller | RFQ baru | alasan_penolakan = 3×A | Tolak RFQ dengan satu perubahan, cek alasan_penolakan dan muat ulang | DITOLAK dengan alasan | Hasil aksi + nilai tersimpan |
| DSK-PBI04-049 | Penolakan alasan_penolakan | P1 | Dusk | Seller | RFQ baru | alasan_penolakan = 255×A | Tolak RFQ dengan satu perubahan, cek alasan_penolakan dan muat ulang | DITOLAK dengan alasan | Hasil aksi + nilai tersimpan |
| DSK-PBI04-050 | Penolakan alasan_penolakan | P1 | Dusk | Seller | RFQ baru | alasan_penolakan = kosong | Tolak RFQ dengan satu perubahan, cek alasan_penolakan dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI04-051 | Penolakan alasan_penolakan | P1 | Dusk | Seller | RFQ baru | alasan_penolakan = 2×A | Tolak RFQ dengan satu perubahan, cek alasan_penolakan dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI04-052 | Penolakan alasan_penolakan | P1 | PHPUnit | Seller | RFQ baru | alasan_penolakan = 256×A | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI04-053 | Daftar q | P2 | Dusk | Buyer | Dua RFQ B | q = nomor RFQ | Buka daftar, terapkan filter, periksa baris, bersihkan filter | Hanya baris cocok lalu seluruh baris berizin kembali | Daftar sebelum dan sesudah |
| DSK-PBI04-054 | Daftar q | P2 | Dusk | Buyer | Dua RFQ B | q = Kain | Buka daftar, terapkan filter, periksa baris, bersihkan filter | Hanya baris cocok lalu seluruh baris berizin kembali | Daftar sebelum dan sesudah |
| DSK-PBI04-055 | Negosiasi | P0 | Dusk | Seller | RFQ milik B dan S | Baru | Terima langsung | DISEPAKATI 800 × 600 | Tangkapan + detail setelah muat ulang |
| DSK-PBI04-056 | Negosiasi | P0 | Dusk | Buyer | RFQ milik B dan S | Baru | Tarik pengajuan | DITARIK, Seller tak bisa menerima | Tangkapan + detail setelah muat ulang |
| DSK-PBI04-057 | Negosiasi | P0 | Dusk | Buyer | RFQ milik B dan S | Sudah dibalas | Cek aksi tarik | Penarikan tidak tersedia | Tangkapan + detail setelah muat ulang |
| DSK-PBI04-058 | Negosiasi | P0 | Dusk | Buyer | RFQ milik B dan S | Baru | Periksa aksi menerima sendiri | Tidak tersedia | Tangkapan + detail setelah muat ulang |
| DSK-PBI04-059 | Negosiasi | P0 | Dusk | Buyer | RFQ milik B dan S | Kontra S | Balas 725 kg × 680 | Utasan baru B, giliran S | Tangkapan + detail setelah muat ulang |
| DSK-PBI04-060 | Negosiasi | P0 | Dusk | Seller | RFQ milik B dan S | Kontra S | Cek aksi membalas lagi | Tidak boleh dua kali berturut-turut | Tangkapan + detail setelah muat ulang |
| DSK-PBI04-061 | Negosiasi | P0 | Dusk | Buyer/Seller | RFQ milik B dan S | Tawaran keempat | Pihak berikut membalas | Tawaran kelima masuk | Tangkapan + detail setelah muat ulang |
| DSK-PBI04-062 | Negosiasi | P0 | Dusk | Buyer/Seller | RFQ milik B dan S | Tawaran kelima | Buka utas sebagai lawan | Hanya terima atau tolak untuk negosiasi | Tangkapan + detail setelah muat ulang |
| DSK-PBI04-063 | Negosiasi | P0 | Dusk | Seller | RFQ milik B dan S | Stok turun ke 700 | Balas 750 kg | Ditolak tanpa tawaran baru | Tangkapan + detail setelah muat ulang |
| DSK-PBI04-064 | Negosiasi | P0 | PHPUnit | Sistem | RFQ milik B dan S | TERBUKA lewat waktu | Jalankan ExpireOverdueRfqCommand | KEDALUWARSA | Respons + selisih basis data |
| DSK-PBI04-065 | Negosiasi | P0 | PHPUnit | Sistem | RFQ milik B dan S | NEGOSIASI lewat waktu | Jalankan ExpireOverdueRfqCommand | KEDALUWARSA | Respons + selisih basis data |
| DSK-PBI04-066 | Negosiasi | P0 | PHPUnit | Sistem | RFQ milik B dan S | DISEPAKATI lewat waktu | Jalankan ExpireOverdueRfqCommand | Tetap disepakati | Respons + selisih basis data |
| DSK-PBI04-067 | Negosiasi | P0 | Dusk | Buyer | RFQ milik B dan S | B belum terverifikasi | Buka form baru | Pembuatan diblokir | Tangkapan + detail setelah muat ulang |
| DSK-PBI04-068 | Akses | P0 | Dusk | Tamu | ID sah, sesi sesuai aktor | /rfq/{id B} | Buka langsung, periksa tujuan dan isi | Diarahkan ke login tanpa data | Tujuan akhir dan halaman penolakan |
| DSK-PBI04-069 | Akses | P0 | Dusk | Buyer lain | ID sah, sesi sesuai aktor | /rfq/{id B} | Buka langsung, periksa tujuan dan isi | Akses ditolak tanpa detail atau tombol mutasi | Tujuan akhir dan halaman penolakan |
| DSK-PBI04-070 | Akses | P0 | Dusk | Seller lain | ID sah, sesi sesuai aktor | /rfq/{id B} | Buka langsung, periksa tujuan dan isi | Akses ditolak tanpa detail atau tombol mutasi | Tujuan akhir dan halaman penolakan |
| DSK-PBI04-071 | Akses | P0 | Dusk | Inspector | ID sah, sesi sesuai aktor | /rfq/{id B} | Buka langsung, periksa tujuan dan isi | Akses ditolak tanpa detail atau tombol mutasi | Tujuan akhir dan halaman penolakan |

## Arahan implementasi untuk Dhafi

> Baca AGENTS.md dan ulangi pemeriksaan sumber PBI-04 pada SHA yang akan diuji. Siapkan tests/Browser/PBI04/PBI04Test.php dan Pages/PBI04Page.php sebagai usulan. Gunakan test_pbi04_NNN sesuai nomor kasus. Dahulukan P0 lalu P1, perluas P2 setelah stabil. Kaitkan tiap hasil dengan ID dan bukti, gunakan akun terpisah dan tunggu perubahan DOM yang spesifik. Jangan membuat ulang pengujian server yang sudah memadai. Catat ketidaksesuaian untuk PM sebelum menetapkan ekspektasi baru.
