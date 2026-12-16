# PBI-11 · Pengiriman dan manifes angkut

Inaya · origin/staging ddabd60 · Semua skenario direncanakan, belum dijalankan.

## Jejak kebutuhan dan implementasi

Acuan bisnis di `docs/design/Proposal_SymbioNusa_lengkap.md`, baris PBI-11. Kode AC di tabel adalah pengelompokan lokal untuk penelusuran. Periksa rute di `routes/web.php`, request di `app/Http/Requests`, policy di `app/Policies`, service di `app/Services`, tampilan di `resources/views` dan tes pendamping di `tests/Feature`.

ShipmentController, ShipmentDocumentController, ShipmentManifestPolicy, ShipmentRequest, Shipment/ShipmentService, ShipmentManifestTest, shipments/form, show dan manifest. PBI-07 dan 17 menentukan kelayakan, PBI-12 memakai pengiriman tiba.

**Risiko dan keputusan PM.** Hindari menyamakan status kiriman DALAM_PERJALANAN dengan status PO DALAM_PENGIRIMAN. Policy saat ini mengizinkan Inspector membaca semua pengiriman. Tinjau cakupan tersebut bersama PM.

## Prosedur untuk setiap ID

1. Siapkan transaksi atau entitas baru per ID, terpisah dari suite lain. Gunakan pasangan Seller S dan Buyer B terverifikasi, perusahaan pembanding S2 dan B2. T berarti hari eksekusi WIB.
2. Data standar jika tidak diganti pada baris kasus — PO DIBAYAR 1000 kg ±5%, dokumen disetujui. Truk, D 1234 ABC, Rudi, T+1 pukul 08.00 WIB, Bandung–Bekasi, 1000 kg, surat jalan opsional.
3. Masuk dengan aktor kasus dan cocokkan peran aktif. Buka /pengiriman/buat, pilih PO, isi kendaraan, sopir, waktu, rute dan berat. Periksa pratinjau, tambah dokumen bila diminta, pilih aksi draf atau terbitkan. Untuk aksi lanjutan buka /pengiriman/{shipment}.
4. Ganti hanya nilai yang disebut, jalankan aksi pada baris, tunggu respons atau validasi native, cocokkan hasil lalu muat ulang daftar atau detail. Pada kegagalan, periksa data lama dan jumlah record tidak berubah. Pada keberhasilan, periksa nilai tersimpan setelah refresh. Untuk PHPUnit gunakan kontrak request atau service langsung dengan data setara.
5. Simpan bukti per ID, samarkan identitas, tutup sesi dan bersihkan hanya fixture milik kasus. Verifikasi basis data, file privat serta riwayat memakai PHPUnit pendamping. Jangan menebak teks kesalahan native browser.

## Peta otomasi

Usulan kelas `tests/Browser/Pbi11Test.php`, metode `test_pbi11_NNN` memakai tiga digit akhir ID Dusk. Gunakan selector name untuk field yang tersedia, usulkan `@pbi11-submit`, `@pbi11-row-{id}`, `@pbi11-error-{field}` dan `@pbi11-status` untuk kontrol ambigu. Selector usulan belum dipasang. Untuk KONTROL, pastikan nilai tersimpan tanpa terpotong. Untuk BATAS, jika HTML membatasi panjang, pastikan nilai berlebih tidak dapat dikirim dan cek penolakan server di PHPUnit.

