# PBI-15 · Ulasan dan rating mitra

Zacky · SYM-19 · Direncanakan. Seluruh kasus belum dijalankan.

## Dasar penilaian

Acuan bisnis dari baris PBI-15 pada docs/design/Proposal_SymbioNusa_lengkap.md dan docs/DDL ERD SymbioNusa.sql. Nomor AC lokal menguraikan tujuan uji. Audit statis origin/staging ddabd60.

routes/web.php → ReviewController dan Admin/ReviewModerationController → ReviewRatingRequest, DeleteReviewRequest → ReviewPolicy → app/Services/Review/{ReviewService,ReviewSubmissionGuard,ReviewModerationService,PartnerScoreService}.php. Acuan tests/Feature/Review{Flow,Service,Moderation}Test.php dan tests/Unit/{ReviewEditPolicy,StoreReviewRequest,DeleteReviewRequest,ReviewModel}Test.php.

- **AC15.1** Pengajuan setelah selesai
- **AC15.2** Validasi aspek
- **AC15.3** Penyuntingan
- **AC15.4** Skor dan moderasi

## Prosedur bersama dan data dasar

1. Siapkan PO A selesai untuk Buyer B dan Seller S. Login B, buka /po/{id}/ulasan, pilih mutu 5, ketepatan 4 dan komunikasi 3.
2. Isi komentar “Sesuai sampel”, kirim dan cek /ulasan serta detail milik sendiri. Ulangi dengan akun S pada sesi terpisah.
3. Buka profil dan katalog target yang menampilkan skor. Gunakan PO kedua untuk target sama dengan rating 3,3,3 jika menguji agregasi.
4. Masuk Admin di /admin/moderasi-ulasan, saring, buka komentar, pilih hapus dan isi alasan sebelum konfirmasi.

Setiap baris dimulai dari salinan data dasar baru. Gunakan hanya langkah yang relevan hingga titik variasi, ganti satu nilai sesuai kolom Data, lalu lakukan langkah pada baris. Setelah aksi, tunggu indikator hasil, muat ulang, lalu cocokkan ID, jumlah dan status. Penolakan harus mempertahankan data awal. Sesudah bukti disimpan, tutup sesi dan pulihkan fixture khusus pengujian termasuk berkas. Gunakan PHPUnit untuk nilai yang tidak dapat dikirim melalui kontrol normal.

## Kontrol dan risiko

resources/views/reviews dan admin/reviews. Gunakan name komentar dan grup rating_mutu, rating_ketepatan, rating_komunikasi. Usulkan @review-{aspek}-{nilai}, @review-row-{id}, @moderate-{id}, @partner-score-{id}.

Batas dihitung sejak dibuat_pada, inklusif. Bekukan waktu di PHPUnit untuk detik tepat. ReviewPolicy memeriksa perusahaan dan role aktif. Periksa bahwa snapshot moderasi tidak menjadi skor aktif. Jika satu permukaan skor belum tersedia, tandai gap.

## Matriks kasus

