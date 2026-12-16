# PBI-20 · Pengawasan dan tindak lanjut DLH

Rosita · SYM-24 · Terblokir hingga UI dan kontrak tersedia. Seluruh kasus belum dijalankan.

## Dasar penilaian

Acuan bisnis dari baris PBI-20 pada docs/design/Proposal_SymbioNusa_lengkap.md dan docs/DDL ERD SymbioNusa.sql. Nomor AC lokal menguraikan tujuan uji. Audit statis origin/staging ddabd60.

Proposal mengusulkan ComplianceNoteController dan ComplianceNoteExport. Belum ditemukan rute khusus, alur ekspor atau tes khusus pada staging dan tambahan origin/rosita d10188e. Acuan skema compliance_notes. Jangan keliru dengan tests/Feature/ListingComplianceTest.php yang menyasar listing.

- **AC20.1** Pencatatan
- **AC20.2** Tindak lanjut
- **AC20.3** Daftar dan ekspor
- **AC20.4** Akses dan penghapusan

## Prosedur bersama dan data dasar

1. Siapkan Admin A1 sebagai petugas DLH dan A2 sebagai pembanding. Buat perusahaan Seller S dan Buyer B. Siapkan S1 TEMUAN, S2 PERINGATAN dan B1 TEMUAN sebagai kontrol.
2. Login A1, buka pengawasan, pilih tambah untuk S, jenis TEMUAN, isi “Perbarui lampiran S” dan tenggat besok WIB. Simpan dan cocokkan ID serta pembuat.
3. Buka detail, perbarui status, terapkan filter perusahaan lalu status. Ekspor hasil, bandingkan ID dan jumlah dengan fixture. Cek akses akun perusahaan S dan B dalam sesi terpisah.

Setiap baris dimulai dari salinan data dasar baru. Gunakan hanya langkah yang relevan hingga titik variasi, ganti satu nilai sesuai kolom Data, lalu lakukan langkah pada baris. Setelah aksi, tunggu indikator hasil, muat ulang, lalu cocokkan ID, jumlah dan status. Penolakan harus mempertahankan data awal. Sesudah bukti disimpan, tutup sesi dan pulihkan fixture khusus pengujian termasuk berkas. Gunakan PHPUnit untuk nilai yang tidak dapat dikirim melalui kontrol normal.

## Kontrol dan risiko

Usulkan @note-company, @note-kind, @note-description, @note-due, @note-status, @note-row-{id}, @note-export dan @note-delete-{id}. DDL membedakan jenis dari status_tindak_lanjut. Jangan membuat role DLH baru tanpa konfirmasi.

PM perlu menyepakati field wajib, tanggal lampau, status awal PERINGATAN, jalur lompatan atau pembukaan ulang, cakupan ekspor dan penghapusan catatan selesai. TEXT(512) tidak menjadi dasar tunggal batas input 512. Gunakan hasil di bawah sebagai usulan sampai disepakati. Unduhan diperiksa melalui browser, isi file oleh pengujian pendukung.

## Matriks kasus

