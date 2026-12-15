# PBI-08 · Profil dan verifikasi legalitas perusahaan

Haris · origin/staging ddabd60 · Semua skenario direncanakan, belum dijalankan.

## Jejak kebutuhan dan implementasi

Acuan bisnis di `docs/design/Proposal_SymbioNusa_lengkap.md`, baris PBI-08. Kode AC di tabel adalah pengelompokan lokal untuk penelusuran. Periksa rute di `routes/web.php`, request di `app/Http/Requests`, policy di `app/Policies`, service di `app/Services`, tampilan di `resources/views` dan tes pendamping di `tests/Feature`.

CompanyController::update, CompanyDocumentController, Admin/CompanyVerificationController, CompanyPolicy, UpdateCompanyProfileRequest, StoreCompanyDocumentRequest, Company/CompanyVerificationService, CompanyVerificationTest dan CompanyRequiredDocumentsTest. Tampilan companies/edit dan admin/companies/show.

**Risiko dan keputusan PM.** Proposal menyebut pendaftaran, sementara alur profil memakai akun yang sudah tersedia. Verifikasi terlebih dahulu apakah pendaftaran publik termasuk scope. Masa berlaku nullable pada request, perlu keputusan untuk dokumen tanpa kedaluwarsa.

## Prosedur untuk setiap ID

1. Siapkan transaksi atau entitas baru per ID, terpisah dari suite lain. Gunakan pasangan Seller S dan Buyer B terverifikasi, perusahaan pembanding S2 dan B2. T berarti hari eksekusi WIB.
2. Data standar jika tidak diganti pada baris kasus — PT Uji, Seller, NIB 1234567890123, Jalan Uji 1, kontak 081000000, lat −6.9 lng 107.6, setujui syarat. Dokumen NIB, izin lingkungan dan surat non-B3 berlaku T+30.
3. Masuk dengan aktor kasus dan cocokkan peran aktif. Buka /perusahaan/profil, isi identitas dan koordinat, centang persetujuan, simpan. Untuk berkas, pilih jenis, pilih masa berlaku, lampirkan PDF lalu unggah. Admin memilih perusahaan pada /admin/verifikasi-perusahaan.
4. Ganti hanya nilai yang disebut, jalankan aksi pada baris, tunggu respons atau validasi native, cocokkan hasil lalu muat ulang daftar atau detail. Pada kegagalan, periksa data lama dan jumlah record tidak berubah. Pada keberhasilan, periksa nilai tersimpan setelah refresh. Untuk PHPUnit gunakan kontrak request atau service langsung dengan data setara.
5. Simpan bukti per ID, samarkan identitas, tutup sesi dan bersihkan hanya fixture milik kasus. Verifikasi basis data, file privat serta riwayat memakai PHPUnit pendamping. Jangan menebak teks kesalahan native browser.

## Peta otomasi

Usulan kelas `tests/Browser/Pbi08Test.php`, metode `test_pbi08_NNN` memakai tiga digit akhir ID Dusk. Gunakan selector name untuk field yang tersedia, usulkan `@pbi08-submit`, `@pbi08-row-{id}`, `@pbi08-error-{field}` dan `@pbi08-status` untuk kontrol ambigu. Selector usulan belum dipasang. Untuk KONTROL, pastikan nilai tersimpan tanpa terpotong. Untuk BATAS, jika HTML membatasi panjang, pastikan nilai berlebih tidak dapat dikirim dan cek penolakan server di PHPUnit.

