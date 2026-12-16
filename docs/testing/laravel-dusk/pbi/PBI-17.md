# PBI-17 · Verifikasi dokumen legalitas non-B3

Rosita · SYM-21 · Direncanakan. Seluruh kasus belum dijalankan.

## Dasar penilaian

Acuan bisnis dari baris PBI-17 pada docs/design/Proposal_SymbioNusa_lengkap.md dan docs/DDL ERD SymbioNusa.sql. Nomor AC lokal menguraikan tujuan uji. Audit statis origin/staging ddabd60.

routes/web.php → DocumentVerificationController, VerifyDocumentRequest dan DocumentVerificationPolicy → app/Services/Inspector/DocumentVerificationService.php → document_verifications. tests/Feature/DocumentVerificationTest.php mencakup filter, surat, putusan, penolakan ulang dan akses.

- **AC17.1** Tugas dan bukti
- **AC17.2** Keputusan
- **AC17.3** Kelengkapan checklist
- **AC17.4** Isolasi dan pengiriman

## Prosedur bersama dan data dasar

1. Tetapkan I1 melalui PBI-18 pada PO A, siapkan legalitas kedua pihak dari PBI-08 dan bukti listing PBI-09. Masuk I1 pada /inspector/verifikasi-dokumen.
2. Saring MENUNGGU, buka A, tinjau pratinjau dan cocokkan ID perusahaan. Centang nama, nomor, masa berlaku, bukti listing dan keterbacaan.
3. Pilih Setuju atau Tolak, isi alasan sesuai variasi dan kirim. Periksa detail, status inspeksi dan akses Seller ke hasil melalui PO.

Setiap baris dimulai dari salinan data dasar baru. Gunakan hanya langkah yang relevan hingga titik variasi, ganti satu nilai sesuai kolom Data, lalu lakukan langkah pada baris. Setelah aksi, tunggu indikator hasil, muat ulang, lalu cocokkan ID, jumlah dan status. Penolakan harus mempertahankan data awal. Sesudah bukti disimpan, tutup sesi dan pulihkan fixture khusus pengujian termasuk berkas. Gunakan PHPUnit untuk nilai yang tidak dapat dikirim melalui kontrol normal.

## Kontrol dan risiko

resources/views/inspector/verifications/show.blade.php memakai name checklist[{key}], status dan alasan. Ambil key dari DocumentVerification::CHECKLIST_ITEMS. Usulkan @verify-{id}, @doc-preview-{jenis}, @verify-submit.

Checklist nullable dan belum terlihat syarat semua centang pada layanan. Perlu keputusan PM atas checklist parsial. Seller tidak memperoleh akses ke detail Inspector lewat policy. Uji hasil pada kanal Seller secara terpisah. Belum ada rute khusus pembatalan putusan keliru. Jangan samakan pembatalan tugas dengan pembatalan putusan.

## Matriks kasus

