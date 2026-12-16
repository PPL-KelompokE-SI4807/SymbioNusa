# PBI-02 · Kategori dan toleransi

Mayhesa · Rencana, belum dijalankan · origin/staging ddabd60 · SYM-6

## Dasar dan jalur uji

Sumber bisnis di docs/design/Proposal_SymbioNusa_lengkap.md baris PBI-02. Kode AC di bawah adalah pengelompokan kerja lokal. Cocokkan routes/web.php dengan /admin/kategori serta berkas berikut. Semua nama pengujian mengacu pada tests/Feature kecuali bila ditulis lain.

CategoryController memakai app/Services/CategoryService.php. Rujuk CategoryPolicy, StoreCategoryRequest, UpdateCategoryRequest dan CategoryManagementTest.php. Blade categories/partials/form, kontrol #spec_schema_json, #is_b3_prohibited, #wajib_sertifikat_lab. Usulan @category-save dan @category-archive-confirm.

**Data dasar** — Kain, induk kosong, susut 5%, air 20%, toleransi air 2 poin, RENDAH, non-B3 tanpa sertifikat lab. Templat [{"nama":"Ukuran","tipe":"number","satuan":"cm","wajib":true}]. D adalah tanggal lokal Asia/Jakarta. N×A berarti teks A berulang N karakter. Setiap variasi memakai salinan data bersih.

1. Masuk Admin, buka daftar lalu /create
2. Isi nama dan induk, masukkan tiga batas, pilih risiko, atur kedua centang
3. Isi #spec_schema_json, simpan lalu cari Kain
4. Buka detail dan bandingkan setiap nilai, buka edit dan periksa pemuatan ulang

Untuk variasi field, jalankan urutan utama sampai form terkait, ganti satu nilai, lanjutkan aksi pada baris. Untuk penolakan periksa pesan di field atau validitas HTML, lalu pastikan jumlah dan isi rekaman tetap. Untuk sukses cocokkan identitas, angka dan status di detail atau daftar setelah refresh. Jika masukan tidak dapat diwakili kontrol browser, pisahkan bukti pembatasan UI dan uji server lewat PHPUnit. Verifikasi database, waktu terkontrol dan transaksi bersamaan selalu memakai pengujian pendamping. Simpan bukti dengan ID kasus, bersihkan sesi, berkas dan data sintetis setelah setiap kasus.

## Risiko dan keputusan

Nama hanya required/string/max:100 pada request. Jangan asumsikan unik. JSON rusak berisiko diabaikan saat decoding tanpa validasi langsung terhadap spec_schema_json. Catat sebagai temuan bila bisa tersimpan tanpa pemberitahuan. Konfirmasi kebijakan siklus bertingkat sebelum otomatisasi.

## Peta cakupan

- Hierarki — 001 s.d. 002
- Validasi nama — 003 s.d. 006
- Validasi categories_id_categories — 007 s.d. 009
- Validasi toleransi_susut_persen — 010 s.d. 017
- Validasi kadar_air_maks_persen — 018 s.d. 025
- Validasi toleransi_kadar_air_poin — 026 s.d. 033
- Validasi tingkat_risiko — 034 s.d. 037
- Validasi spec_schema_json — 038 s.d. 047
- JSON — 048
- Daftar q — 049
- Daftar status — 050
- Daftar tingkat_risiko — 051
- Perubahan — 052 s.d. 060
- Akses — 061 s.d. 064

## Kasus

