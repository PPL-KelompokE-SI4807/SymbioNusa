# PBI-18 · Penugasan inspeksi

Rosita · SYM-22 · Direncanakan. Seluruh kasus belum dijalankan.

## Dasar penilaian

Acuan bisnis dari baris PBI-18 pada docs/design/Proposal_SymbioNusa_lengkap.md dan docs/DDL ERD SymbioNusa.sql. Nomor AC lokal menguraikan tujuan uji. Audit statis origin/staging ddabd60.

routes/web.php → Admin/InspectionAssignmentController → AssignInspectionRequest, InspectionPolicy → app/Services/Inspector/{InspectionModeAdvisor,InspectorMatchingService,InspectionAssignmentService}.php. tests/Feature/InspectionAssignmentTest.php mencakup rekomendasi, penugasan, konflik, pembatalan dan daftar tugas.

- **AC18.1** Seleksi PO dan mode
- **AC18.2** Kandidat
- **AC18.3** Penugasan dan validasi
- **AC18.4** Pembatalan dan alih tugas

## Prosedur bersama dan data dasar

1. Login Admin aktif, buka /admin/penugasan-inspeksi, cari PO A DIKONFIRMASI kategori K rendah tanpa wajib lab, volume 500 kg, Seller Bandung.
2. Klik tugaskan dan catat mode serta alasan. Pilih I1 aktif bersertifikat K wilayah Bandung tanpa beban. Jika mengganti mode isi alasan “Perlu cek lokasi”.
3. Tetapkan besok jam 09.00 WIB lalu kirim. Buka detail dan riwayat. Login I1 di sesi kedua, buka /inspector/tugas-inspeksi dan daftar verifikasi.
4. Untuk konflik, buat tugas aktif pada PO lain dengan I1 di hari yang sama. Untuk pembatalan buka detail A sebagai Admin, pilih batal lalu konfirmasi.

Setiap baris dimulai dari salinan data dasar baru. Gunakan hanya langkah yang relevan hingga titik variasi, ganti satu nilai sesuai kolom Data, lalu lakukan langkah pada baris. Setelah aksi, tunggu indikator hasil, muat ulang, lalu cocokkan ID, jumlah dan status. Penolakan harus mempertahankan data awal. Sesudah bukti disimpan, tutup sesi dan pulihkan fixture khusus pengujian termasuk berkas. Gunakan PHPUnit untuk nilai yang tidak dapat dikirim melalui kontrol normal.

## Kontrol dan risiko

resources/views/admin/inspections/create.blade.php memakai name users_id_user, mode_verifikasi, is_override, alasan_mode dan jadwal. Usulkan @assignment-{po}, @candidate-{id}, @mode-reason dan @task-{id}.

Advisor tidak memakai riwayat Seller dalam percabangan. Matching memberi skor rendah kepada kandidat tak cocok dan tetap mengembalikan koleksi terurut. Bandingkan UI dengan proposal yang membatasi pilihan. Konflik dihitung seharian. cancelInspection tidak menunjukkan transisi PO kembali DIKONFIRMASI. reassignInspection ada di layanan, rute penugasan ulang tidak ditemukan.

## Matriks kasus

