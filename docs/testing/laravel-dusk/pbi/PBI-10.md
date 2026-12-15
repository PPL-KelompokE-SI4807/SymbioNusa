# PBI-10 · Jadwal pasokan berkala

Haris · PR #31 terintegrasi di staging `59c6b0d` · Skenario belum dijalankan.

## Jejak kebutuhan dan implementasi

Acuan bisnis di `docs/design/Proposal_SymbioNusa_lengkap.md`, baris PBI-10. Kode AC di tabel adalah pengelompokan lokal untuk penelusuran. Periksa rute di `routes/web.php`, request di `app/Http/Requests`, policy di `app/Policies`, service di `app/Services`, tampilan di `resources/views` dan tes pendamping di `tests/Feature`.

Seller/SupplyScheduleController, SupplySchedulePolicy, StoreSupplyScheduleRequest, UpdateSupplyScheduleRequest, Concerns/ValidatesSupplySchedule, SupplySchedule/SupplyScheduleService, SupplyScheduleTest. Tampilan seller/schedules/_form, index dan catalog/show di cabang Haris.

**Prasyarat dan risiko.** Rute `seller/jadwal-pasokan` dan komponen fitur tersedia di staging sejak PR #31. Verifikasi input dan ekspektasi pada checkout yang dipakai karena skenario awal disusun saat PR masih terbuka. Tinjau regresi volume NULL, batas kolom dan katalog Buyer di `SupplyScheduleTest.php`. Minta keputusan PM jika aturan untuk interval yang saling lepas tetapi masing-masing memotong interval baru masih ambigu.

## Prosedur untuk setiap ID

1. Siapkan transaksi atau entitas baru per ID, terpisah dari suite lain. Gunakan pasangan Seller S dan Buyer B terverifikasi, perusahaan pembanding S2 dan B2. T berarti hari eksekusi WIB.
2. Data standar jika tidak diganti pada baris kasus — Listing L terbit 1000 kg, mingguan, 100 kg, mulai T dan selesai T+14, belum ada jadwal lain.
3. Masuk dengan aktor kasus dan cocokkan peran aktif. Buka /seller/jadwal-pasokan/buat, pilih L, frekuensi, volume, tanggal mulai dan akhir. Simpan, buka kalender bulan terkait, pilih tanggal dan bandingkan proyeksi.
4. Ganti hanya nilai yang disebut, jalankan aksi pada baris, tunggu respons atau validasi native, cocokkan hasil lalu muat ulang daftar atau detail. Pada kegagalan, periksa data lama dan jumlah record tidak berubah. Pada keberhasilan, periksa nilai tersimpan setelah refresh. Untuk PHPUnit gunakan kontrak request atau service langsung dengan data setara.
5. Simpan bukti per ID, samarkan identitas, tutup sesi dan bersihkan hanya fixture milik kasus. Verifikasi basis data, file privat serta riwayat memakai PHPUnit pendamping. Jangan menebak teks kesalahan native browser.

## Peta otomasi

Usulan kelas `tests/Browser/Pbi10Test.php`, metode `test_pbi10_NNN` memakai tiga digit akhir ID Dusk. Gunakan selector name untuk field yang tersedia, usulkan `@pbi10-submit`, `@pbi10-row-{id}`, `@pbi10-error-{field}` dan `@pbi10-status` untuk kontrol ambigu. Selector usulan belum dipasang. Untuk KONTROL, pastikan nilai tersimpan tanpa terpotong. Untuk BATAS, jika HTML membatasi panjang, pastikan nilai berlebih tidak dapat dikirim dan cek penolakan server di PHPUnit.