| ID | AC | Prioritas | Layer | Aktor | Prasyarat | Data | Langkah | Ekspektasi | Bukti |
|---|---|---|---|---|---|---|---|---|---|
| DSK-PBI02-001 | Hierarki | P0 | Dusk | Admin | Form baru, nama tersedia | Kain | Ikuti 1–4 | Induk kosong, toleransi 5/20/2, satu parameter wajib | Tangkapan + detail setelah muat ulang |
| DSK-PBI02-002 | Hierarki | P1 | Dusk | Admin | Kain aktif | Katun di bawah Kain | Pilih induk Kain dan simpan Katun | Katun terkait Kain dalam hierarki | Tangkapan + detail setelah muat ulang |
| DSK-PBI02-003 | Validasi nama | P1 | Dusk | Admin | Form baru, nama tersedia | nama = 100×A | Kirim formulir utama dengan satu perubahan, cek nama dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI02-004 | Validasi nama | P1 | Dusk | Admin | Form baru, nama tersedia | nama = kosong | Kirim formulir utama dengan satu perubahan, cek nama dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI02-005 | Validasi nama | P1 | Dusk | Admin | Form baru, nama tersedia | nama = spasi | Kirim formulir utama dengan satu perubahan, cek nama dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI02-006 | Validasi nama | P1 | PHPUnit | Admin | Form baru, nama tersedia | nama = 101×A | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI02-007 | Validasi categories_id_categories | P1 | Dusk | Admin | Form baru, nama tersedia | categories_id_categories = tanpa induk | Kirim formulir utama dengan satu perubahan, cek categories_id_categories dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI02-008 | Validasi categories_id_categories | P1 | PHPUnit | Admin | Form baru, nama tersedia | categories_id_categories = ID tidak ada | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI02-009 | Validasi categories_id_categories | P1 | PHPUnit | Admin | Form baru, nama tersedia | categories_id_categories = bukan integer | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI02-010 | Validasi toleransi_susut_persen | P1 | Dusk | Admin | Form baru, nama tersedia | toleransi_susut_persen = 0 | Kirim formulir utama dengan satu perubahan, cek toleransi_susut_persen dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI02-011 | Validasi toleransi_susut_persen | P1 | Dusk | Admin | Form baru, nama tersedia | toleransi_susut_persen = 0.01 | Kirim formulir utama dengan satu perubahan, cek toleransi_susut_persen dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI02-012 | Validasi toleransi_susut_persen | P1 | Dusk | Admin | Form baru, nama tersedia | toleransi_susut_persen = 99.99 | Kirim formulir utama dengan satu perubahan, cek toleransi_susut_persen dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI02-013 | Validasi toleransi_susut_persen | P1 | Dusk | Admin | Form baru, nama tersedia | toleransi_susut_persen = 100 | Kirim formulir utama dengan satu perubahan, cek toleransi_susut_persen dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI02-014 | Validasi toleransi_susut_persen | P1 | Dusk | Admin | Form baru, nama tersedia | toleransi_susut_persen = -0.01 | Kirim formulir utama dengan satu perubahan, cek toleransi_susut_persen dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI02-015 | Validasi toleransi_susut_persen | P1 | Dusk | Admin | Form baru, nama tersedia | toleransi_susut_persen = 100.01 | Kirim formulir utama dengan satu perubahan, cek toleransi_susut_persen dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI02-016 | Validasi toleransi_susut_persen | P1 | Dusk | Admin | Form baru, nama tersedia | toleransi_susut_persen = kosong | Kirim formulir utama dengan satu perubahan, cek toleransi_susut_persen dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI02-017 | Validasi toleransi_susut_persen | P1 | PHPUnit | Admin | Form baru, nama tersedia | toleransi_susut_persen = abc | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI02-018 | Validasi kadar_air_maks_persen | P1 | Dusk | Admin | Form baru, nama tersedia | kadar_air_maks_persen = 0 | Kirim formulir utama dengan satu perubahan, cek kadar_air_maks_persen dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI02-019 | Validasi kadar_air_maks_persen | P1 | Dusk | Admin | Form baru, nama tersedia | kadar_air_maks_persen = 0.01 | Kirim formulir utama dengan satu perubahan, cek kadar_air_maks_persen dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI02-020 | Validasi kadar_air_maks_persen | P1 | Dusk | Admin | Form baru, nama tersedia | kadar_air_maks_persen = 99.99 | Kirim formulir utama dengan satu perubahan, cek kadar_air_maks_persen dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI02-021 | Validasi kadar_air_maks_persen | P1 | Dusk | Admin | Form baru, nama tersedia | kadar_air_maks_persen = 100 | Kirim formulir utama dengan satu perubahan, cek kadar_air_maks_persen dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI02-022 | Validasi kadar_air_maks_persen | P1 | Dusk | Admin | Form baru, nama tersedia | kadar_air_maks_persen = kosong | Kirim formulir utama dengan satu perubahan, cek kadar_air_maks_persen dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI02-023 | Validasi kadar_air_maks_persen | P1 | Dusk | Admin | Form baru, nama tersedia | kadar_air_maks_persen = -0.01 | Kirim formulir utama dengan satu perubahan, cek kadar_air_maks_persen dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI02-024 | Validasi kadar_air_maks_persen | P1 | Dusk | Admin | Form baru, nama tersedia | kadar_air_maks_persen = 100.01 | Kirim formulir utama dengan satu perubahan, cek kadar_air_maks_persen dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI02-025 | Validasi kadar_air_maks_persen | P1 | PHPUnit | Admin | Form baru, nama tersedia | kadar_air_maks_persen = abc | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI02-026 | Validasi toleransi_kadar_air_poin | P1 | Dusk | Admin | Form baru, nama tersedia | toleransi_kadar_air_poin = 0 | Kirim formulir utama dengan satu perubahan, cek toleransi_kadar_air_poin dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI02-027 | Validasi toleransi_kadar_air_poin | P1 | Dusk | Admin | Form baru, nama tersedia | toleransi_kadar_air_poin = 0.01 | Kirim formulir utama dengan satu perubahan, cek toleransi_kadar_air_poin dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI02-028 | Validasi toleransi_kadar_air_poin | P1 | Dusk | Admin | Form baru, nama tersedia | toleransi_kadar_air_poin = 99.99 | Kirim formulir utama dengan satu perubahan, cek toleransi_kadar_air_poin dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI02-029 | Validasi toleransi_kadar_air_poin | P1 | Dusk | Admin | Form baru, nama tersedia | toleransi_kadar_air_poin = 100 | Kirim formulir utama dengan satu perubahan, cek toleransi_kadar_air_poin dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI02-030 | Validasi toleransi_kadar_air_poin | P1 | Dusk | Admin | Form baru, nama tersedia | toleransi_kadar_air_poin = kosong | Kirim formulir utama dengan satu perubahan, cek toleransi_kadar_air_poin dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI02-031 | Validasi toleransi_kadar_air_poin | P1 | Dusk | Admin | Form baru, nama tersedia | toleransi_kadar_air_poin = -0.01 | Kirim formulir utama dengan satu perubahan, cek toleransi_kadar_air_poin dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI02-032 | Validasi toleransi_kadar_air_poin | P1 | Dusk | Admin | Form baru, nama tersedia | toleransi_kadar_air_poin = 100.01 | Kirim formulir utama dengan satu perubahan, cek toleransi_kadar_air_poin dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI02-033 | Validasi toleransi_kadar_air_poin | P1 | PHPUnit | Admin | Form baru, nama tersedia | toleransi_kadar_air_poin = abc | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI02-034 | Validasi tingkat_risiko | P1 | Dusk | Admin | Form baru, nama tersedia | tingkat_risiko = RENDAH | Kirim formulir utama dengan satu perubahan, cek tingkat_risiko dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI02-035 | Validasi tingkat_risiko | P1 | Dusk | Admin | Form baru, nama tersedia | tingkat_risiko = TINGGI | Kirim formulir utama dengan satu perubahan, cek tingkat_risiko dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI02-036 | Validasi tingkat_risiko | P1 | PHPUnit | Admin | Form baru, nama tersedia | tingkat_risiko = kosong | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI02-037 | Validasi tingkat_risiko | P1 | PHPUnit | Admin | Form baru, nama tersedia | tingkat_risiko = SEDANG | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI02-038 | Validasi spec_schema_json | P1 | Dusk | Admin | Form baru, nama tersedia | spec_schema_json = kosong | Kirim formulir utama dengan satu perubahan, cek spec_schema_json dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI02-039 | Validasi spec_schema_json | P1 | Dusk | Admin | Form baru, nama tersedia | spec_schema_json = dua parameter | Kirim formulir utama dengan satu perubahan, cek spec_schema_json dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI02-040 | Validasi spec_schema_json | P1 | Dusk | Admin | Form baru, nama tersedia | spec_schema_json = wajib=false | Kirim formulir utama dengan satu perubahan, cek spec_schema_json dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI02-041 | Validasi spec_schema_json | P1 | Dusk | Admin | Form baru, nama tersedia | spec_schema_json = tanpa satuan | Kirim formulir utama dengan satu perubahan, cek spec_schema_json dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI02-042 | Validasi spec_schema_json | P1 | Dusk | Admin | Form baru, nama tersedia | spec_schema_json = parameter tanpa nama | Kirim formulir utama dengan satu perubahan, cek spec_schema_json dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI02-043 | Validasi spec_schema_json | P1 | Dusk | Admin | Form baru, nama tersedia | spec_schema_json = nama 101×A | Kirim formulir utama dengan satu perubahan, cek spec_schema_json dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI02-044 | Validasi spec_schema_json | P1 | Dusk | Admin | Form baru, nama tersedia | spec_schema_json = parameter tanpa tipe | Kirim formulir utama dengan satu perubahan, cek spec_schema_json dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI02-045 | Validasi spec_schema_json | P1 | Dusk | Admin | Form baru, nama tersedia | spec_schema_json = tipe 51×A | Kirim formulir utama dengan satu perubahan, cek spec_schema_json dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI02-046 | Validasi spec_schema_json | P1 | Dusk | Admin | Form baru, nama tersedia | spec_schema_json = satuan 51×A | Kirim formulir utama dengan satu perubahan, cek spec_schema_json dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI02-047 | Validasi spec_schema_json | P1 | Dusk | Admin | Form baru, nama tersedia | spec_schema_json = wajib=2 | Kirim formulir utama dengan satu perubahan, cek spec_schema_json dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI02-048 | JSON | P1 | Dusk | Admin | Form baru, nama tersedia | {rusak | Simpan lalu cek nilai pada edit | Target usulan penolakan eksplisit, tandai deviasi bila hilang diam-diam | Tangkapan + detail setelah muat ulang |
| DSK-PBI02-049 | Daftar q | P2 | Dusk | Admin | Kategori berbeda risiko dan status | q = Kain | Buka daftar, terapkan filter, periksa baris, bersihkan filter | Hanya baris cocok lalu seluruh baris berizin kembali | Daftar sebelum dan sesudah |
| DSK-PBI02-050 | Daftar status | P2 | Dusk | Admin | Kategori berbeda risiko dan status | status = ARSIP | Buka daftar, terapkan filter, periksa baris, bersihkan filter | Hanya baris cocok lalu seluruh baris berizin kembali | Daftar sebelum dan sesudah |
| DSK-PBI02-051 | Daftar tingkat_risiko | P2 | Dusk | Admin | Kategori berbeda risiko dan status | tingkat_risiko = TINGGI | Buka daftar, terapkan filter, periksa baris, bersihkan filter | Hanya baris cocok lalu seluruh baris berizin kembali | Daftar sebelum dan sesudah |
| DSK-PBI02-052 | Perubahan | P0 | PHPUnit | Admin | Kain tersedia sesuai kondisi | ID sendiri | Pilih diri sebagai induk melalui request update | Relasi ditolak | Respons + selisih basis data |
| DSK-PBI02-053 | Perubahan | P0 | Dusk | Admin | Kain tersedia sesuai kondisi | Sertifikat lab | Centang wajib lab, simpan dan buka edit | Tetap tercentang | Tangkapan + detail setelah muat ulang |
| DSK-PBI02-054 | Perubahan | P0 | Dusk | Admin | Kain tersedia sesuai kondisi | B3 | Centang B3 dan simpan lalu cek pilihan Seller pada listing baru | Kategori tidak dapat digunakan | Tangkapan + detail setelah muat ulang |
| DSK-PBI02-055 | Perubahan | P0 | Dusk | Admin | Kain tersedia sesuai kondisi | Kain arsip | Pulihkan dan filter aktif | Kain kembali tersedia | Tangkapan + detail setelah muat ulang |
| DSK-PBI02-056 | Perubahan | P0 | Dusk | Admin | Kain tersedia sesuai kondisi | Anak aktif | Arsipkan induk | Ditolak, induk tetap aktif | Tangkapan + detail setelah muat ulang |
| DSK-PBI02-057 | Perubahan | P0 | Dusk | Admin | Kain tersedia sesuai kondisi | Listing aktif | Arsipkan kategori | Ditolak, kategori tetap aktif | Tangkapan + detail setelah muat ulang |
| DSK-PBI02-058 | Perubahan | P0 | Dusk | Admin | Kain tersedia sesuai kondisi | Tanpa dependensi | Arsipkan lalu filter arsip | Kategori diarsipkan tanpa dihapus | Tangkapan + detail setelah muat ulang |
| DSK-PBI02-059 | Perubahan | P0 | Dusk | Admin | Kain tersedia sesuai kondisi | PO lama 5% | Ubah susut 7%, buat PO baru, bandingkan | PO lama 5%, baru 7% | Tangkapan + detail setelah muat ulang |
| DSK-PBI02-060 | Perubahan | P0 | Dusk | Admin | Kain tersedia sesuai kondisi | Nilai susut 101 | Edit lalu simpan | Validasi, nilai semula tetap | Tangkapan + detail setelah muat ulang |
| DSK-PBI02-061 | Akses | P0 | Dusk | Tamu | ID sah, sesi sesuai aktor | /admin/kategori | Buka langsung, periksa tujuan dan isi | Diarahkan ke login tanpa data | Tujuan akhir dan halaman penolakan |
| DSK-PBI02-062 | Akses | P0 | Dusk | Buyer | ID sah, sesi sesuai aktor | /admin/kategori | Buka langsung, periksa tujuan dan isi | Akses ditolak tanpa detail atau tombol mutasi | Tujuan akhir dan halaman penolakan |
| DSK-PBI02-063 | Akses | P0 | Dusk | Seller | ID sah, sesi sesuai aktor | /admin/kategori | Buka langsung, periksa tujuan dan isi | Akses ditolak tanpa detail atau tombol mutasi | Tujuan akhir dan halaman penolakan |
| DSK-PBI02-064 | Akses | P0 | Dusk | Inspector | ID sah, sesi sesuai aktor | /admin/kategori | Buka langsung, periksa tujuan dan isi | Akses ditolak tanpa detail atau tombol mutasi | Tujuan akhir dan halaman penolakan |

## Arahan implementasi untuk Mayhesa

> Baca AGENTS.md dan ulangi pemeriksaan sumber PBI-02 pada SHA yang akan diuji. Siapkan tests/Browser/PBI02/PBI02Test.php dan Pages/PBI02Page.php sebagai usulan. Gunakan test_pbi02_NNN sesuai nomor kasus. Dahulukan P0 lalu P1, perluas P2 setelah stabil. Kaitkan tiap hasil dengan ID dan bukti, gunakan akun terpisah dan tunggu perubahan DOM yang spesifik. Jangan membuat ulang pengujian server yang sudah memadai. Catat ketidaksesuaian untuk PM sebelum menetapkan ekspektasi baru.
