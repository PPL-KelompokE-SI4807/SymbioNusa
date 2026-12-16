# PBI-12 · Penerimaan dan realisasi tonase

Inaya · origin/staging ddabd60 · Semua skenario direncanakan, belum dijalankan.

## Jejak kebutuhan dan implementasi

Acuan bisnis di `docs/design/Proposal_SymbioNusa_lengkap.md`, baris PBI-12. Kode AC di tabel adalah pengelompokan lokal untuk penelusuran. Periksa rute di `routes/web.php`, request di `app/Http/Requests`, policy di `app/Policies`, service di `app/Services`, tampilan di `resources/views` dan tes pendamping di `tests/Feature`.

GoodsReceiptController, GoodsReceiptPolicy, GoodsReceiptRequest, GoodsReceipt/ToleranceEvaluator::evaluate, maxTotalWeightKg, maxMoisturePercent, Models/GoodsReceipt, GoodsReceiptTest dan goods-receipts/form. PBI-11 memasok manifes, PBI-13 menerima sengketa.

**Risiko dan keputusan PM.** Nilai 1050,01 harus memakai kiriman misalnya 1020 kg agar lolos validasi total 1071 kg. Cabang Inaya 8f775db memiliki tes lanjutan impact_logs, cek dependensi PBI-03. Bekukan jam server saat menguji batas 24 jam.

## Prosedur untuk setiap ID

1. Siapkan transaksi atau entitas baru per ID, terpisah dari suite lain. Gunakan pasangan Seller S dan Buyer B terverifikasi, perusahaan pembanding S2 dan B2. T berarti hari eksekusi WIB.
2. Data standar jika tidak diganti pada baris kasus — PO 1000 kg × Rp2000, toleransi 5%, kadar air 12% + 2 poin. Manifes TIBA 1000 kg. Diterima 1000 kg, ditolak 0 kg, air 10%, kondisi valid. Batas total timbangan = kiriman × 1,05. Nota = (diterima − 1000) × 2000, invoice asal tetap.
3. Masuk dengan aktor kasus dan cocokkan peran aktif. Buka /penerimaan/catat, pilih manifes, isi berat diterima, berat ditolak, kadar air, pilih kondisi, isi catatan. Bandingkan pratinjau dengan baris sebelum menyimpan, lalu buka detail dan PO.
4. Ganti hanya nilai yang disebut, jalankan aksi pada baris, tunggu respons atau validasi native, cocokkan hasil lalu muat ulang daftar atau detail. Pada kegagalan, periksa data lama dan jumlah record tidak berubah. Pada keberhasilan, periksa nilai tersimpan setelah refresh. Untuk PHPUnit gunakan kontrak request atau service langsung dengan data setara.
5. Simpan bukti per ID, samarkan identitas, tutup sesi dan bersihkan hanya fixture milik kasus. Verifikasi basis data, file privat serta riwayat memakai PHPUnit pendamping. Jangan menebak teks kesalahan native browser.

## Peta otomasi

Usulan kelas `tests/Browser/Pbi12Test.php`, metode `test_pbi12_NNN` memakai tiga digit akhir ID Dusk. Gunakan selector name untuk field yang tersedia, usulkan `@pbi12-submit`, `@pbi12-row-{id}`, `@pbi12-error-{field}` dan `@pbi12-status` untuk kontrol ambigu. Selector usulan belum dipasang. Untuk KONTROL, pastikan nilai tersimpan tanpa terpotong. Untuk BATAS, jika HTML membatasi panjang, pastikan nilai berlebih tidak dapat dikirim dan cek penolakan server di PHPUnit.