| ID | AC | Prioritas | Layer | Aktor | Prasyarat | Data | Langkah | Ekspektasi | Bukti |
|---|---|---|---|---|---|---|---|---|---|
| DSK-PBI11-001 | DRAF | P1 | Dusk | Seller | Data standar | surat.pdf | Simpan draf, buka detail | Draf dengan satu surat, PO tetap DIBAYAR | UI sebelum dan sesudah |
| DSK-PBI11-002 | EDIT | P1 | Dusk | Seller | Draf | Bekasi–Bogor | Ubah rute lalu simpan | Rute baru tampil | UI sebelum dan sesudah |
| DSK-PBI11-003 | BATAL | P1 | Dusk | Seller | Draf | Pembatalan | Batalkan lalu buka form buat | PO tersedia lagi | UI sebelum dan sesudah |
| DSK-PBI11-004 | TERBIT | P0 | Dusk | Seller | Draf | 1000 | Terbitkan dan cek PO | Nomor MNF unik, PO DALAM_PENGIRIMAN dan satu riwayat | UI sebelum dan sesudah |
| DSK-PBI11-005 | TERBIT | P0 | Dusk | Seller | Data standar | 1000 | Simpan dan terbitkan langsung | Satu manifes, status DALAM_PERJALANAN | UI sebelum dan sesudah |
| DSK-PBI11-006 | GATE | P0 | Dusk | Seller | Belum dibayar, dokumen disetujui | PO | Buka pilihan order | PO tidak tersedia | UI sebelum dan sesudah |
| DSK-PBI11-007 | GATE | P0 | Dusk | Seller | Dibayar, verifikasi ditolak | PO | Buka pilihan order | PO tidak tersedia | UI sebelum dan sesudah |
| DSK-PBI11-008 | GATE | P1 | Dusk | Seller | Belum dibayar, dokumen menunggu | PO | Buka pilihan order | PO tidak tersedia | UI sebelum dan sesudah |
| DSK-PBI11-009 | GATE | P1 | Dusk | Seller | Verifikasi dibatalkan sesudah draf | PO | Terbitkan | Tidak terbit, tanpa perubahan status | UI sebelum dan sesudah |
| DSK-PBI11-010 | DUPLIKAT | P1 | Dusk | Seller | Sudah ada draf | PO sama | Coba buat pengiriman kedua | Tidak ada dua pengiriman aktif | UI sebelum dan sesudah |
| DSK-PBI11-011 | PLAT | P1 | Dusk | Seller | Data standar |  d  1234 abc | Simpan draf | Normalisasi D 1234 ABC | UI sebelum dan sesudah |
| DSK-PBI11-012 | PLAT | P1 | Dusk | Seller | Data standar | DDDD 12345 | Simpan draf | Format nomor pelat tidak valid (contoh: D 1234 ABC). | UI sebelum dan sesudah |
| DSK-PBI11-013 | ALASAN | P1 | Dusk | Seller | Data standar | 949.99 kg, susut muat | Terbitkan dengan alasan | Terbit, alasan tercatat dalam riwayat | UI sebelum dan sesudah |
| DSK-PBI11-014 | PDF | P1 | Dusk | Seller | Draf | Nomor belum terbit | Buka detail | Manifes tidak tersedia | UI sebelum dan sesudah |
| DSK-PBI11-015 | PDF | P0 | Dusk | Buyer | Terbit | Nomor MNF | Klik unduh manifes | PDF terbaca, kedua mitra, material, kg, plat dan rujukan verifikasi cocok | PDF sintetis dan UI |
| DSK-PBI11-016 | FILE | P1 | Dusk | Seller | Draf | 5 PDF | Lampirkan bersamaan lalu simpan | Lima surat tersimpan | UI sebelum dan sesudah |
| DSK-PBI11-017 | FILE | P1 | Dusk | Seller | Draf | 6 PDF | Lampirkan bersamaan lalu simpan | Maksimal 5 surat jalan per pengiriman. | UI sebelum dan sesudah |
| DSK-PBI11-018 | FILE | P1 | Dusk | Seller | Draf dengan surat | surat.pdf | Unduh lalu bandingkan | Isi file sama | UI sebelum dan sesudah |
| DSK-PBI11-019 | FILE | P1 | Dusk | Seller | Draf dengan surat | surat.pdf | Hapus dan konfirmasi | Lampiran hilang setelah refresh | UI sebelum dan sesudah |
| DSK-PBI11-020 | KUNCI | P1 | Dusk | Seller | Terbit | Rute baru | Buka URL ubah | Perubahan tidak tersedia | UI sebelum dan sesudah |
| DSK-PBI11-021 | TIBA | P0 | Dusk | Seller | Dalam perjalanan | Kiriman | Tandai tiba lalu buka penerimaan Buyer | TIBA, dapat dicatat Buyer | UI sebelum dan sesudah |
| DSK-PBI11-022 | AKSES | P1 | Dusk | Buyer | Draf | URL S | Buka daftar dan detail | Draf tidak terlihat | UI sebelum dan sesudah |
| DSK-PBI11-023 | AKSES | P1 | Dusk | Buyer | Data standar | URL buat | Buka form | Tidak dapat membuat | UI sebelum dan sesudah |
| DSK-PBI11-024 | AKSES | P1 | Dusk | Seller S2 | Draf S | URL ubah | Buka form | Tidak dapat mengubah | UI sebelum dan sesudah |
| DSK-PBI11-025 | AKSES | P1 | Dusk | Buyer B2 | Terbit | PDF B | Buka URL manifes | File privat tidak tampil | UI sebelum dan sesudah |
| DSK-PBI11-026 | AKSES | P1 | Dusk | Inspector | Terbit | Kiriman | Buka detail | Hanya baca | UI sebelum dan sesudah |
| DSK-PBI11-027 | AKSES | P1 | Dusk | Admin | Terbit | Kiriman | Buka detail | Hanya baca | UI sebelum dan sesudah |
| DSK-PBI11-028 | BERAT | P1 | Dusk | Seller | Data standar | 0 kg tanpa alasan | Periksa pratinjau lalu terbitkan | Harus positif | UI sebelum dan sesudah |
| DSK-PBI11-029 | BERAT | P1 | Dusk | Seller | Data standar | 949.99 kg tanpa alasan | Periksa pratinjau lalu terbitkan | Butuh alasan, tertahan | UI sebelum dan sesudah |
| DSK-PBI11-030 | BERAT | P1 | Dusk | Seller | Data standar | 950 kg tanpa alasan | Periksa pratinjau lalu terbitkan | Berhasil terbit | UI sebelum dan sesudah |
| DSK-PBI11-031 | BERAT | P1 | Dusk | Seller | Data standar | 950.01 kg tanpa alasan | Periksa pratinjau lalu terbitkan | Berhasil terbit | UI sebelum dan sesudah |
| DSK-PBI11-032 | BERAT | P1 | Dusk | Seller | Data standar | 1049.99 kg tanpa alasan | Periksa pratinjau lalu terbitkan | Berhasil terbit | UI sebelum dan sesudah |
| DSK-PBI11-033 | BERAT | P1 | Dusk | Seller | Data standar | 1050 kg tanpa alasan | Periksa pratinjau lalu terbitkan | Berhasil terbit | UI sebelum dan sesudah |
| DSK-PBI11-034 | BERAT | P1 | Dusk | Seller | Data standar | 1050.01 kg tanpa alasan | Periksa pratinjau lalu terbitkan | Di atas batas, tombol terbit nonaktif | UI sebelum dan sesudah |
| DSK-PBI11-035 | WAJIB | P2 | Dusk | Seller | PO layak | purchase_orders_id_purchase_order = kosong | Isi form standar, ganti purchase_orders_id_purchase_order, simpan draf | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI11-036 | WAJIB | P2 | Dusk | Seller | PO layak | armada = kosong | Isi form standar, ganti armada, simpan draf | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI11-037 | KONTROL | P2 | Dusk | Seller | PO layak | armada = 100 karakter valid | Isi form standar, ganti armada, simpan draf | Nilai diterima pada batas panjang | Field dan hasil simpan |
| DSK-PBI11-038 | BATAS | P2 | PHPUnit | Seller | PO layak | armada = 101 karakter | Isi form standar, ganti armada, simpan draf | Tidak menerima nilai melebihi 100 karakter | Respons dan DB |
| DSK-PBI11-039 | WAJIB | P2 | Dusk | Seller | PO layak | sopir = kosong | Isi form standar, ganti sopir, simpan draf | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI11-040 | KONTROL | P2 | Dusk | Seller | PO layak | sopir = 100 karakter valid | Isi form standar, ganti sopir, simpan draf | Nilai diterima pada batas panjang | Field dan hasil simpan |
| DSK-PBI11-041 | BATAS | P2 | PHPUnit | Seller | PO layak | sopir = 101 karakter | Isi form standar, ganti sopir, simpan draf | Tidak menerima nilai melebihi 100 karakter | Respons dan DB |
| DSK-PBI11-042 | WAJIB | P2 | Dusk | Seller | PO layak | jadwal = kosong | Isi form standar, ganti jadwal, simpan draf | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI11-043 | WAJIB | P2 | Dusk | Seller | PO layak | rute = kosong | Isi form standar, ganti rute, simpan draf | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI11-044 | KONTROL | P2 | Dusk | Seller | PO layak | rute = 255 karakter valid | Isi form standar, ganti rute, simpan draf | Nilai diterima pada batas panjang | Field dan hasil simpan |
| DSK-PBI11-045 | BATAS | P2 | PHPUnit | Seller | PO layak | rute = 256 karakter | Isi form standar, ganti rute, simpan draf | Tidak menerima nilai melebihi 255 karakter | Respons dan DB |
| DSK-PBI11-046 | WAJIB | P2 | Dusk | Seller | PO layak | plat = kosong | Isi form standar, ganti plat, simpan draf | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI11-047 | WAJIB | P2 | Dusk | Seller | PO layak | berat_dikirim_kg = kosong | Isi form standar, ganti berat_dikirim_kg, simpan draf | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI11-048 | KONTROL | P2 | Dusk | Seller | Berat 940 kg | alasan_berat = 500 karakter valid | Isi form standar, ganti alasan_berat, terbitkan | Nilai diterima pada batas panjang | Field dan hasil simpan |
| DSK-PBI11-049 | BATAS | P2 | PHPUnit | Seller | Berat 940 kg | alasan_berat = 501 karakter | Isi form standar, ganti alasan_berat, terbitkan | Tidak menerima nilai melebihi 500 karakter | Respons dan DB |
| DSK-PBI11-050 | FILE | P2 | Dusk | Seller | PO layak | dokumen[] = JPG 100 KiB | Pilih berkas asli, simpan draf | Lampiran terkait dengan data yang benar dan dapat dibaca pemilik | Respons dan metadata file |
| DSK-PBI11-051 | FILE | P2 | Dusk | Seller | PO layak | dokumen[] = PNG 100 KiB | Pilih berkas asli, simpan draf | Lampiran terkait dengan data yang benar dan dapat dibaca pemilik | Respons dan metadata file |
| DSK-PBI11-052 | FILE | P2 | Dusk | Seller | PO layak | dokumen[] = JPEG 100 KiB | Pilih berkas asli, simpan draf | Lampiran terkait dengan data yang benar dan dapat dibaca pemilik | Respons dan metadata file |
| DSK-PBI11-053 | FILE | P2 | Dusk | Seller | PO layak | dokumen[] = PDF 5120 KiB | Pilih berkas asli, simpan draf | Lampiran terkait dengan data yang benar dan dapat dibaca pemilik | Respons dan metadata file |
| DSK-PBI11-054 | FILE | P2 | Dusk | Seller | PO layak | dokumen[] = PNG 5121 KiB | Pilih berkas asli, simpan draf | Format atau ukuran ditolak, tidak ada lampiran baru | Respons dan metadata file |
| DSK-PBI11-055 | FILE | P2 | Dusk | Seller | PO layak | dokumen[] = TXT 1 KiB | Pilih berkas asli, simpan draf | Format atau ukuran ditolak, tidak ada lampiran baru | Respons dan metadata file |

## Arahan agen untuk tahap implementasi terpisah

Baca sumber di atas, cocokkan ulang revisi, dan mulai dari ID P0. Bentuk fixture independen sesuai prosedur. Cocokkan tiap ekspektasi terhadap tampilan dan kontrak server, catat selisih ke PM sebelum mengubah perilaku bisnis. Pertahankan tes pendamping. Laporkan ID yang dikerjakan, bukti, ID terhalang, serta kebutuhan koordinasi Inaya.