| ID | AC | Prioritas | Layer | Aktor | Prasyarat | Data | Langkah | Ekspektasi | Bukti |
|---|---|---|---|---|---|---|---|---|---|
| DSK-PBI10-001 | BUAT | P0 | Dusk | Seller | Data standar | Mingguan | Simpan lalu cek kalender | T, T+7, T+14 total 300 kg | UI sebelum dan sesudah |
| DSK-PBI10-002 | BUAT | P1 | Dusk | Seller | Data standar | Bulanan T sampai T | Simpan lalu cek kalender | Satu kejadian 100 kg | UI sebelum dan sesudah |
| DSK-PBI10-003 | BULAN | P1 | Dusk | Seller | Jam fixture 1 Januari 2027 | 31 Januari sampai 31 Maret 2027 | Simpan bulanan dan cek tiga bulan | 31 Jan, 28 Feb, 31 Mar masing-masing 100 kg | UI sebelum dan sesudah |
| DSK-PBI10-004 | BULAN | P2 | PHPUnit | Seller | Jam fixture 1 Januari 2028 | 31 Januari sampai 31 Maret 2028 | Hitung kejadian bulanan | 29 Februari muncul, 31 Maret tetap | Daftar tanggal |
| DSK-PBI10-005 | PROYEKSI | P1 | Dusk | Seller | T awal bulan | Mingguan standar | Buka proyeksi tiga bulan | 300 kg bulan pertama, 0 untuk dua berikutnya | UI sebelum dan sesudah |
| DSK-PBI10-006 | NAV | P1 | Dusk | Seller | Data standar | Lintas bulan | Maju satu bulan lalu kembali | Kejadian dan bulan semula konsisten | UI sebelum dan sesudah |
| DSK-PBI10-007 | TANGGAL | P1 | Dusk | Seller | Data standar | Mulai kemarin | Simpan | Tanggal mulai tidak boleh sebelum hari ini. | UI sebelum dan sesudah |
| DSK-PBI10-008 | TANGGAL | P1 | Dusk | Seller | Data standar | Mulai T+1, selesai T | Simpan | Tanggal selesai harus sama dengan atau setelah tanggal mulai. | UI sebelum dan sesudah |
| DSK-PBI10-009 | TANGGAL | P1 | Dusk | Seller | Data standar | Tanpa selesai | Simpan lalu buka bulan depan | Jadwal tetap berulang | UI sebelum dan sesudah |
| DSK-PBI10-010 | TANGGAL | P2 | PHPUnit | Seller | Data standar | 31 Februari | Validasi tanggal saat edit | Error validasi, bukan 500 | Respons |
| DSK-PBI10-011 | KAPASITAS | P0 | Dusk | Seller | 700 kg aktif T sampai T+7 | 300 kg mulai T+7 | Simpan | Total 1000 diterima | UI sebelum dan sesudah |
| DSK-PBI10-012 | KAPASITAS | P0 | Dusk | Seller | 700 kg aktif T sampai T+7 | 300.01 kg mulai T+7 | Simpan | Ditolak, sisa kuota 300 kg | UI sebelum dan sesudah |
| DSK-PBI10-013 | KAPASITAS | P1 | Dusk | Seller | 700 kg aktif T sampai T+7 | 900 kg mulai T+8 | Simpan | Tidak tumpang tindih, diterima | UI sebelum dan sesudah |
| DSK-PBI10-014 | KAPASITAS | P1 | Dusk | Seller | 700 kg dihentikan | 900 kg | Simpan | Jadwal berhenti tidak mengurangi kuota | UI sebelum dan sesudah |
| DSK-PBI10-015 | KAPASITAS | P1 | PHPUnit | Seller | Dua sesi tanpa jadwal | 600 kg per sesi | Simpan bersamaan di dua koneksi | Total akhir tidak melampaui 1000 kg | Transaksi DB |
| DSK-PBI10-016 | UBAH | P1 | Dusk | Seller | Jadwal sendiri 900 kg | 950 kg | Edit volume dan simpan | Nilai lama dikecualikan, 950 diterima | UI sebelum dan sesudah |
| DSK-PBI10-017 | UBAH | P0 | Dusk | Seller | PO telah memesan 50 kg | Ubah ke bulanan 200 | Simpan, buka PO lama | PO tetap 50 kg | UI sebelum dan sesudah |
| DSK-PBI10-018 | STOP | P1 | Dusk | Seller | Aktif | Batal | Buka dialog penghentian lalu batal | Tetap aktif | UI sebelum dan sesudah |
| DSK-PBI10-019 | STOP | P1 | Dusk | Seller | Aktif | Setuju | Konfirmasi lalu buka edit | Berhenti dan tidak dapat diubah | UI sebelum dan sesudah |
| DSK-PBI10-020 | KATALOG | P1 | Dusk | Buyer | Aktif | L | Buka detail katalog | Frekuensi dan volume sesuai | UI sebelum dan sesudah |
| DSK-PBI10-021 | KATALOG | P1 | Dusk | Buyer | Berakhir kemarin | L | Buka detail katalog | Jadwal tidak aktif | UI sebelum dan sesudah |
| DSK-PBI10-022 | RIWAYAT | P1 | Dusk | Seller | Berakhir kemarin | Bulan lalu | Buka kalender lampau | Kejadian historis terjaga | UI sebelum dan sesudah |
| DSK-PBI10-023 | AKSES | P1 | Dusk | Seller | L diarsipkan | L | Coba pilih dan simpan | Tidak dapat dikaitkan | UI sebelum dan sesudah |
| DSK-PBI10-024 | AKSES | P1 | Dusk | Buyer | Data standar | URL buat | Buka URL Seller | Tidak dapat membuat jadwal | UI sebelum dan sesudah |
| DSK-PBI10-025 | AKSES | P1 | Dusk | Seller S2 | Jadwal S | URL ubah | Buka URL S | Tidak dapat mengubah jadwal | UI sebelum dan sesudah |
| DSK-PBI10-026 | AKSES | P1 | Dusk | Seller | Belum terverifikasi | L | Buka form | Tidak dapat membuat jadwal | UI sebelum dan sesudah |
| DSK-PBI10-027 | VOLUME | P1 | Dusk | Seller | Data standar | 0 kg | Simpan jadwal | Volume per periode minimal 0,01 kg. | UI sebelum dan sesudah |
| DSK-PBI10-028 | VOLUME | P1 | Dusk | Seller | Data standar | 0.01 kg | Simpan jadwal | Volume tampil sesuai nilai | UI sebelum dan sesudah |
| DSK-PBI10-029 | VOLUME | P1 | Dusk | Seller | Data standar | 999.99 kg | Simpan jadwal | Volume tampil sesuai nilai | UI sebelum dan sesudah |
| DSK-PBI10-030 | VOLUME | P1 | Dusk | Seller | Data standar | 1000 kg | Simpan jadwal | Volume tampil sesuai nilai | UI sebelum dan sesudah |
| DSK-PBI10-031 | VOLUME | P1 | Dusk | Seller | Data standar | 1000.01 kg | Simpan jadwal | Melebihi kapasitas, ditolak | UI sebelum dan sesudah |
| DSK-PBI10-032 | WAJIB | P2 | Dusk | Seller | Listing L | listings_id_listings = kosong | Isi form standar, ganti listings_id_listings, simpan | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI10-033 | WAJIB | P2 | Dusk | Seller | Listing L | frekuensi = kosong | Isi form standar, ganti frekuensi, simpan | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI10-034 | WAJIB | P2 | Dusk | Seller | Listing L | volume_per_periode_kg = kosong | Isi form standar, ganti volume_per_periode_kg, simpan | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI10-035 | WAJIB | P2 | Dusk | Seller | Listing L | mulai = kosong | Isi form standar, ganti mulai, simpan | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |

## Arahan agen untuk tahap implementasi terpisah

Baca sumber di atas, cocokkan ulang revisi, dan mulai dari ID P0. Bentuk fixture independen sesuai prosedur. Cocokkan tiap ekspektasi terhadap tampilan dan kontrak server, catat selisih ke PM sebelum mengubah perilaku bisnis. Pertahankan tes pendamping. Laporkan ID yang dikerjakan, bukti, ID terhalang, serta kebutuhan koordinasi Haris.
