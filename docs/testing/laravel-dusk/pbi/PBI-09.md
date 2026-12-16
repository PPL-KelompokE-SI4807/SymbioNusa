# PBI-09 · Listing sisa produksi

Haris · origin/staging ddabd60 · Semua skenario direncanakan, belum dijalankan.

## Jejak kebutuhan dan implementasi

Acuan bisnis di `docs/design/Proposal_SymbioNusa_lengkap.md`, baris PBI-09. Kode AC di tabel adalah pengelompokan lokal untuk penelusuran. Periksa rute di `routes/web.php`, request di `app/Http/Requests`, policy di `app/Policies`, service di `app/Services`, tampilan di `resources/views` dan tes pendamping di `tests/Feature`.

Seller/ListingController, CatalogController, Admin/ListingModerationController, ListingPolicy, StoreListingRequest, UpdateListingRequest, Concerns/ValidatesListingSpecification, Listing/ListingService, ListingTest dan ListingComplianceTest. Tampilan seller/listings/create, edit, catalog/index dan admin/listings/index.

**Risiko dan keputusan PM.** Foto dan tanggal nullable di StoreListingRequest walau disebut proposal. Minta PM menetapkan kewajibannya. Jadwal terkait di PBI-10, reservasi di PBI-05. Periksa juga notifikasi cabang Zacky setelah integrasi.

## Prosedur untuk setiap ID

1. Siapkan transaksi atau entitas baru per ID, terpisah dari suite lain. Gunakan pasangan Seller S dan Buyer B terverifikasi, perusahaan pembanding S2 dan B2. T berarti hari eksekusi WIB.
2. Data standar jika tidak diganti pada baris kasus — S terverifikasi, Serbuk Uji A, kategori non-B3 aktif tanpa lab, templat wajib terisi, 1000 kg, Rp2000/kg, buang Rp50/kg, metode angkut, Bandung, surat.pdf, sampel.jpg bertanggal T, PUBLISHED.
3. Masuk dengan aktor kasus dan cocokkan peran aktif. Buka /seller/listings/buat, ketik judul lalu pilih kategori, tunggu spesifikasi kategori, isi nilai standar dan lampiran, pilih status. Buka /katalog di sesi Buyer untuk hasil publik.
4. Ganti hanya nilai yang disebut, jalankan aksi pada baris, tunggu respons atau validasi native, cocokkan hasil lalu muat ulang daftar atau detail. Pada kegagalan, periksa data lama dan jumlah record tidak berubah. Pada keberhasilan, periksa nilai tersimpan setelah refresh. Untuk PHPUnit gunakan kontrak request atau service langsung dengan data setara.
5. Simpan bukti per ID, samarkan identitas, tutup sesi dan bersihkan hanya fixture milik kasus. Verifikasi basis data, file privat serta riwayat memakai PHPUnit pendamping. Jangan menebak teks kesalahan native browser.

## Peta otomasi

Usulan kelas `tests/Browser/Pbi09Test.php`, metode `test_pbi09_NNN` memakai tiga digit akhir ID Dusk. Gunakan selector name untuk field yang tersedia, usulkan `@pbi09-submit`, `@pbi09-row-{id}`, `@pbi09-error-{field}` dan `@pbi09-status` untuk kontrol ambigu. Selector usulan belum dipasang. Untuk KONTROL, pastikan nilai tersimpan tanpa terpotong. Untuk BATAS, jika HTML membatasi panjang, pastikan nilai berlebih tidak dapat dikirim dan cek penolakan server di PHPUnit.

