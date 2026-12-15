# PBI-19 · Laporan hasil verifikasi mutu

Rosita · SYM-23 · Terblokir hingga UI dan kontrak tersedia. Seluruh kasus belum dijalankan.

## Dasar penilaian

Acuan bisnis dari baris PBI-19 pada docs/design/Proposal_SymbioNusa_lengkap.md dan docs/DDL ERD SymbioNusa.sql. Nomor AC lokal menguraikan tujuan uji. Audit statis origin/staging ddabd60.

Rencana proposal InspectionResultController dan InspectionEvaluator. Belum ditemukan alur finalisasi khusus pada routes/web.php di staging maupun tambahan cabang origin/rosita d10188e. DDL inspection_results unik per inspections_id_inspection. tests/Feature/InspectionAssignmentTest.php dan DocumentVerificationTest.php hanya memeriksa prasyarat.

- **AC19.1** Pengisian dan revisi
- **AC19.2** Kelengkapan final
- **AC19.3** Evaluasi ambang ilustratif
- **AC19.4** Akses hasil

## Prosedur bersama dan data dasar

1. Siapkan PO A INSPEKSI, I1 ditugaskan, dokumen SETUJU. Usulkan fixture kategori berparameter P maksimum 10,00 dan Q minimum 5,00 dengan batas inklusif untuk ilustrasi. Validasi skema, operator, unit serta presisi bersama PM.
2. Masuk I1, buka tugas A, pilih laporan, cocokkan templat. Isi P 9,00 dan Q 6,00. Pilih sumber FOTO, lampirkan sampel.jpg sah lalu simpan draf.
3. Buka kembali, revisi dan tinjau evaluasi. Pilih finalisasi dan konfirmasi. Periksa laporan, PO, riwayat dan hak baca masing-masing pihak.

Setiap baris dimulai dari salinan data dasar baru. Gunakan hanya langkah yang relevan hingga titik variasi, ganti satu nilai sesuai kolom Data, lalu lakukan langkah pada baris. Setelah aksi, tunggu indikator hasil, muat ulang, lalu cocokkan ID, jumlah dan status. Penolakan harus mempertahankan data awal. Sesudah bukti disimpan, tutup sesi dan pulihkan fixture khusus pengujian termasuk berkas. Gunakan PHPUnit untuk nilai yang tidak dapat dikirim melalui kontrol normal.

## Kontrol dan risiko

Usulan @quality-task-{id}, @param-{key}, @source, @attachment, @quality-draft, @quality-final, @quality-outcome. DDL memuat parameter_uji JSON, sumber_bukti FOTO / LAB / LAPANGAN, lampiran_url, hasil dan status DRAF / FINAL.

Seluruh hasil di bawah adalah target desain. PM perlu menetapkan data wajib saat draf atau final, kombinasi bukti, aturan jika legalitas ditolak, dan pembulatan. Parameter contoh tidak menggantikan aturan penerimaan barang PBI-12. Batas berkas uji 5 MiB bersifat asumsi teknis sampai request tersedia.

## Matriks kasus

