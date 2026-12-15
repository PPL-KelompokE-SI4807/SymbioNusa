# PBI-01 · Registri Inspector

Mayhesa · Rencana, belum dijalankan · origin/staging ddabd60 · SYM-5

## Dasar dan jalur uji

Sumber bisnis di docs/design/Proposal_SymbioNusa_lengkap.md baris PBI-01. Kode AC di bawah adalah pengelompokan kerja lokal. Cocokkan routes/web.php dengan /admin/inspector serta berkas berikut. Semua nama pengujian mengacu pada tests/Feature kecuali bila ditulis lain.

InspectorProfileController, InspectorProfilePolicy, app/Services/Inspector/InspectorService.php, app/Http/Requests/Inspector/* dan InspectorRegistryTest.php. Blade inspectors/partials/form memakai #id_user, bidang_keahlian[], #wilayah_tugas, #no_sertifikat, #berlaku_sampai. Usulan @inspector-save, @certificate-open dan @deactivate-confirm.

**Data dasar** — I, J adalah Inspector. Kain dan Kayu aktif non-B3, Jawa Barat, INS-101, D+30, sertifikat sintetis PDF 120 KB. D adalah tanggal lokal Asia/Jakarta. N×A berarti teks A berulang N karakter. Setiap variasi memakai salinan data bersih.

1. Masuk Admin, buka registri dan tekan daftar Inspector (/daftarkan)
2. Pilih akun I, centang Kain, pilih Jawa Barat
3. Isi INS-101, tanggal D+30, pilih PDF lalu simpan
4. Cari INS-101, buka detail, cocokkan profil, akses sertifikat
5. Masuk sebagai I di sesi terpisah dan cek /profil-kompetensi

Untuk variasi field, jalankan urutan utama sampai form terkait, ganti satu nilai, lanjutkan aksi pada baris. Untuk penolakan periksa pesan di field atau validitas HTML, lalu pastikan jumlah dan isi rekaman tetap. Untuk sukses cocokkan identitas, angka dan status di detail atau daftar setelah refresh. Jika masukan tidak dapat diwakili kontrol browser, pisahkan bukti pembatasan UI dan uji server lewat PHPUnit. Verifikasi database, waktu terkontrol dan transaksi bersamaan selalu memakai pengujian pendamping. Simpan bukti dengan ID kasus, bersihkan sesi, berkas dan data sintetis setelah setiap kasus.

## Risiko dan keputusan

Pastikan batas ukuran efektif dari symbionusa.max_upload_size_mb dan konfigurasi PHP. Pisahkan status tampilan dari persistensi oleh DeactivateExpiredInspectorsCommand. Jangan merekam isi sertifikat riil.

## Peta cakupan

- Registrasi — 001
- Validasi id_user — 002 s.d. 006
- Validasi bidang_keahlian — 007 s.d. 012
- Validasi wilayah_tugas — 013 s.d. 015
- Validasi no_sertifikat — 016 s.d. 020
- Validasi berlaku_sampai — 021 s.d. 025
- Validasi sertifikat — 026 s.d. 033
- Daftar q — 034 s.d. 035
- Daftar keahlian — 036
- Daftar wilayah — 037
- Daftar status — 038
- Siklus profil — 039 s.d. 045
- Keluarkan alasan — 046 s.d. 050
- Profil sendiri — 051 s.d. 054
- Kedaluwarsa — 055
- Akses — 056 s.d. 059

## Kasus

| ID | AC | Prioritas | Layer | Aktor | Prasyarat | Data | Langkah | Ekspektasi | Bukti |
|---|---|---|---|---|---|---|---|---|---|
| DSK-PBI01-001 | Registrasi | P0 | Dusk | Admin | Akun I aktif belum terdaftar | Data dasar | Lakukan langkah 1–5 | Satu profil aktif atas I, PDF dapat dibaca pemilik | Tangkapan + detail setelah muat ulang |
| DSK-PBI01-002 | Validasi id_user | P1 | Dusk | Admin | Akun I aktif belum terdaftar | id_user = kosong | Kirim formulir utama dengan satu perubahan, cek id_user dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI01-003 | Validasi id_user | P1 | PHPUnit | Admin | Akun I aktif belum terdaftar | id_user = akun Seller | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI01-004 | Validasi id_user | P1 | PHPUnit | Admin | Akun I aktif belum terdaftar | id_user = I sudah terdaftar | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI01-005 | Validasi id_user | P1 | PHPUnit | Admin | Akun I aktif belum terdaftar | id_user = I nonaktif | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI01-006 | Validasi id_user | P1 | PHPUnit | Admin | Akun I aktif belum terdaftar | id_user = ID tidak ada | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI01-007 | Validasi bidang_keahlian | P1 | Dusk | Admin | Akun I aktif belum terdaftar | bidang_keahlian = Kain + Kayu | Kirim formulir utama dengan satu perubahan, cek bidang_keahlian dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI01-008 | Validasi bidang_keahlian | P1 | Dusk | Admin | Akun I aktif belum terdaftar | bidang_keahlian = tanpa pilihan | Kirim formulir utama dengan satu perubahan, cek bidang_keahlian dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI01-009 | Validasi bidang_keahlian | P1 | PHPUnit | Admin | Akun I aktif belum terdaftar | bidang_keahlian = Kain dua kali | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI01-010 | Validasi bidang_keahlian | P1 | PHPUnit | Admin | Akun I aktif belum terdaftar | bidang_keahlian = kategori arsip | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI01-011 | Validasi bidang_keahlian | P1 | PHPUnit | Admin | Akun I aktif belum terdaftar | bidang_keahlian = kategori B3 | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI01-012 | Validasi bidang_keahlian | P1 | PHPUnit | Admin | Akun I aktif belum terdaftar | bidang_keahlian = ID tidak ada | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI01-013 | Validasi wilayah_tugas | P1 | Dusk | Admin | Akun I aktif belum terdaftar | wilayah_tugas = Jawa Barat | Kirim formulir utama dengan satu perubahan, cek wilayah_tugas dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI01-014 | Validasi wilayah_tugas | P1 | Dusk | Admin | Akun I aktif belum terdaftar | wilayah_tugas = kosong | Kirim formulir utama dengan satu perubahan, cek wilayah_tugas dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI01-015 | Validasi wilayah_tugas | P1 | PHPUnit | Admin | Akun I aktif belum terdaftar | wilayah_tugas = provinsi tidak terdaftar | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI01-016 | Validasi no_sertifikat | P1 | Dusk | Admin | Akun I aktif belum terdaftar | no_sertifikat = 100×A | Kirim formulir utama dengan satu perubahan, cek no_sertifikat dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI01-017 | Validasi no_sertifikat | P1 | Dusk | Admin | Akun I aktif belum terdaftar | no_sertifikat = kosong | Kirim formulir utama dengan satu perubahan, cek no_sertifikat dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI01-018 | Validasi no_sertifikat | P1 | Dusk | Admin | Akun I aktif belum terdaftar | no_sertifikat = spasi | Kirim formulir utama dengan satu perubahan, cek no_sertifikat dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI01-019 | Validasi no_sertifikat | P1 | Dusk | Admin | Akun I aktif belum terdaftar | no_sertifikat = INS-102 milik J | Kirim formulir utama dengan satu perubahan, cek no_sertifikat dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI01-020 | Validasi no_sertifikat | P1 | PHPUnit | Admin | Akun I aktif belum terdaftar | no_sertifikat = 101×A | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI01-021 | Validasi berlaku_sampai | P1 | Dusk | Admin | Akun I aktif belum terdaftar | berlaku_sampai = D+1 | Kirim formulir utama dengan satu perubahan, cek berlaku_sampai dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI01-022 | Validasi berlaku_sampai | P1 | Dusk | Admin | Akun I aktif belum terdaftar | berlaku_sampai = D | Kirim formulir utama dengan satu perubahan, cek berlaku_sampai dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI01-023 | Validasi berlaku_sampai | P1 | Dusk | Admin | Akun I aktif belum terdaftar | berlaku_sampai = D−1 | Kirim formulir utama dengan satu perubahan, cek berlaku_sampai dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI01-024 | Validasi berlaku_sampai | P1 | Dusk | Admin | Akun I aktif belum terdaftar | berlaku_sampai = kosong | Kirim formulir utama dengan satu perubahan, cek berlaku_sampai dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI01-025 | Validasi berlaku_sampai | P1 | PHPUnit | Admin | Akun I aktif belum terdaftar | berlaku_sampai = 31 Februari | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI01-026 | Validasi sertifikat | P1 | Dusk | Admin | Akun I aktif belum terdaftar | sertifikat = JPG | Kirim formulir utama dengan satu perubahan, cek sertifikat dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI01-027 | Validasi sertifikat | P1 | Dusk | Admin | Akun I aktif belum terdaftar | sertifikat = JPEG | Kirim formulir utama dengan satu perubahan, cek sertifikat dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI01-028 | Validasi sertifikat | P1 | Dusk | Admin | Akun I aktif belum terdaftar | sertifikat = PNG | Kirim formulir utama dengan satu perubahan, cek sertifikat dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI01-029 | Validasi sertifikat | P1 | Dusk | Admin | Akun I aktif belum terdaftar | sertifikat = PDF 5120 KB | Kirim formulir utama dengan satu perubahan, cek sertifikat dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI01-030 | Validasi sertifikat | P1 | Dusk | Admin | Akun I aktif belum terdaftar | sertifikat = kosong | Kirim formulir utama dengan satu perubahan, cek sertifikat dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI01-031 | Validasi sertifikat | P1 | Dusk | Admin | Akun I aktif belum terdaftar | sertifikat = TXT | Kirim formulir utama dengan satu perubahan, cek sertifikat dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI01-032 | Validasi sertifikat | P1 | Dusk | Admin | Akun I aktif belum terdaftar | sertifikat = PDF 5121 KB | Kirim formulir utama dengan satu perubahan, cek sertifikat dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI01-033 | Validasi sertifikat | P1 | Dusk | Admin | Akun I aktif belum terdaftar | sertifikat = teks berakhiran .pdf | Kirim formulir utama dengan satu perubahan, cek sertifikat dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI01-034 | Daftar q | P2 | Dusk | Admin | I dan J berbeda wilayah, status dan keahlian | q = INS-101 | Buka daftar, terapkan filter, periksa baris, bersihkan filter | Hanya baris cocok lalu seluruh baris berizin kembali | Daftar sebelum dan sesudah |
| DSK-PBI01-035 | Daftar q | P2 | Dusk | Admin | I dan J berbeda wilayah, status dan keahlian | q = nama I | Buka daftar, terapkan filter, periksa baris, bersihkan filter | Hanya baris cocok lalu seluruh baris berizin kembali | Daftar sebelum dan sesudah |
| DSK-PBI01-036 | Daftar keahlian | P2 | Dusk | Admin | I dan J berbeda wilayah, status dan keahlian | keahlian = Kain | Buka daftar, terapkan filter, periksa baris, bersihkan filter | Hanya baris cocok lalu seluruh baris berizin kembali | Daftar sebelum dan sesudah |
| DSK-PBI01-037 | Daftar wilayah | P2 | Dusk | Admin | I dan J berbeda wilayah, status dan keahlian | wilayah = Jawa Barat | Buka daftar, terapkan filter, periksa baris, bersihkan filter | Hanya baris cocok lalu seluruh baris berizin kembali | Daftar sebelum dan sesudah |
| DSK-PBI01-038 | Daftar status | P2 | Dusk | Admin | I dan J berbeda wilayah, status dan keahlian | status = Aktif | Buka daftar, terapkan filter, periksa baris, bersihkan filter | Hanya baris cocok lalu seluruh baris berizin kembali | Daftar sebelum dan sesudah |
| DSK-PBI01-039 | Siklus profil | P1 | Dusk | Admin | Profil I dan J ada | I | Ubah wilayah dan keahlian menjadi Bali dan Kayu, simpan | Profil I berubah, nomor dan PDF tetap | Tangkapan + detail setelah muat ulang |
| DSK-PBI01-040 | Siklus profil | P1 | Dusk | Admin | Profil I dan J ada | I | Edit nomor menjadi milik J | Ditolak, nomor lama tetap | Tangkapan + detail setelah muat ulang |
| DSK-PBI01-041 | Siklus profil | P1 | Dusk | Admin | Profil I dan J ada | D−1 | Perpanjang hingga D+365 tanpa berkas pengganti | Aktif lagi dan berkas lama tetap | Tangkapan + detail setelah muat ulang |
| DSK-PBI01-042 | Siklus profil | P1 | Dusk | Admin | Profil I dan J ada | D−1 | Perpanjang sampai D | Tanggal ditolak, tetap kedaluwarsa | Tangkapan + detail setelah muat ulang |
| DSK-PBI01-043 | Siklus profil | P1 | Dusk | Admin | Profil I dan J ada | D−1 | Perpanjang dengan PDF baru dan nomor unik | Nomor baru dan berkas pengganti tersedia | Tangkapan + detail setelah muat ulang |
| DSK-PBI01-044 | Siklus profil | P1 | Dusk | Admin | Profil I dan J ada | Aktif | Keluarkan dengan alasan Pindah wilayah | Profil tetap ada, tidak lagi tersedia untuk penugasan | Tangkapan + detail setelah muat ulang |
| DSK-PBI01-045 | Siklus profil | P1 | Dusk | Admin | Profil I dan J ada | Aktif | Buka lalu batalkan dialog keluar | Status tetap aktif | Tangkapan + detail setelah muat ulang |
| DSK-PBI01-046 | Keluarkan alasan | P1 | Dusk | Admin | I terdaftar aktif | alasan = 10×A | Konfirmasi keluarkan dengan satu perubahan, cek alasan dan muat ulang | Nonaktif tanpa penghapusan | Hasil aksi + nilai tersimpan |
| DSK-PBI01-047 | Keluarkan alasan | P1 | Dusk | Admin | I terdaftar aktif | alasan = 500×A | Konfirmasi keluarkan dengan satu perubahan, cek alasan dan muat ulang | Nonaktif tanpa penghapusan | Hasil aksi + nilai tersimpan |
| DSK-PBI01-048 | Keluarkan alasan | P1 | Dusk | Admin | I terdaftar aktif | alasan = 9×A | Konfirmasi keluarkan dengan satu perubahan, cek alasan dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI01-049 | Keluarkan alasan | P1 | Dusk | Admin | I terdaftar aktif | alasan = kosong | Konfirmasi keluarkan dengan satu perubahan, cek alasan dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI01-050 | Keluarkan alasan | P1 | PHPUnit | Admin | I terdaftar aktif | alasan = 501×A | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI01-051 | Profil sendiri | P1 | Dusk | Inspector | I dan J terpisah | Tanpa profil | Buka profil kompetensi | Keadaan kosong tanpa data J | Tangkapan + detail setelah muat ulang |
| DSK-PBI01-052 | Profil sendiri | P1 | Dusk | Inspector | I dan J terpisah | Ada profil | Unggah PNG baru melalui profil kompetensi | Berkas berubah tanpa akses edit metadata | Tangkapan + detail setelah muat ulang |
| DSK-PBI01-053 | Profil sendiri | P1 | Dusk | Inspector | I dan J terpisah | Ada profil | Buka sertifikat J dari sesi I | Akses ditolak tanpa isi berkas | Tangkapan + detail setelah muat ulang |
| DSK-PBI01-054 | Profil sendiri | P1 | Dusk | Inspector | I dan J terpisah | Ada profil | Kirim unggahan tanpa file | Validasi wajib tanpa perubahan | Tangkapan + detail setelah muat ulang |
| DSK-PBI01-055 | Kedaluwarsa | P0 | PHPUnit | Sistem | Dua profil aktif | D−1 dan D+1 | Panggil perintah terjadwal dua kali, cek kandidat penugasan | Hanya yang lewat dinonaktifkan dan dikeluarkan dari kandidat | Respons + selisih basis data |
| DSK-PBI01-056 | Akses | P0 | Dusk | Tamu | ID sah, sesi sesuai aktor | /admin/inspector | Buka langsung, periksa tujuan dan isi | Diarahkan ke login tanpa data | Tujuan akhir dan halaman penolakan |
| DSK-PBI01-057 | Akses | P0 | Dusk | Buyer | ID sah, sesi sesuai aktor | /admin/inspector | Buka langsung, periksa tujuan dan isi | Akses ditolak tanpa detail atau tombol mutasi | Tujuan akhir dan halaman penolakan |
| DSK-PBI01-058 | Akses | P0 | Dusk | Seller | ID sah, sesi sesuai aktor | /admin/inspector | Buka langsung, periksa tujuan dan isi | Akses ditolak tanpa detail atau tombol mutasi | Tujuan akhir dan halaman penolakan |
| DSK-PBI01-059 | Akses | P0 | Dusk | Inspector | ID sah, sesi sesuai aktor | /admin/inspector | Buka langsung, periksa tujuan dan isi | Akses ditolak tanpa detail atau tombol mutasi | Tujuan akhir dan halaman penolakan |

## Arahan implementasi untuk Mayhesa

> Baca AGENTS.md dan ulangi pemeriksaan sumber PBI-01 pada SHA yang akan diuji. Siapkan tests/Browser/PBI01/PBI01Test.php dan Pages/PBI01Page.php sebagai usulan. Gunakan test_pbi01_NNN sesuai nomor kasus. Dahulukan P0 lalu P1, perluas P2 setelah stabil. Kaitkan tiap hasil dengan ID dan bukti, gunakan akun terpisah dan tunggu perubahan DOM yang spesifik. Jangan membuat ulang pengujian server yang sudah memadai. Catat ketidaksesuaian untuk PM sebelum menetapkan ekspektasi baru.