| ID | AC | Prioritas | Layer | Aktor | Prasyarat | Data | Langkah | Ekspektasi | Bukti |
|---|---|---|---|---|---|---|---|---|---|
| DSK-PBI09-001 | DRAF | P1 | Dusk | Seller | Data standar | DRAF tanpa lampiran atau spesifikasi | Simpan lalu cari di daftar dan katalog | Draf milik S, tak terlihat di katalog | UI sebelum dan sesudah |
| DSK-PBI09-002 | TERBIT | P0 | Dusk | Seller | Data standar | Standar | Simpan dan buka detail katalog | Spesifikasi, harga dan stok sesuai | UI sebelum dan sesudah |
| DSK-PBI09-003 | B3 | P0 | Dusk | Seller | Data standar | Kategori terlarang | Coba pilih lalu simpan draf | Pilihan terlarang tidak dapat disimpan | UI sebelum dan sesudah |
| DSK-PBI09-004 | B3 | P0 | PHPUnit | Seller | Data standar | Kategori B3, PUBLISHED | Validasi request | Kategori material ini termasuk limbah B3 yang dilarang pada platform SymbioNusa. | Validasi DB |
| DSK-PBI09-005 | SPEC | P1 | Dusk | Seller | Data standar | Spesifikasi wajib kosong | Publikasikan | Kunci wajib ditandai | UI sebelum dan sesudah |
| DSK-PBI09-006 | SPEC | P1 | Dusk | Seller | Data standar | Ganti kategori A ke B | Isi A, pilih B, cek form | Kebutuhan B berlaku, spesifikasi A tidak menyesatkan | UI sebelum dan sesudah |
| DSK-PBI09-007 | FILE | P1 | Dusk | Seller | Data standar | Tanpa surat | Publikasikan | Surat pernyataan material non-B3 wajib diunggah untuk mempublikasikan listing. | UI sebelum dan sesudah |
| DSK-PBI09-008 | LAB | P1 | Dusk | Seller | Lab wajib | Tanpa sertifikat | Publikasikan | Kategori ini mewajibkan lampiran sertifikat uji laboratorium yang masih berlaku. | UI sebelum dan sesudah |
| DSK-PBI09-009 | LAB | P1 | Dusk | Seller | Lab wajib | Lab.pdf | Publikasikan | Listing tampil | UI sebelum dan sesudah |
| DSK-PBI09-010 | FOTO | P1 | Dusk | Seller | Data standar | Foto kosong | Publikasikan | Catat perilaku nullable, keputusan PM tertunda | UI sebelum dan sesudah |
| DSK-PBI09-011 | FOTO | P1 | Dusk | Seller | Data standar | Tanggal kosong | Unggah foto, simpan | Catat perilaku nullable, keputusan PM tertunda | UI sebelum dan sesudah |
| DSK-PBI09-012 | GANTI | P1 | Dusk | Seller | Belum inspeksi | Foto baru | Ubah lampiran, buka katalog | Hanya versi aktif tampil tanpa klaim terverifikasi | UI sebelum dan sesudah |
| DSK-PBI09-013 | GANTI | P1 | Dusk | Seller | Inspeksi berjalan | Foto baru | Coba ubah | Versi lama tetap aktif | UI sebelum dan sesudah |
| DSK-PBI09-014 | STOK | P1 | Dusk | Seller | Listing aktif | PO mereservasi 200 | Jalankan PBI-05 lalu muat detail | 800 kg tersedia, sekali pengurangan | UI sebelum dan sesudah |
| DSK-PBI09-015 | ARSIP | P1 | Dusk | Seller | Listing belum terikat | Serbuk Uji A | Arsipkan, buka katalog | Hilang dari katalog | UI sebelum dan sesudah |
| DSK-PBI09-016 | MODERASI | P1 | Dusk | Admin | Listing terbit | Serbuk Uji A | Buka /admin/moderasi-listing lalu turunkan | Tidak lagi terbit | UI sebelum dan sesudah |
| DSK-PBI09-017 | AKSES | P1 | Dusk | Seller S2 | Listing S | URL edit | Buka URL dan cek daftar | Tidak dapat mengubah atau melihat di portal Seller | UI sebelum dan sesudah |
| DSK-PBI09-018 | AKSES | P1 | Dusk | Buyer | Data standar | URL buat | Buka URL Seller | Pembuatan tertutup | UI sebelum dan sesudah |
| DSK-PBI09-019 | AKSES | P1 | Dusk | Seller | Data standar | URL moderasi | Buka halaman Admin | Moderasi tertutup | UI sebelum dan sesudah |
| DSK-PBI09-020 | AKSES | P1 | Dusk | Seller | Belum terverifikasi | Listing baru | Buka form buat | Tidak dapat membuat listing | UI sebelum dan sesudah |
| DSK-PBI09-021 | KATALOG | P1 | Dusk | Buyer | S belum terverifikasi | Listing terbit | Cari judul | Tidak tampil | UI sebelum dan sesudah |
| DSK-PBI09-022 | KATALOG | P1 | Dusk | Buyer | Dua kategori | Kategori A | Filter kategori | Hanya hasil kategori A | UI sebelum dan sesudah |
| DSK-PBI09-023 | KATALOG | P1 | Dusk | Buyer | Stok positif | Serbuk Uji | Cari judul parsial | Hasil memuat judul terkait | UI sebelum dan sesudah |
| DSK-PBI09-024 | KATALOG | P1 | Dusk | Buyer | Stok habis | Judul tepat | Cari judul | Tidak tampil | UI sebelum dan sesudah |
| DSK-PBI09-025 | KATALOG | P1 | Dusk | Buyer | Data standar | ZZZ-tidak-ada | Cari lalu hapus pencarian | Hasil kosong lalu daftar kembali | UI sebelum dan sesudah |
| DSK-PBI09-026 | ANGKA | P1 | Dusk | Seller | Form baru | volume_kg 0 | Simpan dan cek detail | Nilai di luar rentang, ditolak | UI sebelum dan sesudah |
| DSK-PBI09-027 | ANGKA | P1 | Dusk | Seller | Form baru | volume_kg 0.01 | Simpan dan cek detail | Nilai tersimpan | UI sebelum dan sesudah |
| DSK-PBI09-028 | ANGKA | P1 | Dusk | Seller | Form baru | harga_per_kg -1 | Simpan dan cek detail | Nilai di luar rentang, ditolak | UI sebelum dan sesudah |
| DSK-PBI09-029 | ANGKA | P1 | Dusk | Seller | Form baru | harga_per_kg 0 | Simpan dan cek detail | Nilai tersimpan | UI sebelum dan sesudah |
| DSK-PBI09-030 | ANGKA | P1 | Dusk | Seller | Form baru | biaya_buang_per_kg -1 | Simpan dan cek detail | Nilai di luar rentang, ditolak | UI sebelum dan sesudah |
| DSK-PBI09-031 | ANGKA | P1 | Dusk | Seller | Form baru | biaya_buang_per_kg 0 | Simpan dan cek detail | Nilai tersimpan | UI sebelum dan sesudah |
| DSK-PBI09-032 | ANGKA | P1 | Dusk | Seller | Edit listing | stok_kg -0.01 | Simpan dan cek detail | Nilai di luar rentang, ditolak | UI sebelum dan sesudah |
| DSK-PBI09-033 | ANGKA | P1 | Dusk | Seller | Edit listing | stok_kg 0 | Simpan dan cek detail | Nilai tersimpan | UI sebelum dan sesudah |
| DSK-PBI09-034 | ANGKA | P1 | Dusk | Seller | Edit listing | stok_kg 1000 | Simpan dan cek detail | Nilai tersimpan | UI sebelum dan sesudah |
| DSK-PBI09-035 | ANGKA | P1 | Dusk | Seller | Edit listing | stok_kg 1000.01 | Simpan dan cek detail | Nilai di luar rentang, ditolak | UI sebelum dan sesudah |
| DSK-PBI09-036 | WAJIB | P2 | Dusk | Seller | Listing baru | judul = kosong | Isi form standar, ganti judul, publikasikan | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI09-037 | KONTROL | P2 | Dusk | Seller | Listing baru | judul = 255 karakter valid | Isi form standar, ganti judul, publikasikan | Nilai diterima pada batas panjang | Field dan hasil simpan |
| DSK-PBI09-038 | BATAS | P2 | PHPUnit | Seller | Listing baru | judul = 256 karakter | Isi form standar, ganti judul, publikasikan | Tidak menerima nilai melebihi 255 karakter | Respons dan DB |
| DSK-PBI09-039 | WAJIB | P2 | Dusk | Seller | Listing baru | categories_id_categories = kosong | Isi form standar, ganti categories_id_categories, publikasikan | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI09-040 | WAJIB | P2 | Dusk | Seller | Listing baru | volume_kg = kosong | Isi form standar, ganti volume_kg, publikasikan | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI09-041 | WAJIB | P2 | Dusk | Seller | Listing baru | harga_per_kg = kosong | Isi form standar, ganti harga_per_kg, publikasikan | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI09-042 | WAJIB | P2 | Dusk | Seller | Listing baru | lokasi = kosong | Isi form standar, ganti lokasi, publikasikan | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI09-043 | KONTROL | P2 | Dusk | Seller | Listing baru | lokasi = 255 karakter valid | Isi form standar, ganti lokasi, publikasikan | Nilai diterima pada batas panjang | Field dan hasil simpan |
| DSK-PBI09-044 | BATAS | P2 | PHPUnit | Seller | Listing baru | lokasi = 256 karakter | Isi form standar, ganti lokasi, publikasikan | Tidak menerima nilai melebihi 255 karakter | Respons dan DB |
| DSK-PBI09-045 | KONTROL | P2 | Dusk | Seller | Listing baru | metode_buang_sebelumnya = 100 karakter valid | Isi form standar, ganti metode_buang_sebelumnya, publikasikan | Nilai diterima pada batas panjang | Field dan hasil simpan |
| DSK-PBI09-046 | BATAS | P2 | PHPUnit | Seller | Listing baru | metode_buang_sebelumnya = 101 karakter | Isi form standar, ganti metode_buang_sebelumnya, publikasikan | Tidak menerima nilai melebihi 100 karakter | Respons dan DB |
| DSK-PBI09-047 | WAJIB | P2 | Dusk | Seller | Edit listing | stok_kg = kosong | Isi form standar, ganti stok_kg, simpan | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI09-048 | FILE | P2 | Dusk | Seller | Form baru | surat_non_b3 = JPG 100 KiB | Pilih berkas asli, publikasikan | Lampiran terkait dengan data yang benar dan dapat dibaca pemilik | Respons dan metadata file |
| DSK-PBI09-049 | FILE | P2 | Dusk | Seller | Form baru | surat_non_b3 = PNG 100 KiB | Pilih berkas asli, publikasikan | Lampiran terkait dengan data yang benar dan dapat dibaca pemilik | Respons dan metadata file |
| DSK-PBI09-050 | FILE | P2 | Dusk | Seller | Form baru | surat_non_b3 = JPEG 100 KiB | Pilih berkas asli, publikasikan | Lampiran terkait dengan data yang benar dan dapat dibaca pemilik | Respons dan metadata file |
| DSK-PBI09-051 | FILE | P2 | Dusk | Seller | Form baru | surat_non_b3 = PDF 5120 KiB | Pilih berkas asli, publikasikan | Lampiran terkait dengan data yang benar dan dapat dibaca pemilik | Respons dan metadata file |
| DSK-PBI09-052 | FILE | P2 | Dusk | Seller | Form baru | surat_non_b3 = PNG 5121 KiB | Pilih berkas asli, publikasikan | Format atau ukuran ditolak, tidak ada lampiran baru | Respons dan metadata file |
| DSK-PBI09-053 | FILE | P2 | Dusk | Seller | Form baru | surat_non_b3 = TXT 1 KiB | Pilih berkas asli, publikasikan | Format atau ukuran ditolak, tidak ada lampiran baru | Respons dan metadata file |
| DSK-PBI09-054 | FILE | P2 | Dusk | Seller | Form baru | foto_sampel = JPG 100 KiB | Pilih berkas asli, publikasikan | Lampiran terkait dengan data yang benar dan dapat dibaca pemilik | Respons dan metadata file |
| DSK-PBI09-055 | FILE | P2 | Dusk | Seller | Form baru | foto_sampel = PNG 100 KiB | Pilih berkas asli, publikasikan | Lampiran terkait dengan data yang benar dan dapat dibaca pemilik | Respons dan metadata file |
| DSK-PBI09-056 | FILE | P2 | Dusk | Seller | Form baru | foto_sampel = JPEG 100 KiB | Pilih berkas asli, publikasikan | Lampiran terkait dengan data yang benar dan dapat dibaca pemilik | Respons dan metadata file |
| DSK-PBI09-057 | FILE | P2 | Dusk | Seller | Form baru | foto_sampel = JPG 5120 KiB | Pilih berkas asli, publikasikan | Lampiran terkait dengan data yang benar dan dapat dibaca pemilik | Respons dan metadata file |
| DSK-PBI09-058 | FILE | P2 | Dusk | Seller | Form baru | foto_sampel = PNG 5121 KiB | Pilih berkas asli, publikasikan | Format atau ukuran ditolak, tidak ada lampiran baru | Respons dan metadata file |
| DSK-PBI09-059 | FILE | P2 | Dusk | Seller | Form baru | foto_sampel = TXT 1 KiB | Pilih berkas asli, publikasikan | Format atau ukuran ditolak, tidak ada lampiran baru | Respons dan metadata file |
| DSK-PBI09-060 | FILE | P2 | Dusk | Seller | Form baru | foto_sampel = PDF 50 KiB | Pilih berkas asli, publikasikan | Format atau ukuran ditolak, tidak ada lampiran baru | Respons dan metadata file |
| DSK-PBI09-061 | FILE | P2 | Dusk | Seller | Lab wajib | sertifikat_lab = JPG 100 KiB | Pilih berkas asli, publikasikan | Lampiran terkait dengan data yang benar dan dapat dibaca pemilik | Respons dan metadata file |
| DSK-PBI09-062 | FILE | P2 | Dusk | Seller | Lab wajib | sertifikat_lab = PNG 100 KiB | Pilih berkas asli, publikasikan | Lampiran terkait dengan data yang benar dan dapat dibaca pemilik | Respons dan metadata file |
| DSK-PBI09-063 | FILE | P2 | Dusk | Seller | Lab wajib | sertifikat_lab = JPEG 100 KiB | Pilih berkas asli, publikasikan | Lampiran terkait dengan data yang benar dan dapat dibaca pemilik | Respons dan metadata file |
| DSK-PBI09-064 | FILE | P2 | Dusk | Seller | Lab wajib | sertifikat_lab = PDF 5120 KiB | Pilih berkas asli, publikasikan | Lampiran terkait dengan data yang benar dan dapat dibaca pemilik | Respons dan metadata file |
| DSK-PBI09-065 | FILE | P2 | Dusk | Seller | Lab wajib | sertifikat_lab = PNG 5121 KiB | Pilih berkas asli, publikasikan | Format atau ukuran ditolak, tidak ada lampiran baru | Respons dan metadata file |
| DSK-PBI09-066 | FILE | P2 | Dusk | Seller | Lab wajib | sertifikat_lab = TXT 1 KiB | Pilih berkas asli, publikasikan | Format atau ukuran ditolak, tidak ada lampiran baru | Respons dan metadata file |

## Arahan agen untuk tahap implementasi terpisah

Baca sumber di atas, cocokkan ulang revisi, dan mulai dari ID P0. Bentuk fixture independen sesuai prosedur. Cocokkan tiap ekspektasi terhadap tampilan dan kontrak server, catat selisih ke PM sebelum mengubah perilaku bisnis. Pertahankan tes pendamping. Laporkan ID yang dikerjakan, bukti, ID terhalang, serta kebutuhan koordinasi Haris.
