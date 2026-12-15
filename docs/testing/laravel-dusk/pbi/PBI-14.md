# PBI-14 · Kebutuhan bahan baku sekunder

Zacky · SYM-18 · Direncanakan. Seluruh kasus belum dijalankan.

## Dasar penilaian

Acuan bisnis dari baris PBI-14 pada docs/design/Proposal_SymbioNusa_lengkap.md dan docs/DDL ERD SymbioNusa.sql. Nomor AC lokal menguraikan tujuan uji. Audit statis origin/staging ddabd60.

routes/web.php → DemandRequestController → StoreDemandRequestRequest dan UpdateDemandRequestRequest → DemandPolicy → app/Services/Demand/DemandService.php → demand_requests. Bandingkan tests/Feature/DemandRequestTest.php untuk CRUD, KPI, B3, isolasi dan kedaluwarsa.

- **AC14.1** Publikasi dan draf
- **AC14.2** Batas formulir
- **AC14.3** Penelusuran dan otorisasi
- **AC14.4** Penutupan otomatis

## Prosedur bersama dan data dasar

1. Masuk sebagai Buyer B1 perusahaan Bandung terverifikasi. Buka /buyer/kebutuhan, catat KPI lalu pilih tambah.
2. Pilih kategori aktif K non-B3, tunggu spesifikasi, isi parameter wajib warna dengan biru. Isi volume 100 kg, harga maksimum 2000, frekuensi SEKALI dan tanggal besok WIB.
3. Pilih simpan draf atau publikasi. Temukan baris berdasarkan kategori dan volume. Buka ubah untuk mencocokkan data.
4. Masuk dengan Seller S1 di sesi lain. Buka /seller/papan-kebutuhan, atur penyaring, terapkan dan buka detail. Bandingkan dengan kebutuhan kontrol K2 volume 120 di Bogor.

Setiap baris dimulai dari salinan data dasar baru. Gunakan hanya langkah yang relevan hingga titik variasi, ganti satu nilai sesuai kolom Data, lalu lakukan langkah pada baris. Setelah aksi, tunggu indikator hasil, muat ulang, lalu cocokkan ID, jumlah dan status. Penolakan harus mempertahankan data awal. Sesudah bukti disimpan, tutup sesi dan pulihkan fixture khusus pengujian termasuk berkas. Gunakan PHPUnit untuk nilai yang tidak dapat dikirim melalui kontrol normal.

## Kontrol dan risiko

resources/views/demand/{buyer,seller}/ memakai name categories_id_categories, volume_kg, harga_maks, frekuensi, berlaku_sampai, action, category, wilayah, vol_min, vol_max. Usulkan @demand-row-{id}, @demand-save-draft, @demand-publish dan @demand-spec-{nama}.

Tutup manual memetakan ke KEDALUWARSA. Pemicu otomatis TERPENUHI perlu konfirmasi sebelum diuji. Periksa efek penyaring pada KPI seluruh perusahaan. Form Request memeriksa B3, pilihan UI juga menyaring aktif. Jangan samakan validasi HTML dan server.

## Matriks kasus