| ID | AC | Prioritas | Layer | Aktor | Prasyarat | Data | Langkah | Ekspektasi | Bukti |
|---|---|---|---|---|---|---|---|---|---|
| DSK-PBI15-001 | AC15.1 | P0 | Dusk | Buyer | PO A | 5,4,3 | Kirim lalu buka riwayat | Satu ulasan target S, rerata 4 | Detail dan ID |
| DSK-PBI15-002 | AC15.1 | P0 | Dusk | Seller | B sudah mengulas | 3,3,3 | Kirim dari sisi S | Target B dan dua arah independen | Detail dan ID |
| DSK-PBI15-003 | AC15.1 | P0 | Dusk | Buyer | PO A | Ulasan kedua | Buka PO lagi, cek opsi penilaian | Tidak dapat membuat ulasan lagi | Detail dan ID |
| DSK-PBI15-004 | AC15.1 | P0 | Dusk | Buyer | PO A | Setelah moderasi | Buka PO lagi, cek opsi penilaian | Tidak dapat membuat ulasan lagi | Detail dan ID |
| DSK-PBI15-005 | AC15.1 | P0 | Dusk | Buyer | PO A | DIBAYAR | Buka form PO berstatus DIBAYAR | Tidak dapat mengulas | Detail dan ID |
| DSK-PBI15-006 | AC15.1 | P0 | Dusk | Buyer | PO A | DITERIMA | Buka form PO berstatus DITERIMA | Tidak dapat mengulas | Detail dan ID |
| DSK-PBI15-007 | AC15.1 | P0 | Dusk | Buyer | PO A | SENGKETA | Buka form PO berstatus SENGKETA | Tidak dapat mengulas | Detail dan ID |
| DSK-PBI15-008 | AC15.1 | P0 | Dusk | Buyer | PO A | DIBATALKAN | Buka form PO berstatus DIBATALKAN | Tidak dapat mengulas | Detail dan ID |
| DSK-PBI15-009 | AC15.1 | P0 | Dusk | Buyer | B2 | PO A | Buka form sebagai perusahaan lain | Ditolak | Detail dan ID |
| DSK-PBI15-010 | AC15.1 | P0 | Dusk | Seller | S | Detail B | Buka URL ulasan B | Isi privat tidak tersedia | Detail dan ID |
| DSK-PBI15-011 | AC15.2 | P1 | Dusk | Buyer | Form A | Mutu kosong | Kosongkan satu aspek lalu kirim | Aspek tersebut wajib | Pesan per field |
| DSK-PBI15-012 | AC15.2 | P1 | Dusk | Buyer | Form A | Ketepatan kosong | Kosongkan satu aspek lalu kirim | Aspek tersebut wajib | Pesan per field |
| DSK-PBI15-013 | AC15.2 | P1 | Dusk | Buyer | Form A | Komunikasi kosong | Kosongkan satu aspek lalu kirim | Aspek tersebut wajib | Pesan per field |
| DSK-PBI15-014 | AC15.2 | P1 | PHPUnit | Buyer | Form A | Mutu 0 | Validasi Mutu 0 sementara dua aspek lain 3 | Galat bilangan bulat atau rentang | Pesan per field |
| DSK-PBI15-015 | AC15.2 | P1 | PHPUnit | Buyer | Form A | Mutu 6 | Validasi Mutu 6 sementara dua aspek lain 3 | Galat bilangan bulat atau rentang | Pesan per field |
| DSK-PBI15-016 | AC15.2 | P1 | PHPUnit | Buyer | Form A | Mutu 1,5 | Validasi Mutu 1,5 sementara dua aspek lain 3 | Galat bilangan bulat atau rentang | Pesan per field |
| DSK-PBI15-017 | AC15.2 | P1 | PHPUnit | Buyer | Form A | Ketepatan 0 | Validasi Ketepatan 0 sementara dua aspek lain 3 | Galat bilangan bulat atau rentang | Pesan per field |
| DSK-PBI15-018 | AC15.2 | P1 | PHPUnit | Buyer | Form A | Ketepatan 6 | Validasi Ketepatan 6 sementara dua aspek lain 3 | Galat bilangan bulat atau rentang | Pesan per field |
| DSK-PBI15-019 | AC15.2 | P1 | PHPUnit | Buyer | Form A | Ketepatan 1,5 | Validasi Ketepatan 1,5 sementara dua aspek lain 3 | Galat bilangan bulat atau rentang | Pesan per field |
| DSK-PBI15-020 | AC15.2 | P1 | PHPUnit | Buyer | Form A | Komunikasi 0 | Validasi Komunikasi 0 sementara dua aspek lain 3 | Galat bilangan bulat atau rentang | Pesan per field |
| DSK-PBI15-021 | AC15.2 | P1 | PHPUnit | Buyer | Form A | Komunikasi 6 | Validasi Komunikasi 6 sementara dua aspek lain 3 | Galat bilangan bulat atau rentang | Pesan per field |
| DSK-PBI15-022 | AC15.2 | P1 | PHPUnit | Buyer | Form A | Komunikasi 1,5 | Validasi Komunikasi 1,5 sementara dua aspek lain 3 | Galat bilangan bulat atau rentang | Pesan per field |
| DSK-PBI15-023 | AC15.2 | P1 | Dusk | Buyer | Form A | 1,1,1 | Pilih semua aspek pada batas dan simpan | Ketiga nilai sama seperti input | Pesan per field |
| DSK-PBI15-024 | AC15.2 | P1 | Dusk | Buyer | Form A | 5,5,5 | Pilih semua aspek pada batas dan simpan | Ketiga nilai sama seperti input | Pesan per field |
| DSK-PBI15-025 | AC15.2 | P1 | Dusk | Buyer | Form A | Kosong | Isi komentar Kosong lalu simpan | Data dapat dibuka ulang tanpa pemotongan | Pesan per field |
| DSK-PBI15-026 | AC15.2 | P1 | Dusk | Buyer | Form A | 511 karakter | Isi komentar 511 karakter lalu simpan | Data dapat dibuka ulang tanpa pemotongan | Pesan per field |
| DSK-PBI15-027 | AC15.2 | P1 | Dusk | Buyer | Form A | 512 karakter | Isi komentar 512 karakter lalu simpan | Data dapat dibuka ulang tanpa pemotongan | Pesan per field |
| DSK-PBI15-028 | AC15.2 | P1 | PHPUnit | Buyer | Form A | 513 karakter | Validasi panjang komentar | Ditolak maksimum 512 | Pesan per field |
| DSK-PBI15-029 | AC15.3 | P1 | Dusk | Buyer | Ulasan dibuat T | T+6 hari | Ubah mutu ke 2 | Nilai berubah dan T tetap | Tanggal dan aspek |
| DSK-PBI15-030 | AC15.3 | P1 | PHPUnit | Buyer | Ulasan dibuat T | T+7 hari kurang 1 detik | Periksa izin update pada T+7 hari kurang 1 detik | Diizinkan | Tanggal dan aspek |
| DSK-PBI15-031 | AC15.3 | P1 | PHPUnit | Buyer | Ulasan dibuat T | T+7 hari | Periksa izin update pada T+7 hari | Diizinkan | Tanggal dan aspek |
| DSK-PBI15-032 | AC15.3 | P0 | PHPUnit | Buyer | Ulasan dibuat T | T+7 hari tambah 1 detik | Periksa izin update | Ditolak | Tanggal dan aspek |
| DSK-PBI15-033 | AC15.3 | P0 | PHPUnit | Buyer | Ulasan dibuat T | T tidak tersedia | Periksa izin update | Ditolak | Tanggal dan aspek |
| DSK-PBI15-034 | AC15.3 | P1 | Dusk | Buyer | Ulasan dibuat T | T+8 hari | Buka riwayat lalu detail | Hanya baca | Tanggal dan aspek |
| DSK-PBI15-035 | AC15.4 | P0 | PHPUnit | Admin | Dua ulasan target S | Skor 4 dan 3 | Cek agregat perusahaan S | Dua ulasan, keseluruhan 3,5 dan aspek 4,0 / 3,5 / 3,0 | Tabel dan agregat |
| DSK-PBI15-036 | AC15.4 | P1 | Dusk | Buyer | Dua ulasan target S | Skor 4 dan 3 | Bandingkan profil dengan katalog | Rerata 3,5 pada kedua lokasi | Tabel dan agregat |
| DSK-PBI15-037 | AC15.4 | P1 | Dusk | Admin | Dua ulasan target S | Rating 3 | Saring daftar | Hanya baris PO kedua | Tabel dan agregat |
| DSK-PBI15-038 | AC15.4 | P1 | Dusk | Admin | Dua ulasan target S | Periode selesai PO kedua | Saring daftar | Hanya baris PO kedua | Tabel dan agregat |
| DSK-PBI15-039 | AC15.4 | P1 | Dusk | Admin | Dua ulasan target S | Komentar 512 | Perluas baris dan cek tanggal WIB | Teks utuh, tanggal sesuai fixture | Tabel dan agregat |
| DSK-PBI15-040 | AC15.4 | P1 | Dusk | Admin | Dua ulasan target S | Alasan kosong | Konfirmasi hapus | Alasan wajib, ulasan tetap | Tabel dan agregat |
| DSK-PBI15-041 | AC15.4 | P1 | PHPUnit | Admin | Dua ulasan target S | Alasan 513 | Validasi alasan | Ditolak maksimum 512 | Tabel dan agregat |
| DSK-PBI15-042 | AC15.4 | P0 | Dusk | Admin | Dua ulasan target S | Alasan 512 | Hapus ulasan pertama lalu cek skor | Tinggal satu, skor 3,0 | Tabel dan agregat |
| DSK-PBI15-043 | AC15.4 | P0 | PHPUnit | Admin | Dua ulasan target S | Pelanggaran | Periksa penyimpanan setelah hapus | Snapshot memuat ulasan terhapus dan alasan | Tabel dan agregat |
| DSK-PBI15-044 | AC15.4 | P0 | Dusk | Seller | Dua ulasan target S | URL moderasi | Buka daftar | Ditolak | Tabel dan agregat |

## Prompt implementasi mendatang

Baca AGENTS.md dan cocokkan ulang SYM-19 dengan SHA sasaran. Klarifikasi celah di atas bersama PM sebelum mengotomasi perilaku yang belum disepakati. Gunakan tests/Browser/Pbi15Test.php dan Pages/Pbi15Page untuk baris Dusk. Petakan tiga digit terakhir ke test_pbi15_NNN. Dahulukan P0, lanjutkan P1 lalu P2. Pada baris PHPUnit perluas tes pendukung yang ada bila belum mencakup variasinya. Cocokkan hasil UI dengan sumber data independen dan lampirkan bukti bernama ID kasus. Tandai baris yang belum memiliki prasyarat sebagai terblokir.