| ID | AC | Prioritas | Layer | Aktor | Prasyarat | Data | Langkah | Ekspektasi | Bukti |
|---|---|---|---|---|---|---|---|---|---|
| DSK-PBI17-001 | AC17.1 | P1 | Dusk | Inspector | I1 memiliki A | MENUNGGU | Gunakan filter status dengan satu kontrol berbeda | Hanya status MENUNGGU muncul | Daftar dan pratinjau |
| DSK-PBI17-002 | AC17.1 | P1 | Dusk | Inspector | I1 memiliki A | SETUJU | Gunakan filter status dengan satu kontrol berbeda | Hanya status SETUJU muncul | Daftar dan pratinjau |
| DSK-PBI17-003 | AC17.1 | P1 | Dusk | Inspector | I1 memiliki A | DITOLAK | Gunakan filter status dengan satu kontrol berbeda | Hanya status DITOLAK muncul | Daftar dan pratinjau |
| DSK-PBI17-004 | AC17.1 | P1 | Dusk | Inspector | I1 memiliki A | Surat non-B3 | Buka Surat non-B3 dan cocokkan identitas fixture | Bukti tepat dan terbaca, catat gap bila jenis belum tersedia | Daftar dan pratinjau |
| DSK-PBI17-005 | AC17.1 | P1 | Dusk | Inspector | I1 memiliki A | Legalitas Seller | Buka Legalitas Seller dan cocokkan identitas fixture | Bukti tepat dan terbaca, catat gap bila jenis belum tersedia | Daftar dan pratinjau |
| DSK-PBI17-006 | AC17.1 | P1 | Dusk | Inspector | I1 memiliki A | Legalitas Buyer | Buka Legalitas Buyer dan cocokkan identitas fixture | Bukti tepat dan terbaca, catat gap bila jenis belum tersedia | Daftar dan pratinjau |
| DSK-PBI17-007 | AC17.1 | P1 | Dusk | Inspector | I1 memiliki A | Dokumen lingkungan Seller | Buka Dokumen lingkungan Seller dan cocokkan identitas fixture | Bukti tepat dan terbaca, catat gap bila jenis belum tersedia | Daftar dan pratinjau |
| DSK-PBI17-008 | AC17.1 | P1 | Dusk | Inspector | I1 memiliki A | Dokumen lingkungan Buyer | Buka Dokumen lingkungan Buyer dan cocokkan identitas fixture | Bukti tepat dan terbaca, catat gap bila jenis belum tersedia | Daftar dan pratinjau |
| DSK-PBI17-009 | AC17.1 | P1 | Dusk | Inspector | I1 memiliki A | Bukti listing | Buka Bukti listing dan cocokkan identitas fixture | Bukti tepat dan terbaca, catat gap bila jenis belum tersedia | Daftar dan pratinjau |
| DSK-PBI17-010 | AC17.1 | P1 | Dusk | Inspector | I1 memiliki A | Surat hilang | Buka detail lalu pilih tolak | Kekurangan dapat dicatat tanpa pratinjau salah | Daftar dan pratinjau |
| DSK-PBI17-011 | AC17.2 | P0 | Dusk | Inspector | I1 dan A MENUNGGU | Semua dicentang | Setujui dan buka ulang | SETUJU, alasan kosong, inspeksi DIPROSES | Hasil dan alasan |
| DSK-PBI17-012 | AC17.2 | P0 | Dusk | Inspector | I1 dan A MENUNGGU | Surat kabur | Tolak dengan alasan tersebut | DITOLAK, alasan tersimpan dan inspeksi DIPROSES | Hasil dan alasan |
| DSK-PBI17-013 | AC17.2 | P0 | Dusk | Inspector | I1 dan A MENUNGGU | Penolakan tanpa alasan | Tolak lalu kirim | Catatan penolakan wajib diisi jika verifikasi ditolak. | Hasil dan alasan |
| DSK-PBI17-014 | AC17.2 | P0 | Dusk | Inspector | I1 dan A MENUNGGU | Penolakan 512 karakter | Tolak dengan alasan sepanjang batas | DITOLAK dan alasan utuh | Hasil dan alasan |
| DSK-PBI17-015 | AC17.2 | P1 | PHPUnit | Inspector | I1 dan A MENUNGGU | Penolakan 513 karakter | Validasi permintaan | Galat pada field terkait | Hasil dan alasan |
| DSK-PBI17-016 | AC17.2 | P1 | PHPUnit | Inspector | I1 dan A MENUNGGU | Status kosong | Validasi permintaan | Galat pada field terkait | Hasil dan alasan |
| DSK-PBI17-017 | AC17.2 | P1 | PHPUnit | Inspector | I1 dan A MENUNGGU | Status DRAF | Validasi permintaan | Galat pada field terkait | Hasil dan alasan |
| DSK-PBI17-018 | AC17.2 | P1 | PHPUnit | Inspector | I1 dan A MENUNGGU | Checklist bukan array | Validasi permintaan | Galat pada field terkait | Hasil dan alasan |
| DSK-PBI17-019 | AC17.2 | P1 | PHPUnit | Inspector | I1 dan A MENUNGGU | Nilai checklist 2 | Validasi permintaan | Galat pada field terkait | Hasil dan alasan |
| DSK-PBI17-020 | AC17.2 | P0 | Dusk | Inspector | I1 dan A MENUNGGU | SETUJU | Muat kembali form lama lalu kirim ulang | Putusan tidak berubah | Hasil dan alasan |
| DSK-PBI17-021 | AC17.2 | P0 | Dusk | Inspector | I1 dan A MENUNGGU | DITOLAK | Muat kembali form lama lalu kirim ulang | Putusan tidak berubah | Hasil dan alasan |
| DSK-PBI17-022 | AC17.2 | P0 | Dusk | Inspector | I1 dan A MENUNGGU | DIBATALKAN | Muat kembali form lama lalu kirim ulang | Putusan tidak berubah | Hasil dan alasan |
| DSK-PBI17-023 | AC17.3 | P1 | PHPUnit | Inspector | I1 dan A MENUNGGU | nama_perusahaan_sesuai | Hilangkan hanya nama_perusahaan_sesuai lalu validasi persetujuan | Aturan saat ini menerima checklist parsial, tandai risiko untuk PM | Payload dan daftar centang |
| DSK-PBI17-024 | AC17.3 | P1 | PHPUnit | Inspector | I1 dan A MENUNGGU | nomor_dokumen_valid | Hilangkan hanya nomor_dokumen_valid lalu validasi persetujuan | Aturan saat ini menerima checklist parsial, tandai risiko untuk PM | Payload dan daftar centang |
| DSK-PBI17-025 | AC17.3 | P1 | PHPUnit | Inspector | I1 dan A MENUNGGU | masa_berlaku_valid | Hilangkan hanya masa_berlaku_valid lalu validasi persetujuan | Aturan saat ini menerima checklist parsial, tandai risiko untuk PM | Payload dan daftar centang |
| DSK-PBI17-026 | AC17.3 | P1 | PHPUnit | Inspector | I1 dan A MENUNGGU | bukti_listing_sesuai | Hilangkan hanya bukti_listing_sesuai lalu validasi persetujuan | Aturan saat ini menerima checklist parsial, tandai risiko untuk PM | Payload dan daftar centang |
| DSK-PBI17-027 | AC17.3 | P1 | PHPUnit | Inspector | I1 dan A MENUNGGU | dokumen_terbaca_jelas | Hilangkan hanya dokumen_terbaca_jelas lalu validasi persetujuan | Aturan saat ini menerima checklist parsial, tandai risiko untuk PM | Payload dan daftar centang |
| DSK-PBI17-028 | AC17.3 | P1 | PHPUnit | Inspector | I1 dan A MENUNGGU | Tanpa checklist | Validasi SETUJU tanpa field checklist | Nullable pada request, putusan bisnis menunggu PM | Payload dan daftar centang |
| DSK-PBI17-029 | AC17.4 | P0 | Dusk | Inspector | A milik I1 | I2 | Buka detail A dari sesi I2 | Akses ditolak | Akses dan status PO |
| DSK-PBI17-030 | AC17.4 | P1 | Dusk | Admin | A milik I1 | Admin | Buka A lalu periksa formulir | Boleh melihat, tidak boleh memutuskan | Akses dan status PO |
| DSK-PBI17-031 | AC17.4 | P1 | Dusk | Buyer | A milik I1 | Buyer | Buka URL verifikasi langsung | Akses ditolak | Akses dan status PO |
| DSK-PBI17-032 | AC17.4 | P1 | Dusk | Seller | A milik I1 | Hasil ditolak | Buka PO A dari sisi Seller | Hasil terlihat tanpa hak memutuskan, catat bila kanal belum ada | Akses dan status PO |
| DSK-PBI17-033 | AC17.4 | P0 | Dusk | Seller | PO sesuai data | DIBAYAR + MENUNGGU | Coba mulai pengiriman | Tidak ada manifes baru | Akses dan status PO |
| DSK-PBI17-034 | AC17.4 | P0 | Dusk | Seller | PO sesuai data | DIBAYAR + DITOLAK | Coba mulai pengiriman | Tidak ada manifes baru | Akses dan status PO |
| DSK-PBI17-035 | AC17.4 | P0 | Dusk | Seller | PO sesuai data | DIBAYAR + DIBATALKAN | Coba mulai pengiriman | Tidak ada manifes baru | Akses dan status PO |
| DSK-PBI17-036 | AC17.4 | P0 | Dusk | Seller | PO sesuai data | INVOICED + SETUJU | Coba mulai pengiriman | Tidak ada manifes baru | Akses dan status PO |
| DSK-PBI17-037 | AC17.4 | P0 | Dusk | Seller | PO sesuai data | DIBAYAR + SETUJU | Buka pengiriman dan isi data sah | Dapat lanjut PBI-11 | Akses dan status PO |
| DSK-PBI17-038 | AC17.4 | P0 | Dusk | Inspector | A milik I1 | Putusan keliru | Cari aksi pembatalan keputusan | Terblokir hingga tersedia, verifikasi batal harus menahan pengiriman | Akses dan status PO |

## Prompt implementasi mendatang

Baca AGENTS.md dan cocokkan ulang SYM-21 dengan SHA sasaran. Klarifikasi celah di atas bersama PM sebelum mengotomasi perilaku yang belum disepakati. Gunakan tests/Browser/Pbi17Test.php dan Pages/Pbi17Page untuk baris Dusk. Petakan tiga digit terakhir ke test_pbi17_NNN. Dahulukan P0, lanjutkan P1 lalu P2. Pada baris PHPUnit perluas tes pendukung yang ada bila belum mencakup variasinya. Cocokkan hasil UI dengan sumber data independen dan lampirkan bukti bernama ID kasus. Tandai baris yang belum memiliki prasyarat sebagai terblokir.