| ID | AC | Prioritas | Layer | Aktor | Prasyarat | Data | Langkah | Ekspektasi | Bukti |
|---|---|---|---|---|---|---|---|---|---|
| DSK-PBI18-001 | AC18.1 | P1 | Dusk | Admin | Data A | Nomor PO | Cari A dengan Nomor PO | A muncul sekali | Antrian dan rekomendasi |
| DSK-PBI18-002 | AC18.1 | P1 | Dusk | Admin | Data A | Nama Seller | Cari A dengan Nama Seller | A muncul sekali | Antrian dan rekomendasi |
| DSK-PBI18-003 | AC18.1 | P1 | Dusk | Admin | Data A | Nama Buyer | Cari A dengan Nama Buyer | A muncul sekali | Antrian dan rekomendasi |
| DSK-PBI18-004 | AC18.1 | P1 | Dusk | Admin | Data A | DRAF | Cari PO kontrol | Tidak muncul untuk penugasan baru | Antrian dan rekomendasi |
| DSK-PBI18-005 | AC18.1 | P1 | Dusk | Admin | Data A | INSPEKSI | Cari PO kontrol | Tidak muncul untuk penugasan baru | Antrian dan rekomendasi |
| DSK-PBI18-006 | AC18.1 | P1 | Dusk | Admin | Data A | DIKONFIRMASI dengan tugas aktif | Cari PO kontrol | Tidak muncul untuk penugasan baru | Antrian dan rekomendasi |
| DSK-PBI18-007 | AC18.1 | P1 | Dusk | Admin | Data A | 9999,99 kg | Buka form dengan volume 9999,99 kg | DESK karena tidak melebihi batas | Antrian dan rekomendasi |
| DSK-PBI18-008 | AC18.1 | P1 | Dusk | Admin | Data A | 10000 kg | Buka form dengan volume 10000 kg | DESK karena tidak melebihi batas | Antrian dan rekomendasi |
| DSK-PBI18-009 | AC18.1 | P0 | Dusk | Admin | Data A | 10000,01 kg | Buka form dengan 10000,01 kg | LAPANGAN dan alasan sesuai pemicu | Antrian dan rekomendasi |
| DSK-PBI18-010 | AC18.1 | P0 | Dusk | Admin | Data A | Risiko TINGGI | Buka form dengan Risiko TINGGI | LAPANGAN dan alasan sesuai pemicu | Antrian dan rekomendasi |
| DSK-PBI18-011 | AC18.1 | P0 | Dusk | Admin | Data A | Wajib lab | Buka form dengan Wajib lab | LAPANGAN dan alasan sesuai pemicu | Antrian dan rekomendasi |
| DSK-PBI18-012 | AC18.1 | P1 | Dusk | Admin | Data A | Riwayat Seller buruk | Bandingkan dengan Seller tanpa riwayat | Advisor kini memberi hasil sama, terblokir untuk syarat historis | Antrian dan rekomendasi |
| DSK-PBI18-013 | AC18.2 | P0 | Dusk | Admin | Data A | Akun nonaktif | Periksa opsi I1 | I1 dikecualikan | Daftar kandidat |
| DSK-PBI18-014 | AC18.2 | P0 | Dusk | Admin | Data A | Profil nonaktif | Periksa opsi I1 | I1 dikecualikan | Daftar kandidat |
| DSK-PBI18-015 | AC18.2 | P0 | Dusk | Admin | Data A | Sertifikat kemarin | Periksa opsi I1 | I1 dikecualikan | Daftar kandidat |
| DSK-PBI18-016 | AC18.2 | P0 | Dusk | Admin | Data A | Sertifikat hari ini | Periksa opsi I1 | I1 tersedia | Daftar kandidat |
| DSK-PBI18-017 | AC18.2 | P0 | Dusk | Admin | Data A | Sertifikat besok | Periksa opsi I1 | I1 tersedia | Daftar kandidat |
| DSK-PBI18-018 | AC18.2 | P0 | Dusk | Admin | Data A | Keahlian berbeda | Coba pilih kandidat | Menurut proposal tidak boleh dipilih, catat bila hanya turun skor | Daftar kandidat |
| DSK-PBI18-019 | AC18.2 | P0 | Dusk | Admin | Data A | LAPANGAN luar wilayah | Ganti mode dan cek daftar | Menurut proposal tersaring, catat bila masih tersedia | Daftar kandidat |
| DSK-PBI18-020 | AC18.2 | P0 | Dusk | Admin | Data A | DESK luar wilayah | Periksa kandidat kompeten | Tetap dapat dipertimbangkan | Daftar kandidat |
| DSK-PBI18-021 | AC18.2 | P2 | PHPUnit | Admin | Data A | 0 tugas | Hitung skor cocok bidang dan wilayah | 100 poin | Daftar kandidat |
| DSK-PBI18-022 | AC18.2 | P2 | PHPUnit | Admin | Data A | 1 tugas | Hitung skor cocok penuh | 95 poin | Daftar kandidat |
| DSK-PBI18-023 | AC18.2 | P2 | PHPUnit | Admin | Data A | 2 tugas | Hitung skor cocok penuh | 95 poin | Daftar kandidat |
| DSK-PBI18-024 | AC18.2 | P2 | PHPUnit | Admin | Data A | 3 tugas | Hitung skor cocok penuh | 90 poin | Daftar kandidat |
| DSK-PBI18-025 | AC18.2 | P2 | PHPUnit | Admin | Data A | 4 tugas | Hitung skor cocok penuh | 90 poin | Daftar kandidat |
| DSK-PBI18-026 | AC18.2 | P2 | PHPUnit | Admin | Data A | 5 tugas | Hitung skor cocok penuh | 85 poin | Daftar kandidat |
| DSK-PBI18-027 | AC18.3 | P0 | Dusk | Admin | A siap | DESK besok | Kirim lalu periksa I1 | Satu tugas DITUGASKAN, verifikasi MENUNGGU dan PO INSPEKSI | Detail dan tugas |
| DSK-PBI18-028 | AC18.3 | P0 | Dusk | Admin | A siap | LAPANGAN override | Ubah mode dengan alasan lalu kirim | Mode dan alasan tercatat | Detail dan tugas |
| DSK-PBI18-029 | AC18.3 | P0 | Dusk | Admin | A siap | Alasan kosong saat override | Kirim form dengan Alasan kosong saat override | Penugasan gagal pada field terkait | Detail dan tugas |
| DSK-PBI18-030 | AC18.3 | P0 | Dusk | Admin | A siap | Jadwal kemarin | Kirim form dengan Jadwal kemarin | Penugasan gagal pada field terkait | Detail dan tugas |
| DSK-PBI18-031 | AC18.3 | P0 | Dusk | Admin | A siap | Jadwal kosong | Kirim form dengan Jadwal kosong | Penugasan gagal pada field terkait | Detail dan tugas |
| DSK-PBI18-032 | AC18.3 | P0 | Dusk | Admin | A siap | Inspector kosong | Kirim form dengan Inspector kosong | Penugasan gagal pada field terkait | Detail dan tugas |
| DSK-PBI18-033 | AC18.3 | P1 | PHPUnit | Admin | A siap | Mode kosong | Validasi Mode kosong | Galat atribut | Detail dan tugas |
| DSK-PBI18-034 | AC18.3 | P1 | PHPUnit | Admin | A siap | Mode lainnya | Validasi Mode lainnya | Galat atribut | Detail dan tugas |
| DSK-PBI18-035 | AC18.3 | P1 | PHPUnit | Admin | A siap | ID tidak ada | Validasi ID tidak ada | Galat atribut | Detail dan tugas |
| DSK-PBI18-036 | AC18.3 | P1 | PHPUnit | Admin | A siap | Alasan 256 karakter | Validasi Alasan 256 karakter | Galat atribut | Detail dan tugas |
| DSK-PBI18-037 | AC18.3 | P1 | PHPUnit | Admin | A siap | Override bukan boolean | Validasi Override bukan boolean | Galat atribut | Detail dan tugas |
| DSK-PBI18-038 | AC18.3 | P1 | PHPUnit | Admin | A siap | Jadwal bukan tanggal | Validasi Jadwal bukan tanggal | Galat atribut | Detail dan tugas |
| DSK-PBI18-039 | AC18.3 | P1 | PHPUnit | Admin | A siap | Alasan 255 karakter | Bekukan waktu lalu validasi | Diterima oleh request | Detail dan tugas |
| DSK-PBI18-040 | AC18.3 | P1 | PHPUnit | Admin | A siap | Jam tepat sekarang | Bekukan waktu lalu validasi | Diterima oleh request | Detail dan tugas |
| DSK-PBI18-041 | AC18.3 | P0 | Dusk | Admin | I1 bertugas 09.00 | 09.00 | Jadwalkan I1 pada hari yang sama jam 09.00 | Ditolak bentrok | Detail dan tugas |
| DSK-PBI18-042 | AC18.3 | P0 | Dusk | Admin | I1 bertugas 09.00 | 16.00 | Jadwalkan I1 pada hari yang sama jam 16.00 | Ditolak bentrok | Detail dan tugas |
| DSK-PBI18-043 | AC18.3 | P1 | Dusk | Admin | I1 bertugas besok saja | Besoknya | Pilih I1 pada tanggal berikut | Berhasil | Detail dan tugas |
| DSK-PBI18-044 | AC18.4 | P0 | Dusk | Admin | Tugas aktif, dokumen MENUNGGU | Tanpa alasan | Konfirmasi pembatalan | Tugas dan dokumen tertunda DIBATALKAN, cek jalur pemulihan PO | Status tugas |
| DSK-PBI18-045 | AC18.4 | P0 | Dusk | Admin | Tugas aktif, dokumen MENUNGGU | Alasan 255 karakter | Konfirmasi pembatalan | Tugas dan dokumen tertunda DIBATALKAN, cek jalur pemulihan PO | Status tugas |
| DSK-PBI18-046 | AC18.4 | P1 | PHPUnit | Admin | Tugas aktif, dokumen MENUNGGU | Alasan 256 karakter | Validasi pembatalan | Ditolak | Status tugas |
| DSK-PBI18-047 | AC18.4 | P0 | PHPUnit | Admin | Tugas aktif, dokumen MENUNGGU | SELESAI | Coba batalkan lagi | Perubahan ditolak | Status tugas |
| DSK-PBI18-048 | AC18.4 | P0 | PHPUnit | Admin | Tugas aktif, dokumen MENUNGGU | DIBATALKAN | Coba batalkan lagi | Perubahan ditolak | Status tugas |
| DSK-PBI18-049 | AC18.4 | P1 | PHPUnit | Admin | Tugas aktif, dokumen MENUNGGU | I2 tersedia | Alihkan melalui reassignInspection | Tugas dan verifikasi menunggu berpindah ke I2 | Status tugas |
| DSK-PBI18-050 | AC18.4 | P1 | PHPUnit | Admin | Tugas aktif, dokumen MENUNGGU | I2 bentrok | Alihkan melalui reassignInspection | Tidak berpindah | Status tugas |
| DSK-PBI18-051 | AC18.4 | P1 | Dusk | Admin | Tugas aktif, dokumen MENUNGGU | Ubah jadwal | Cari aksi dari detail | Terblokir sampai rute dan kontrol tersedia | Status tugas |
| DSK-PBI18-052 | AC18.4 | P1 | Dusk | Admin | Tugas aktif, dokumen MENUNGGU | Ganti Inspector | Cari aksi dari detail | Terblokir sampai rute dan kontrol tersedia | Status tugas |
| DSK-PBI18-053 | AC18.4 | P0 | Dusk | Inspector | Tugas aktif, dokumen MENUNGGU | Tugas I1 | Buka daftar I2 | Tugas tidak muncul | Status tugas |
| DSK-PBI18-054 | AC18.4 | P0 | Dusk | Buyer | Tugas aktif, dokumen MENUNGGU | Halaman Admin | Akses form tugaskan | Akses ditolak | Status tugas |

## Prompt implementasi mendatang

Baca AGENTS.md dan cocokkan ulang SYM-22 dengan SHA sasaran. Klarifikasi celah di atas bersama PM sebelum mengotomasi perilaku yang belum disepakati. Gunakan tests/Browser/Pbi18Test.php dan Pages/Pbi18Page untuk baris Dusk. Petakan tiga digit terakhir ke test_pbi18_NNN. Dahulukan P0, lanjutkan P1 lalu P2. Pada baris PHPUnit perluas tes pendukung yang ada bila belum mencakup variasinya. Cocokkan hasil UI dengan sumber data independen dan lampirkan bukti bernama ID kasus. Tandai baris yang belum memiliki prasyarat sebagai terblokir.