| ID | AC | Prioritas | Layer | Aktor | Prasyarat | Data | Langkah | Ekspektasi | Bukti |
|---|---|---|---|---|---|---|---|---|---|
| DSK-PBI19-001 | AC19.1 | P1 | Dusk | Inspector | I1 mode DESK | Kategori dua parameter | Buka laporan A | P dan Q sesuai templat, tanpa parameter kategori lain | Form dan draf |
| DSK-PBI19-002 | AC19.1 | P1 | Dusk | Inspector | I1 mode DESK | FOTO jpg | Pilih sumber dan lampiran lalu simpan | DRAF mempertahankan sumber, data dan lampiran | Form dan draf |
| DSK-PBI19-003 | AC19.1 | P1 | Dusk | Inspector | I1 mode DESK | FOTO png | Pilih sumber dan lampiran lalu simpan | DRAF mempertahankan sumber, data dan lampiran | Form dan draf |
| DSK-PBI19-004 | AC19.1 | P1 | Dusk | Inspector | I1 mode DESK | LAB pdf | Pilih sumber dan lampiran lalu simpan | DRAF mempertahankan sumber, data dan lampiran | Form dan draf |
| DSK-PBI19-005 | AC19.1 | P0 | Dusk | Inspector | Tugas Lapangan | LAPANGAN | Catat hasil pemeriksaan luar lalu simpan | DRAF sumber LAPANGAN | Form dan draf |
| DSK-PBI19-006 | AC19.1 | P1 | Dusk | Inspector | I1 mode DESK | P 9 menjadi 8 | Revisi lalu buka kembali | Satu laporan, P 8 dan PO INSPEKSI | Form dan draf |
| DSK-PBI19-007 | AC19.1 | P1 | Dusk | Inspector | I1 mode DESK | Ubah lalu batal | Keluar tanpa menyimpan | Nilai tersimpan sebelumnya tetap | Form dan draf |
| DSK-PBI19-008 | AC19.1 | P0 | PHPUnit | Inspector | I1 mode DESK | Draf kedua | Coba simpan dua hasil pada tugas sama | Tidak ada dua baris untuk satu inspeksi | Form dan draf |
| DSK-PBI19-009 | AC19.2 | P1 | Dusk | Inspector | Draf lengkap | P kosong | Finalisasi setelah menghilangkan syarat P kosong | Usulan blokir final sampai lengkap, menunggu kontrak | Validasi dan status |
| DSK-PBI19-010 | AC19.2 | P1 | Dusk | Inspector | Draf lengkap | Q kosong | Finalisasi setelah menghilangkan syarat Q kosong | Usulan blokir final sampai lengkap, menunggu kontrak | Validasi dan status |
| DSK-PBI19-011 | AC19.2 | P1 | Dusk | Inspector | Draf lengkap | P bukan angka | Finalisasi setelah menghilangkan syarat P bukan angka | Usulan blokir final sampai lengkap, menunggu kontrak | Validasi dan status |
| DSK-PBI19-012 | AC19.2 | P1 | Dusk | Inspector | Draf lengkap | Sumber kosong | Finalisasi setelah menghilangkan syarat Sumber kosong | Usulan blokir final sampai lengkap, menunggu kontrak | Validasi dan status |
| DSK-PBI19-013 | AC19.2 | P1 | Dusk | Inspector | Draf lengkap | Bukti wajib hilang | Finalisasi setelah menghilangkan syarat Bukti wajib hilang | Usulan blokir final sampai lengkap, menunggu kontrak | Validasi dan status |
| DSK-PBI19-014 | AC19.2 | P1 | Dusk | Inspector | Draf lengkap | Sertifikat wajib hilang | Finalisasi setelah menghilangkan syarat Sertifikat wajib hilang | Usulan blokir final sampai lengkap, menunggu kontrak | Validasi dan status |
| DSK-PBI19-015 | AC19.2 | P1 | Dusk | Inspector | Draf lengkap | TXT | Unggah berkas lalu simpan | Ditolak tanpa referensi berkas baru | Validasi dan status |
| DSK-PBI19-016 | AC19.2 | P1 | Dusk | Inspector | Draf lengkap | PNG melebihi 5 MiB satu byte | Unggah berkas lalu simpan | Ditolak tanpa referensi berkas baru | Validasi dan status |
| DSK-PBI19-017 | AC19.2 | P1 | Dusk | Inspector | Draf lengkap | PDF kosong | Unggah berkas lalu simpan | Ditolak tanpa referensi berkas baru | Validasi dan status |
| DSK-PBI19-018 | AC19.2 | P1 | Dusk | Inspector | Draf lengkap | JPG tepat 5 MiB | Unggah sampel sah | Diterima bila batas inklusif 5120 KiB | Validasi dan status |
| DSK-PBI19-019 | AC19.2 | P1 | Dusk | Inspector | Draf lengkap | JPG 5 MiB kurang satu byte | Unggah sampel sah | Diterima bila batas inklusif 5120 KiB | Validasi dan status |
| DSK-PBI19-020 | AC19.3 | P0 | Dusk | Inspector | Draf lengkap | P 9,99 Q 5,01 | Finalisasi dengan P 9,99 Q 5,01 | LULUS, FINAL dan PO LOLOS_INSPEKSI | Hasil dan riwayat |
| DSK-PBI19-021 | AC19.3 | P0 | Dusk | Inspector | Draf lengkap | P 10,00 Q 5,00 | Finalisasi dengan P 10,00 Q 5,00 | LULUS, FINAL dan PO LOLOS_INSPEKSI | Hasil dan riwayat |
| DSK-PBI19-022 | AC19.3 | P0 | Dusk | Inspector | Draf lengkap | P 10,00 Q 6,00 | Finalisasi dengan P 10,00 Q 6,00 | LULUS, FINAL dan PO LOLOS_INSPEKSI | Hasil dan riwayat |
| DSK-PBI19-023 | AC19.3 | P0 | Dusk | Inspector | Draf lengkap | P 9,00 Q 5,00 | Finalisasi dengan P 9,00 Q 5,00 | LULUS, FINAL dan PO LOLOS_INSPEKSI | Hasil dan riwayat |
| DSK-PBI19-024 | AC19.3 | P0 | Dusk | Inspector | Draf lengkap | P 10,01 Q 5,01 | Finalisasi dengan P 10,01 Q 5,01 | GAGAL, FINAL dan PO GAGAL_INSPEKSI | Hasil dan riwayat |
| DSK-PBI19-025 | AC19.3 | P0 | Dusk | Inspector | Draf lengkap | P 9,99 Q 4,99 | Finalisasi dengan P 9,99 Q 4,99 | GAGAL, FINAL dan PO GAGAL_INSPEKSI | Hasil dan riwayat |
| DSK-PBI19-026 | AC19.3 | P0 | Dusk | Inspector | Draf lengkap | P 10,01 Q 4,99 | Finalisasi dengan P 10,01 Q 4,99 | GAGAL, FINAL dan PO GAGAL_INSPEKSI | Hasil dan riwayat |
| DSK-PBI19-027 | AC19.3 | P0 | Dusk | Inspector | Draf lengkap | P gagal lalu direvisi lolos | Perbaiki sebelum final dan konfirmasi | Keputusan dari nilai terakhir, satu perubahan riwayat | Hasil dan riwayat |
| DSK-PBI19-028 | AC19.3 | P0 | Dusk | Inspector | Draf lengkap | Konfirmasi dibatalkan | Klik final lalu batal | Tetap DRAF dan PO INSPEKSI | Hasil dan riwayat |
| DSK-PBI19-029 | AC19.3 | P0 | Dusk | Inspector | Draf lengkap | Kirim ulang | Konfirmasi dua kali dari dua tab | Satu hasil final dan satu transisi | Hasil dan riwayat |
| DSK-PBI19-030 | AC19.3 | P0 | PHPUnit | Inspector | Draf lengkap | Gagal mencatat riwayat | Simulasikan kegagalan transaksi | Tidak ada hasil final parsial | Hasil dan riwayat |
| DSK-PBI19-031 | AC19.4 | P0 | Dusk | Inspector | Laporan FINAL A | Revisi | Coba aksi Revisi | Laporan tetap utuh | Detail dan aksi |
| DSK-PBI19-032 | AC19.4 | P0 | Dusk | Inspector | Laporan FINAL A | Hapus | Coba aksi Hapus | Laporan tetap utuh | Detail dan aksi |
| DSK-PBI19-033 | AC19.4 | P0 | Dusk | Inspector | Draf milik I1 | I2 | Buka draf I1 dari akun berbeda | Draf tidak dapat diubah | Detail dan aksi |
| DSK-PBI19-034 | AC19.4 | P1 | Dusk | Buyer | Laporan FINAL A | Pihak B | Buka hasil dari PO | Baca laporan sendiri tanpa ubah | Detail dan aksi |
| DSK-PBI19-035 | AC19.4 | P1 | Dusk | Seller | Laporan FINAL A | Pihak S | Buka hasil dari PO | Baca laporan sendiri tanpa ubah | Detail dan aksi |
| DSK-PBI19-036 | AC19.4 | P1 | Dusk | Admin | Laporan FINAL A | Pemantauan | Buka hasil A | Baca laporan tanpa ubah | Detail dan aksi |
| DSK-PBI19-037 | AC19.4 | P0 | Dusk | Buyer | Laporan FINAL A | B2 luar PO | Buka laporan A | Tidak dapat membaca atau mengunduh | Detail dan aksi |

## Prompt implementasi mendatang

Baca AGENTS.md dan cocokkan ulang SYM-23 dengan SHA sasaran. Klarifikasi celah di atas bersama PM sebelum mengotomasi perilaku yang belum disepakati. Gunakan tests/Browser/Pbi19Test.php dan Pages/Pbi19Page untuk baris Dusk. Petakan tiga digit terakhir ke test_pbi19_NNN. Dahulukan P0, lanjutkan P1 lalu P2. Pada baris PHPUnit perluas tes pendukung yang ada bila belum mencakup variasinya. Cocokkan hasil UI dengan sumber data independen dan lampirkan bukti bernama ID kasus. Tandai baris yang belum memiliki prasyarat sebagai terblokir.