| ID | AC | Prioritas | Layer | Aktor | Prasyarat | Data | Langkah | Ekspektasi | Bukti |
|---|---|---|---|---|---|---|---|---|---|
| DSK-PBI20-001 | AC20.1 | P0 | Dusk | Admin | A1 aktif | TEMUAN | Buat catatan jenis TEMUAN | Satu catatan S, jenis tepat dan pembuat A1 | Detail dan pembuat |
| DSK-PBI20-002 | AC20.1 | P0 | Dusk | Admin | A1 aktif | PERINGATAN | Buat catatan jenis PERINGATAN | Satu catatan S, jenis tepat dan pembuat A1 | Detail dan pembuat |
| DSK-PBI20-003 | AC20.1 | P1 | Dusk | Admin | A1 aktif | Jenis kosong | Kirim dengan Jenis kosong | Usulan wajib, terblokir untuk field nullable hingga keputusan PM | Detail dan pembuat |
| DSK-PBI20-004 | AC20.1 | P1 | Dusk | Admin | A1 aktif | Perusahaan kosong | Kirim dengan Perusahaan kosong | Usulan wajib, terblokir untuk field nullable hingga keputusan PM | Detail dan pembuat |
| DSK-PBI20-005 | AC20.1 | P1 | Dusk | Admin | A1 aktif | Deskripsi kosong | Kirim dengan Deskripsi kosong | Usulan wajib, terblokir untuk field nullable hingga keputusan PM | Detail dan pembuat |
| DSK-PBI20-006 | AC20.1 | P1 | Dusk | Admin | A1 aktif | Tenggat kosong | Kirim dengan Tenggat kosong | Usulan wajib, terblokir untuk field nullable hingga keputusan PM | Detail dan pembuat |
| DSK-PBI20-007 | AC20.1 | P1 | PHPUnit | Admin | A1 aktif | Jenis asing | Validasi data Jenis asing | Ditolak | Detail dan pembuat |
| DSK-PBI20-008 | AC20.1 | P1 | PHPUnit | Admin | A1 aktif | Perusahaan tidak ada | Validasi data Perusahaan tidak ada | Ditolak | Detail dan pembuat |
| DSK-PBI20-009 | AC20.1 | P1 | PHPUnit | Admin | A1 aktif | Tanggal tidak valid | Validasi data Tanggal tidak valid | Ditolak | Detail dan pembuat |
| DSK-PBI20-010 | AC20.1 | P2 | Dusk | Admin | A1 aktif | Kemarin | Pilih tenggat lalu simpan | Tanggal WIB tidak bergeser bila diterima, aturan lampau menunggu PM | Detail dan pembuat |
| DSK-PBI20-011 | AC20.1 | P2 | Dusk | Admin | A1 aktif | Hari ini | Pilih tenggat lalu simpan | Tanggal WIB tidak bergeser bila diterima, aturan lampau menunggu PM | Detail dan pembuat |
| DSK-PBI20-012 | AC20.1 | P2 | Dusk | Admin | A1 aktif | Besok | Pilih tenggat lalu simpan | Tanggal WIB tidak bergeser bila diterima, aturan lampau menunggu PM | Detail dan pembuat |
| DSK-PBI20-013 | AC20.1 | P2 | Dusk | Admin | A1 aktif | 511 karakter | Masukkan deskripsi 511 karakter lalu buka lagi | Tidak terpotong diam-diam, sesuaikan dengan batas resmi | Detail dan pembuat |
| DSK-PBI20-014 | AC20.1 | P2 | Dusk | Admin | A1 aktif | 512 karakter | Masukkan deskripsi 512 karakter lalu buka lagi | Tidak terpotong diam-diam, sesuaikan dengan batas resmi | Detail dan pembuat |
| DSK-PBI20-015 | AC20.1 | P2 | Dusk | Admin | A1 aktif | 513 karakter | Masukkan deskripsi 513 karakter lalu buka lagi | Tidak terpotong diam-diam, sesuaikan dengan batas resmi | Detail dan pembuat |
| DSK-PBI20-016 | AC20.1 | P2 | Dusk | Admin | A1 aktif | Batal tambah | Kembali sebelum simpan | Tiga catatan awal tetap | Detail dan pembuat |
| DSK-PBI20-017 | AC20.2 | P0 | Dusk | Admin | A1 pembuat | TEMUAN ke PERINGATAN | Siapkan status asal, pilih tujuan lalu simpan | Status tujuan terlihat, jenis dan perusahaan tetap | Riwayat tampilan |
| DSK-PBI20-018 | AC20.2 | P0 | Dusk | Admin | A1 pembuat | PERINGATAN ke DITINDAKLANJUTI | Siapkan status asal, pilih tujuan lalu simpan | Status tujuan terlihat, jenis dan perusahaan tetap | Riwayat tampilan |
| DSK-PBI20-019 | AC20.2 | P0 | Dusk | Admin | A1 pembuat | DITINDAKLANJUTI ke SELESAI | Siapkan status asal, pilih tujuan lalu simpan | Status tujuan terlihat, jenis dan perusahaan tetap | Riwayat tampilan |
| DSK-PBI20-020 | AC20.2 | P2 | Dusk | Admin | A1 pembuat | SELESAI ke TEMUAN | Coba transisi SELESAI ke TEMUAN | Terblokir hingga aturan pembukaan dan lompatan disetujui | Riwayat tampilan |
| DSK-PBI20-021 | AC20.2 | P2 | Dusk | Admin | A1 pembuat | TEMUAN ke SELESAI | Coba transisi TEMUAN ke SELESAI | Terblokir hingga aturan pembukaan dan lompatan disetujui | Riwayat tampilan |
| DSK-PBI20-022 | AC20.2 | P1 | PHPUnit | Admin | A1 pembuat | Status asing | Validasi pembaruan | Tidak mengubah catatan | Riwayat tampilan |
| DSK-PBI20-023 | AC20.3 | P1 | Dusk | Admin | Tiga kontrol awal | Perusahaan S | Terapkan filter | S1 dan S2 | Filter dan ID |
| DSK-PBI20-024 | AC20.3 | P1 | Dusk | Admin | Tiga kontrol awal | TEMUAN | Saring status | S1 dan B1 | Filter dan ID |
| DSK-PBI20-025 | AC20.3 | P1 | Dusk | Admin | Tiga kontrol awal | S dan PERINGATAN | Gabungkan filter | Hanya S2 | Filter dan ID |
| DSK-PBI20-026 | AC20.3 | P1 | Dusk | Admin | Tiga kontrol awal | B dan PERINGATAN | Terapkan lalu reset | Kosong lalu tiga baris | Filter dan ID |
| DSK-PBI20-027 | AC20.3 | P0 | Dusk | Admin | Tiga kontrol awal | S dan TEMUAN | Ekspor sekali dengan filter | Satu unduhan, usulan hanya S1 | Filter dan ID |
| DSK-PBI20-028 | AC20.3 | P0 | PHPUnit | Admin | Tiga kontrol awal | Semua | Baca hasil ekspor penuh | Tiga ID unik, jenis, tanggal dan status sesuai | Filter dan ID |
| DSK-PBI20-029 | AC20.3 | P0 | PHPUnit | Admin | Tiga kontrol awal | S dan TEMUAN | Baca ekspor tersaring | S1 saja bila filter berlaku | Filter dan ID |
| DSK-PBI20-030 | AC20.3 | P1 | PHPUnit | Admin | Tiga kontrol awal | Dua halaman | Hitung baris file | Seluruh hasil terpilih, tanpa duplikat | Filter dan ID |
| DSK-PBI20-031 | AC20.3 | P2 | PHPUnit | Admin | Tiga kontrol awal | Deskripsi beraksen dan baris baru | Bandingkan sel dengan fixture | Teks tetap utuh | Filter dan ID |
| DSK-PBI20-032 | AC20.4 | P0 | Dusk | Admin | A1 pembuat S1 | Catatan keliru | Pilih hapus lalu konfirmasi | S1 hilang, S2 dan B1 tetap | Daftar sesudah aksi |
| DSK-PBI20-033 | AC20.4 | P0 | Dusk | Admin | A1 pembuat S1 | Batal hapus | Pilih hapus lalu batal | S1 tetap | Daftar sesudah aksi |
| DSK-PBI20-034 | AC20.4 | P0 | Dusk | Admin | A1 pembuat S1 | A2 | Coba hapus milik A1 sebagai A2 | Ditolak meski sesama Admin | Daftar sesudah aksi |
| DSK-PBI20-035 | AC20.4 | P0 | Dusk | Seller | A1 pembuat S1 | S | Buka catatan perusahaan lalu coba baca B1 | Hanya S1 dan S2, B1 ditolak | Daftar sesudah aksi |
| DSK-PBI20-036 | AC20.4 | P0 | Dusk | Buyer | A1 pembuat S1 | B | Buka catatan perusahaan lalu coba baca S1 | Hanya B1, S1 ditolak | Daftar sesudah aksi |
| DSK-PBI20-037 | AC20.4 | P0 | Dusk | Seller | A1 pembuat S1 | Tambah | Periksa opsi Tambah pada perusahaan sendiri | Tidak tersedia | Daftar sesudah aksi |
| DSK-PBI20-038 | AC20.4 | P0 | Dusk | Seller | A1 pembuat S1 | Ubah | Periksa opsi Ubah pada perusahaan sendiri | Tidak tersedia | Daftar sesudah aksi |
| DSK-PBI20-039 | AC20.4 | P0 | Dusk | Seller | A1 pembuat S1 | Hapus | Periksa opsi Hapus pada perusahaan sendiri | Tidak tersedia | Daftar sesudah aksi |
| DSK-PBI20-040 | AC20.4 | P0 | Dusk | Seller | A1 pembuat S1 | Ekspor global | Periksa opsi Ekspor global pada perusahaan sendiri | Tidak tersedia | Daftar sesudah aksi |
| DSK-PBI20-041 | AC20.4 | P0 | Dusk | Buyer | A1 pembuat S1 | Tambah | Periksa opsi Tambah pada perusahaan sendiri | Tidak tersedia | Daftar sesudah aksi |
| DSK-PBI20-042 | AC20.4 | P0 | Dusk | Buyer | A1 pembuat S1 | Ubah | Periksa opsi Ubah pada perusahaan sendiri | Tidak tersedia | Daftar sesudah aksi |
| DSK-PBI20-043 | AC20.4 | P0 | Dusk | Buyer | A1 pembuat S1 | Hapus | Periksa opsi Hapus pada perusahaan sendiri | Tidak tersedia | Daftar sesudah aksi |
| DSK-PBI20-044 | AC20.4 | P0 | Dusk | Buyer | A1 pembuat S1 | Ekspor global | Periksa opsi Ekspor global pada perusahaan sendiri | Tidak tersedia | Daftar sesudah aksi |
| DSK-PBI20-045 | AC20.4 | P0 | Dusk | Inspector | A1 pembuat S1 | Dashboard DLH | Akses langsung | Tidak dapat mengelola catatan | Daftar sesudah aksi |

## Prompt implementasi mendatang

Baca AGENTS.md dan cocokkan ulang SYM-24 dengan SHA sasaran. Klarifikasi celah di atas bersama PM sebelum mengotomasi perilaku yang belum disepakati. Gunakan tests/Browser/Pbi20Test.php dan Pages/Pbi20Page untuk baris Dusk. Petakan tiga digit terakhir ke test_pbi20_NNN. Dahulukan P0, lanjutkan P1 lalu P2. Pada baris PHPUnit perluas tes pendukung yang ada bila belum mencakup variasinya. Cocokkan hasil UI dengan sumber data independen dan lampirkan bukti bernama ID kasus. Tandai baris yang belum memiliki prasyarat sebagai terblokir.