| ID | AC | Prioritas | Layer | Aktor | Prasyarat | Data | Langkah | Ekspektasi | Bukti |
|---|---|---|---|---|---|---|---|---|---|
| DSK-PBI14-001 | AC14.1 | P0 | Dusk | Buyer | B1 valid | SEKALI | Pilih frekuensi lalu terbitkan | TERBUKA, frekuensi SEKALI tersimpan dan terlihat di papan | Form dan baris |
| DSK-PBI14-002 | AC14.1 | P0 | Dusk | Buyer | B1 valid | MINGGUAN | Pilih frekuensi lalu terbitkan | TERBUKA, frekuensi MINGGUAN tersimpan dan terlihat di papan | Form dan baris |
| DSK-PBI14-003 | AC14.1 | P0 | Dusk | Buyer | B1 valid | BULANAN | Pilih frekuensi lalu terbitkan | TERBUKA, frekuensi BULANAN tersimpan dan terlihat di papan | Form dan baris |
| DSK-PBI14-004 | AC14.1 | P0 | Dusk | Buyer | B1 valid | Draf tanpa warna | Pilih simpan draf lalu cek papan S1 | DRAF privat | Form dan baris |
| DSK-PBI14-005 | AC14.1 | P0 | Dusk | Buyer | B1 valid | Draf lengkap | Buka ubah, pilih terbitkan | ID tetap dan status TERBUKA | Form dan baris |
| DSK-PBI14-006 | AC14.1 | P0 | Dusk | Buyer | B1 valid | Volume 105 | Ubah kebutuhan terbuka lalu simpan | Volume baru di detail Seller | Form dan baris |
| DSK-PBI14-007 | AC14.1 | P0 | Dusk | Buyer | B1 valid | Draf saja | Konfirmasi hapus | Baris hilang dan KPI draf turun satu | Form dan baris |
| DSK-PBI14-008 | AC14.1 | P0 | Dusk | Buyer | B1 valid | TERBUKA | Konfirmasi tutup | KEDALUWARSA, hilang dari papan | Form dan baris |
| DSK-PBI14-009 | AC14.1 | P0 | Dusk | Buyer | B1 valid | TERBUKA | Periksa opsi hapus | Tidak tersedia | Form dan baris |
| DSK-PBI14-010 | AC14.1 | P0 | Dusk | Buyer | B1 valid | B3 | Buka pilihan kategori | Tidak ada pada pilihan | Form dan baris |
| DSK-PBI14-011 | AC14.1 | P0 | Dusk | Buyer | B1 valid | Kategori nonaktif | Buka pilihan kategori | Tidak ada pada pilihan | Form dan baris |
| DSK-PBI14-012 | AC14.2 | P1 | Dusk | Buyer | Form tambah | Kategori kosong | Terbitkan dengan Kategori kosong | Field terkait ditandai dan tidak terbit | Pesan dan nilai |
| DSK-PBI14-013 | AC14.2 | P1 | Dusk | Buyer | Form tambah | Volume kosong | Terbitkan dengan Volume kosong | Field terkait ditandai dan tidak terbit | Pesan dan nilai |
| DSK-PBI14-014 | AC14.2 | P1 | Dusk | Buyer | Form tambah | Frekuensi kosong | Terbitkan dengan Frekuensi kosong | Field terkait ditandai dan tidak terbit | Pesan dan nilai |
| DSK-PBI14-015 | AC14.2 | P1 | Dusk | Buyer | Form tambah | Warna kosong | Terbitkan dengan Warna kosong | Field terkait ditandai dan tidak terbit | Pesan dan nilai |
| DSK-PBI14-016 | AC14.2 | P1 | Dusk | Buyer | Form tambah | Warna spasi | Terbitkan dengan Warna spasi | Field terkait ditandai dan tidak terbit | Pesan dan nilai |
| DSK-PBI14-017 | AC14.2 | P1 | Dusk | Buyer | Form tambah | Volume 0 | Kirim variasi Volume 0 | Tidak tersimpan, galat pada nilai tersebut | Pesan dan nilai |
| DSK-PBI14-018 | AC14.2 | P1 | Dusk | Buyer | Form tambah | Volume -1 | Kirim variasi Volume -1 | Tidak tersimpan, galat pada nilai tersebut | Pesan dan nilai |
| DSK-PBI14-019 | AC14.2 | P1 | Dusk | Buyer | Form tambah | Harga -1 | Kirim variasi Harga -1 | Tidak tersimpan, galat pada nilai tersebut | Pesan dan nilai |
| DSK-PBI14-020 | AC14.2 | P1 | Dusk | Buyer | Form tambah | Tanggal kemarin | Kirim variasi Tanggal kemarin | Tidak tersimpan, galat pada nilai tersebut | Pesan dan nilai |
| DSK-PBI14-021 | AC14.2 | P1 | PHPUnit | Buyer | Form tambah | Volume 0,01 | Terbitkan dengan Volume 0,01 | Diterima oleh aturan server | Pesan dan nilai |
| DSK-PBI14-022 | AC14.2 | P1 | PHPUnit | Buyer | Form tambah | Volume 0,02 | Terbitkan dengan Volume 0,02 | Diterima oleh aturan server | Pesan dan nilai |
| DSK-PBI14-023 | AC14.2 | P1 | PHPUnit | Buyer | Form tambah | Harga 0 | Terbitkan dengan Harga 0 | Diterima oleh aturan server | Pesan dan nilai |
| DSK-PBI14-024 | AC14.2 | P1 | PHPUnit | Buyer | Form tambah | Harga kosong | Terbitkan dengan Harga kosong | Diterima oleh aturan server | Pesan dan nilai |
| DSK-PBI14-025 | AC14.2 | P1 | PHPUnit | Buyer | Form tambah | Tanggal hari ini | Terbitkan dengan Tanggal hari ini | Diterima oleh aturan server | Pesan dan nilai |
| DSK-PBI14-026 | AC14.2 | P1 | PHPUnit | Buyer | Form tambah | Tanggal kosong | Terbitkan dengan Tanggal kosong | Diterima oleh aturan server | Pesan dan nilai |
| DSK-PBI14-027 | AC14.2 | P1 | PHPUnit | Buyer | Form tambah | Kategori B3 | Validasi permintaan dengan Kategori B3 | Galat pada atribut terkait | Pesan dan nilai |
| DSK-PBI14-028 | AC14.2 | P1 | PHPUnit | Buyer | Form tambah | Kategori tanpa ID sah | Validasi permintaan dengan Kategori tanpa ID sah | Galat pada atribut terkait | Pesan dan nilai |
| DSK-PBI14-029 | AC14.2 | P1 | PHPUnit | Buyer | Form tambah | Frekuensi HARIAN | Validasi permintaan dengan Frekuensi HARIAN | Galat pada atribut terkait | Pesan dan nilai |
| DSK-PBI14-030 | AC14.2 | P1 | PHPUnit | Buyer | Form tambah | Aksi arsip | Validasi permintaan dengan Aksi arsip | Galat pada atribut terkait | Pesan dan nilai |
| DSK-PBI14-031 | AC14.2 | P1 | PHPUnit | Buyer | Form tambah | Spesifikasi teks | Validasi permintaan dengan Spesifikasi teks | Galat pada atribut terkait | Pesan dan nilai |
| DSK-PBI14-032 | AC14.2 | P1 | PHPUnit | Buyer | Form tambah | Volume abc | Validasi permintaan dengan Volume abc | Galat pada atribut terkait | Pesan dan nilai |
| DSK-PBI14-033 | AC14.2 | P1 | PHPUnit | Buyer | Form tambah | Harga abc | Validasi permintaan dengan Harga abc | Galat pada atribut terkait | Pesan dan nilai |
| DSK-PBI14-034 | AC14.2 | P1 | Dusk | Buyer | Form tambah | Draf tanpa warna | Ubah menjadi publik tanpa melengkapi | Tetap DRAF dan warna wajib | Pesan dan nilai |
| DSK-PBI14-035 | AC14.3 | P1 | Dusk | Seller | S1 dan dua kontrol | Kategori K | Terapkan Kategori K lalu buka detail | Hanya B1 100 kg | Daftar tersaring |
| DSK-PBI14-036 | AC14.3 | P1 | Dusk | Seller | S1 dan dua kontrol | Wilayah Bandung | Terapkan Wilayah Bandung lalu buka detail | Hanya B1 100 kg | Daftar tersaring |
| DSK-PBI14-037 | AC14.3 | P1 | Dusk | Seller | S1 dan dua kontrol | Min 100 maks 100 | Terapkan Min 100 maks 100 lalu buka detail | Hanya B1 100 kg | Daftar tersaring |
| DSK-PBI14-038 | AC14.3 | P1 | Dusk | Seller | S1 dan dua kontrol | Min 101 | Terapkan batas bawah | Hanya kontrol 120 kg | Daftar tersaring |
| DSK-PBI14-039 | AC14.3 | P1 | Dusk | Seller | S1 dan dua kontrol | Maks 99 | Terapkan lalu hapus filter | Kosong lalu dua baris kembali | Daftar tersaring |
| DSK-PBI14-040 | AC14.3 | P0 | Dusk | Seller | S1 dan dua kontrol | ID draf B1 | Buka detail langsung | Tidak dapat membaca draf | Daftar tersaring |
| DSK-PBI14-041 | AC14.3 | P0 | Dusk | Buyer | B2 perusahaan lain | ID kebutuhan B1 | Coba buka halaman ubah | Akses ditolak | Daftar tersaring |
| DSK-PBI14-042 | AC14.3 | P0 | Dusk | Buyer | B3 akun uji | Belum terverifikasi | Buka halaman tambah | Pembuatan dibatasi | Daftar tersaring |
| DSK-PBI14-043 | AC14.3 | P1 | Dusk | Buyer | B1 dua kebutuhan | DRAF 1 dan TERBUKA 1 | Saring status DRAF | Satu baris, KPI masing-masing satu | Daftar tersaring |
| DSK-PBI14-044 | AC14.4 | P1 | PHPUnit | Sistem | Kebutuhan TERBUKA | Kemarin | Jalankan CloseExpiredDemandsCommand dua kali | KEDALUWARSA sekali | Status dan papan |
| DSK-PBI14-045 | AC14.4 | P1 | PHPUnit | Sistem | Kebutuhan TERBUKA | Hari ini | Jalankan penutupan otomatis | Tetap TERBUKA | Status dan papan |
| DSK-PBI14-046 | AC14.4 | P1 | PHPUnit | Sistem | Kebutuhan TERBUKA | Besok | Jalankan penutupan otomatis | Tetap TERBUKA | Status dan papan |
| DSK-PBI14-047 | AC14.4 | P1 | PHPUnit | Sistem | Kebutuhan TERBUKA | Tanpa tanggal | Jalankan penutupan otomatis | Tetap TERBUKA | Status dan papan |
| DSK-PBI14-048 | AC14.4 | P1 | PHPUnit | Sistem | Kebutuhan TERBUKA | Volume terpenuhi | Simulasikan pemenuhan sesuai pemicu yang disepakati | Tidak ditawarkan lagi, terblokir sampai pemicu jelas | Status dan papan |

## Prompt implementasi mendatang

Baca AGENTS.md dan cocokkan ulang SYM-18 dengan SHA sasaran. Klarifikasi celah di atas bersama PM sebelum mengotomasi perilaku yang belum disepakati. Gunakan tests/Browser/Pbi14Test.php dan Pages/Pbi14Page untuk baris Dusk. Petakan tiga digit terakhir ke test_pbi14_NNN. Dahulukan P0, lanjutkan P1 lalu P2. Pada baris PHPUnit perluas tes pendukung yang ada bila belum mencakup variasinya. Cocokkan hasil UI dengan sumber data independen dan lampirkan bukti bernama ID kasus. Tandai baris yang belum memiliki prasyarat sebagai terblokir.