| ID | AC | Prioritas | Layer | Aktor | Prasyarat | Data | Langkah | Ekspektasi | Bukti |
|---|---|---|---|---|---|---|---|---|---|
| DSK-PBI08-001 | PROFIL | P0 | Dusk | Seller | Data standar | Tipe Seller | Simpan, buka ulang | Identitas sama, versi dan waktu persetujuan tercatat | UI sebelum dan sesudah |
| DSK-PBI08-002 | PROFIL | P1 | Dusk | Seller | Data standar | Tipe Buyer | Simpan, buka ulang | Tipe Buyer menetap | UI sebelum dan sesudah |
| DSK-PBI08-003 | PERAN | P1 | Dusk | Seller | Tipe keduanya | Seller ke Buyer | Klik ganti peran, refresh | Navigasi sesuai Buyer | UI sebelum dan sesudah |
| DSK-PBI08-004 | PERAN | P1 | Dusk | Seller | Tipe keduanya | Buyer ke Seller | Ganti lagi | Navigasi sesuai Seller | UI sebelum dan sesudah |
| DSK-PBI08-005 | NIB | P1 | Dusk | Seller | NIB terpakai perusahaan lain | 1234567890123 | Simpan | Nomor Induk Berusaha (NIB) tersebut sudah terdaftar pada perusahaan lain. | UI sebelum dan sesudah |
| DSK-PBI08-006 | NIB | P1 | Dusk | Seller | Profil sendiri | NIB lama | Ubah kontak dan simpan | Tidak dianggap duplikat | UI sebelum dan sesudah |
| DSK-PBI08-007 | WAKTU | P1 | Dusk | Seller | Data standar | T | Unggah NIB berlaku sampai T | Ditolak karena harus setelah hari ini | UI sebelum dan sesudah |
| DSK-PBI08-008 | WAKTU | P1 | Dusk | Seller | Data standar | T+1 | Unggah NIB | Tanggal besok diterima | UI sebelum dan sesudah |
| DSK-PBI08-009 | WAKTU | P1 | Dusk | Seller | Data standar | T−1 | Unggah NIB kedaluwarsa | Tidak disimpan | UI sebelum dan sesudah |
| DSK-PBI08-010 | SETUJU | P0 | Dusk | Admin | Seller lengkap | Berkas standar | Tinjau lalu setujui | Terverifikasi, Seller bisa membuat listing | UI sebelum dan sesudah |
| DSK-PBI08-011 | SETUJU | P1 | Dusk | Admin | Buyer lengkap | NIB, AMDAL, pemanfaatan | Setujui dan buka form kebutuhan sebagai Buyer | Akses tersedia | UI sebelum dan sesudah |
| DSK-PBI08-012 | SETUJU | P1 | Dusk | Admin | Tipe keduanya | Seluruh empat kelompok | Setujui dan periksa dua peran | Status terverifikasi berlaku pada perusahaan | UI sebelum dan sesudah |
| DSK-PBI08-013 | TOLAK | P1 | Dusk | Admin | Pengajuan aktif | Dokumen kabur | Tolak dengan alasan, buka profil mitra | Penolakan dan alasan dapat ditelusuri | UI sebelum dan sesudah |
| DSK-PBI08-014 | TOLAK | P1 | Dusk | Admin | Pengajuan aktif | Alasan kosong | Tekan tolak | Keputusan tertahan sesuai proposal | UI sebelum dan sesudah |
| DSK-PBI08-015 | EXPIRE | P0 | Dusk | Admin | Mitra terverifikasi | NIB habis T−1 | Picu ReviewExpiredCompanyDocumentsCommand lalu muat profil | Tinjauan ulang, transaksi baru dibatasi | UI sebelum dan sesudah |
| DSK-PBI08-016 | GANTI | P1 | Dusk | Seller | Dokumen kedaluwarsa | NIB baru | Hapus lama lalu unggah pengganti | Dokumen baru dapat ditinjau | UI sebelum dan sesudah |
| DSK-PBI08-017 | AKSES | P1 | Dusk | Buyer | Belum terverifikasi | Kebutuhan | Buka form kebutuhan | Pembuatan tercegah | UI sebelum dan sesudah |
| DSK-PBI08-018 | AKSES | P1 | Dusk | Buyer | Belum terverifikasi | RFQ | Buka form RFQ | Pengajuan tercegah | UI sebelum dan sesudah |
| DSK-PBI08-019 | AKSES | P1 | Dusk | Buyer | Belum terverifikasi | PO | Buka form PO | Pembuatan tercegah | UI sebelum dan sesudah |
| DSK-PBI08-020 | AKSES | P1 | Dusk | Seller | Tidak berwenang | Daftar verifikasi | Buka URL Admin | Tidak dapat memutus | UI sebelum dan sesudah |
| DSK-PBI08-021 | DAFTAR | P1 | Dusk | Tamu | Terhalang jika tanpa registrasi | PT Uji | Cari pendaftaran dari login, isi data mitra | Target proposal, profil baru menunggu tinjauan | UI sebelum dan sesudah |
| DSK-PBI08-022 | WAJIB-DOK | P1 | Dusk | Admin | Seller | Tanpa NIB | Coba setujui | Status terverifikasi tidak diberikan | UI sebelum dan sesudah |
| DSK-PBI08-023 | WAJIB-DOK | P1 | Dusk | Admin | Seller | Tanpa lingkungan | Coba setujui | Status terverifikasi tidak diberikan | UI sebelum dan sesudah |
| DSK-PBI08-024 | WAJIB-DOK | P1 | Dusk | Admin | Seller | Tanpa surat non-B3 | Coba setujui | Status terverifikasi tidak diberikan | UI sebelum dan sesudah |
| DSK-PBI08-025 | WAJIB-DOK | P1 | Dusk | Admin | Buyer | Tanpa pemanfaatan | Coba setujui | Status terverifikasi tidak diberikan | UI sebelum dan sesudah |
| DSK-PBI08-026 | KOORD | P1 | Dusk | Seller | Data standar | lat -90.01 | Simpan profil | Di luar batas, ditolak | UI sebelum dan sesudah |
| DSK-PBI08-027 | KOORD | P1 | Dusk | Seller | Data standar | lat -90 | Simpan profil | Koordinat diterima | UI sebelum dan sesudah |
| DSK-PBI08-028 | KOORD | P1 | Dusk | Seller | Data standar | lat 90 | Simpan profil | Koordinat diterima | UI sebelum dan sesudah |
| DSK-PBI08-029 | KOORD | P1 | Dusk | Seller | Data standar | lat 90.01 | Simpan profil | Di luar batas, ditolak | UI sebelum dan sesudah |
| DSK-PBI08-030 | KOORD | P1 | Dusk | Seller | Data standar | lng -180.01 | Simpan profil | Di luar batas, ditolak | UI sebelum dan sesudah |
| DSK-PBI08-031 | KOORD | P1 | Dusk | Seller | Data standar | lng -180 | Simpan profil | Koordinat diterima | UI sebelum dan sesudah |
| DSK-PBI08-032 | KOORD | P1 | Dusk | Seller | Data standar | lng 180 | Simpan profil | Koordinat diterima | UI sebelum dan sesudah |
| DSK-PBI08-033 | KOORD | P1 | Dusk | Seller | Data standar | lng 180.01 | Simpan profil | Di luar batas, ditolak | UI sebelum dan sesudah |
| DSK-PBI08-034 | WAJIB | P2 | Dusk | Seller | Profil aktif | nama = kosong | Isi form standar, ganti nama, simpan | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI08-035 | KONTROL | P2 | Dusk | Seller | Profil aktif | nama = 255 karakter valid | Isi form standar, ganti nama, simpan | Nilai diterima pada batas panjang | Field dan hasil simpan |
| DSK-PBI08-036 | BATAS | P2 | PHPUnit | Seller | Profil aktif | nama = 256 karakter | Isi form standar, ganti nama, simpan | Tidak menerima nilai melebihi 255 karakter | Respons dan DB |
| DSK-PBI08-037 | WAJIB | P2 | Dusk | Seller | Profil aktif | tipe = kosong | Isi form standar, ganti tipe, simpan | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI08-038 | WAJIB | P2 | Dusk | Seller | Profil aktif | nib = kosong | Isi form standar, ganti nib, simpan | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI08-039 | KONTROL | P2 | Dusk | Seller | Profil aktif | nib = 45 karakter valid | Isi form standar, ganti nib, simpan | Nilai diterima pada batas panjang | Field dan hasil simpan |
| DSK-PBI08-040 | BATAS | P2 | PHPUnit | Seller | Profil aktif | nib = 46 karakter | Isi form standar, ganti nib, simpan | Tidak menerima nilai melebihi 45 karakter | Respons dan DB |
| DSK-PBI08-041 | WAJIB | P2 | Dusk | Seller | Profil aktif | alamat = kosong | Isi form standar, ganti alamat, simpan | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI08-042 | KONTROL | P2 | Dusk | Seller | Profil aktif | alamat = 255 karakter valid | Isi form standar, ganti alamat, simpan | Nilai diterima pada batas panjang | Field dan hasil simpan |
| DSK-PBI08-043 | BATAS | P2 | PHPUnit | Seller | Profil aktif | alamat = 256 karakter | Isi form standar, ganti alamat, simpan | Tidak menerima nilai melebihi 255 karakter | Respons dan DB |
| DSK-PBI08-044 | WAJIB | P2 | Dusk | Seller | Profil aktif | kontak = kosong | Isi form standar, ganti kontak, simpan | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI08-045 | KONTROL | P2 | Dusk | Seller | Profil aktif | kontak = 45 karakter valid | Isi form standar, ganti kontak, simpan | Nilai diterima pada batas panjang | Field dan hasil simpan |
| DSK-PBI08-046 | BATAS | P2 | PHPUnit | Seller | Profil aktif | kontak = 46 karakter | Isi form standar, ganti kontak, simpan | Tidak menerima nilai melebihi 45 karakter | Respons dan DB |
| DSK-PBI08-047 | WAJIB | P2 | Dusk | Seller | Profil aktif | tos_accepted = kosong | Isi form standar, ganti tos_accepted, simpan | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI08-048 | WAJIB | P2 | Dusk | Seller | Profil aktif | jenis = kosong | Isi form standar, ganti jenis, unggah | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI08-049 | WAJIB | P2 | Dusk | Seller | Profil aktif | dokumen = kosong | Isi form standar, ganti dokumen, unggah | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI08-050 | FILE | P2 | Dusk | Seller | Jenis NIB | dokumen = JPG 100 KiB | Pilih berkas asli, unggah | Lampiran terkait dengan data yang benar dan dapat dibaca pemilik | Respons dan metadata file |
| DSK-PBI08-051 | FILE | P2 | Dusk | Seller | Jenis NIB | dokumen = PNG 100 KiB | Pilih berkas asli, unggah | Lampiran terkait dengan data yang benar dan dapat dibaca pemilik | Respons dan metadata file |
| DSK-PBI08-052 | FILE | P2 | Dusk | Seller | Jenis NIB | dokumen = JPEG 100 KiB | Pilih berkas asli, unggah | Lampiran terkait dengan data yang benar dan dapat dibaca pemilik | Respons dan metadata file |
| DSK-PBI08-053 | FILE | P2 | Dusk | Seller | Jenis NIB | dokumen = PDF 5120 KiB | Pilih berkas asli, unggah | Lampiran terkait dengan data yang benar dan dapat dibaca pemilik | Respons dan metadata file |
| DSK-PBI08-054 | FILE | P2 | Dusk | Seller | Jenis NIB | dokumen = PNG 5121 KiB | Pilih berkas asli, unggah | Format atau ukuran ditolak, tidak ada lampiran baru | Respons dan metadata file |
| DSK-PBI08-055 | FILE | P2 | Dusk | Seller | Jenis NIB | dokumen = TXT 1 KiB | Pilih berkas asli, unggah | Format atau ukuran ditolak, tidak ada lampiran baru | Respons dan metadata file |

## Arahan agen untuk tahap implementasi terpisah

Baca sumber di atas, cocokkan ulang revisi, dan mulai dari ID P0. Bentuk fixture independen sesuai prosedur. Cocokkan tiap ekspektasi terhadap tampilan dan kontrak server, catat selisih ke PM sebelum mengubah perilaku bisnis. Pertahankan tes pendamping. Laporkan ID yang dikerjakan, bukti, ID terhalang, serta kebutuhan koordinasi Haris.