| ID | AC | Prioritas | Layer | Aktor | Prasyarat | Data | Langkah | Ekspektasi | Bukti |
|---|---|---|---|---|---|---|---|---|---|
| DSK-PBI12-001 | NORMAL | P0 | Dusk | Buyer | Data standar | 1000 kg | Simpan, periksa PO dan invoice | SELESAI, tanpa nota, tidak ada tiket | UI sebelum dan sesudah |
| DSK-PBI12-002 | AIR | P1 | Dusk | Buyer | Data standar | Kosong | Simpan tanpa air | Wajib ketika PO menetapkan batas | UI sebelum dan sesudah |
| DSK-PBI12-003 | AIR | P1 | Dusk | Buyer | PO tanpa batas air | Kosong | Simpan tanpa air | SELESAI | UI sebelum dan sesudah |
| DSK-PBI12-004 | GABUNG | P1 | Dusk | Buyer | Data standar | 949 kg, air 15% | Simpan dan buka sengketa | Satu tiket SELISIH_TONASE, kedua penyebab tercatat | UI sebelum dan sesudah |
| DSK-PBI12-005 | SNAPSHOT | P1 | Dusk | Buyer | Kategori diubah ke 2% setelah PO | 960 kg | Simpan dan cek nota | Batas PO lama dipakai, SELESAI, −Rp80000 | UI sebelum dan sesudah |
| DSK-PBI12-006 | ULANG | P1 | Dusk | Buyer | Sudah tercatat | Manifes lama | Buka form baru | Tidak dapat dicatat ulang | UI sebelum dan sesudah |
| DSK-PBI12-007 | GATE | P1 | Dusk | Buyer | Belum tiba | Manifes dalam perjalanan | Buka pilihan | Tidak tersedia | UI sebelum dan sesudah |
| DSK-PBI12-008 | KOREKSI | P0 | Dusk | Buyer | Sengketa otomatis umur 23:59 | 949 menjadi 960 kg | Koreksi lalu periksa tiket | Otomatis ditarik, PO SELESAI, nota −Rp80000 | UI sebelum dan sesudah |
| DSK-PBI12-009 | KOREKSI | P1 | PHPUnit | Buyer | Tepat 24 jam | 1000 menjadi 990 kg | Uji batas waktu model | Koreksi diizinkan | Jam dan DB |
| DSK-PBI12-010 | KOREKSI | P1 | Dusk | Buyer | 24 jam 1 detik | 990 kg | Buka URL koreksi | Koreksi ditolak | UI sebelum dan sesudah |
| DSK-PBI12-011 | KOREKSI | P1 | Dusk | Buyer | Sudah ada putusan | Usia 1 jam | Buka URL koreksi | Koreksi ditolak | UI sebelum dan sesudah |
| DSK-PBI12-012 | KOREKSI | P1 | Dusk | Buyer | PO SELESAI | 1000 menjadi 940 kg | Periksa pratinjau dan simpan | Ditolak, PO tetap SELESAI | UI sebelum dan sesudah |
| DSK-PBI12-013 | DAMPAK | P1 | PHPUnit | Buyer | PBI-03 terintegrasi | 980 kg | Simpan lalu periksa log | Tonase aktual 0,98 ton, satu entri untuk PO | impact_logs |
| DSK-PBI12-014 | AKSES | P1 | Dusk | Buyer B2 | Penerimaan B | URL detail | Buka URL | Data tertutup | UI sebelum dan sesudah |
| DSK-PBI12-015 | AKSES | P1 | Dusk | Seller | Penerimaan B | URL detail | Buka detail | Baca saja | UI sebelum dan sesudah |
| DSK-PBI12-016 | AKSES | P1 | Dusk | Admin | Penerimaan B | URL detail | Buka detail | Baca saja | UI sebelum dan sesudah |
| DSK-PBI12-017 | TONASE | P0 | Dusk | Buyer | Kiriman 1020 kg | Diterima 0 kg | Simpan, cek PO dan tiket | SENGKETA, tiket SELISIH_TONASE | UI sebelum dan sesudah |
| DSK-PBI12-018 | TONASE | P0 | Dusk | Buyer | Kiriman 1020 kg | Diterima 949.99 kg | Simpan, cek PO dan tiket | SENGKETA, tiket SELISIH_TONASE | UI sebelum dan sesudah |
| DSK-PBI12-019 | TONASE | P0 | Dusk | Buyer | Kiriman 1020 kg | Diterima 950 kg | Simpan, cek PO dan tiket | SELESAI, nota Rp-100000 | UI sebelum dan sesudah |
| DSK-PBI12-020 | TONASE | P0 | Dusk | Buyer | Kiriman 1020 kg | Diterima 950.01 kg | Simpan, cek PO dan tiket | SELESAI, nota Rp-99980 | UI sebelum dan sesudah |
| DSK-PBI12-021 | TONASE | P0 | Dusk | Buyer | Kiriman 1020 kg | Diterima 1049.99 kg | Simpan, cek PO dan tiket | SELESAI, nota Rp99980 | UI sebelum dan sesudah |
| DSK-PBI12-022 | TONASE | P0 | Dusk | Buyer | Kiriman 1020 kg | Diterima 1050 kg | Simpan, cek PO dan tiket | SELESAI, nota Rp100000 | UI sebelum dan sesudah |
| DSK-PBI12-023 | TONASE | P0 | Dusk | Buyer | Kiriman 1020 kg | Diterima 1050.01 kg | Simpan, cek PO dan tiket | SENGKETA, tiket SELISIH_TONASE | UI sebelum dan sesudah |
| DSK-PBI12-024 | AIR | P1 | Dusk | Buyer | Data standar | Air -0.01% | Simpan, cek PO dan tiket | Ditolak, di luar 0–100 | UI sebelum dan sesudah |
| DSK-PBI12-025 | AIR | P1 | Dusk | Buyer | Data standar | Air 0% | Simpan, cek PO dan tiket | SELESAI, tanpa tiket | UI sebelum dan sesudah |
| DSK-PBI12-026 | AIR | P1 | Dusk | Buyer | Data standar | Air 13.99% | Simpan, cek PO dan tiket | SELESAI, tanpa tiket | UI sebelum dan sesudah |
| DSK-PBI12-027 | AIR | P1 | Dusk | Buyer | Data standar | Air 14% | Simpan, cek PO dan tiket | SELESAI, tanpa tiket | UI sebelum dan sesudah |
| DSK-PBI12-028 | AIR | P1 | Dusk | Buyer | Data standar | Air 14.01% | Simpan, cek PO dan tiket | SENGKETA, tiket KADAR_AIR | UI sebelum dan sesudah |
| DSK-PBI12-029 | AIR | P1 | Dusk | Buyer | Data standar | Air 100% | Simpan, cek PO dan tiket | SENGKETA, tiket KADAR_AIR | UI sebelum dan sesudah |
| DSK-PBI12-030 | AIR | P1 | Dusk | Buyer | Data standar | Air 100.01% | Simpan, cek PO dan tiket | Ditolak, di luar 0–100 | UI sebelum dan sesudah |
| DSK-PBI12-031 | TOTAL | P1 | Dusk | Buyer | Data standar | 1000 diterima + 49.99 ditolak | Simpan, cek PO | SELESAI, tidak ada nota | UI sebelum dan sesudah |
| DSK-PBI12-032 | TOTAL | P1 | Dusk | Buyer | Data standar | 1000 diterima + 50 ditolak | Simpan, cek PO | SELESAI, tidak ada nota | UI sebelum dan sesudah |
| DSK-PBI12-033 | TOTAL | P1 | Dusk | Buyer | Data standar | 1000 diterima + 50.01 ditolak | Simpan, cek PO | Jumlah melebihi batas 1050, penyimpanan ditolak | UI sebelum dan sesudah |
| DSK-PBI12-034 | VALIDASI | P1 | Dusk | Buyer | Data standar | Diterima −0.01 | Simpan | Berat diterima tidak boleh negatif. | UI sebelum dan sesudah |
| DSK-PBI12-035 | VALIDASI | P1 | Dusk | Buyer | Data standar | Ditolak −0.01 | Simpan | Berat ditolak tidak boleh negatif. | UI sebelum dan sesudah |
| DSK-PBI12-036 | WAJIB | P2 | Dusk | Buyer | Manifes tiba | shipments_manifests_id_shipment_manifest = kosong | Isi form standar, ganti shipments_manifests_id_shipment_manifest, simpan | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI12-037 | WAJIB | P2 | Dusk | Buyer | Manifes tiba | berat_diterima_kg = kosong | Isi form standar, ganti berat_diterima_kg, simpan | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI12-038 | WAJIB | P2 | Dusk | Buyer | Manifes tiba | kondisi = kosong | Isi form standar, ganti kondisi, simpan | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI12-039 | KONTROL | P2 | Dusk | Buyer | Manifes tiba | catatan = 255 karakter valid | Isi form standar, ganti catatan, simpan | Nilai diterima pada batas panjang | Field dan hasil simpan |
| DSK-PBI12-040 | BATAS | P2 | PHPUnit | Buyer | Manifes tiba | catatan = 256 karakter | Isi form standar, ganti catatan, simpan | Tidak menerima nilai melebihi 255 karakter | Respons dan DB |

## Arahan agen untuk tahap implementasi terpisah

Baca sumber di atas, cocokkan ulang revisi, dan mulai dari ID P0. Bentuk fixture independen sesuai prosedur. Cocokkan tiap ekspektasi terhadap tampilan dan kontrak server, catat selisih ke PM sebelum mengubah perilaku bisnis. Pertahankan tes pendamping. Laporkan ID yang dikerjakan, bukti, ID terhalang, serta kebutuhan koordinasi Inaya.
