# PBI-13 · Sengketa dan klaim ketidaksesuaian

Inaya · origin/staging ddabd60 · Semua skenario direncanakan, belum dijalankan.

## Jejak kebutuhan dan implementasi

Acuan bisnis di `docs/design/Proposal_SymbioNusa_lengkap.md`, baris PBI-13. Kode AC di tabel adalah pengelompokan lokal untuk penelusuran. Periksa rute di `routes/web.php`, request di `app/Http/Requests`, policy di `app/Policies`, service di `app/Services`, tampilan di `resources/views` dan tes pendamping di `tests/Feature`.

DisputeController, DisputePolicy, StoreDisputeRequest, RespondDisputeRequest, ResolveDisputeRequest, Dispute/DisputeService::ACTIVE_DECISIONS, DisputeTest dan disputes/create, index. PBI-12 menentukan waktu penerimaan.

**Risiko dan keputusan PM.** Penggantian tercantum pada proposal, tetapi dinonaktifkan di staging. Cabang Inaya 8f775db memuat perbaikan Alpine pada form putusan 7cad049 dan uji impact_logs. Uji perubahan pilihan putusan dahulu. Tenggat 3 hari mengikuti konfigurasi, dihitung dari cap waktu penerimaan.

## Prosedur untuk setiap ID

1. Siapkan transaksi atau entitas baru per ID, terpisah dari suite lain. Gunakan pasangan Seller S dan Buyer B terverifikasi, perusahaan pembanding S2 dan B2. T berarti hari eksekusi WIB.
2. Data standar jika tidak diganti pada baris kasus — PO SELESAI, penerimaan T−1 pukul 10 WIB. Jenis MUTU, deskripsi “Sampel berbeda”, bukti sampel.pdf 80 KiB. Tanggapan “Mohon periksa ulang”. Putusan penyesuaian Rp50000 berdasarkan berita acara.
3. Masuk dengan aktor kasus dan cocokkan peran aktif. Buka /sengketa/buat, pilih PO, jenis dan uraian, pilih file lalu kirim. Untuk kasus lanjutan buka /sengketa/{dispute} sesuai peran, cocokkan nomor lalu pilih aksi pada baris.
4. Ganti hanya nilai yang disebut, jalankan aksi pada baris, tunggu respons atau validasi native, cocokkan hasil lalu muat ulang daftar atau detail. Pada kegagalan, periksa data lama dan jumlah record tidak berubah. Pada keberhasilan, periksa nilai tersimpan setelah refresh. Untuk PHPUnit gunakan kontrak request atau service langsung dengan data setara.
5. Simpan bukti per ID, samarkan identitas, tutup sesi dan bersihkan hanya fixture milik kasus. Verifikasi basis data, file privat serta riwayat memakai PHPUnit pendamping. Jangan menebak teks kesalahan native browser.

## Peta otomasi

Usulan kelas `tests/Browser/Pbi13Test.php`, metode `test_pbi13_NNN` memakai tiga digit akhir ID Dusk. Gunakan selector name untuk field yang tersedia, usulkan `@pbi13-submit`, `@pbi13-row-{id}`, `@pbi13-error-{field}` dan `@pbi13-status` untuk kontrol ambigu. Selector usulan belum dipasang. Untuk KONTROL, pastikan nilai tersimpan tanpa terpotong. Untuk BATAS, jika HTML membatasi panjang, pastikan nilai berlebih tidak dapat dikirim dan cek penolakan server di PHPUnit.

| ID | AC | Prioritas | Layer | Aktor | Prasyarat | Data | Langkah | Ekspektasi | Bukti |
|---|---|---|---|---|---|---|---|---|---|
| DSK-PBI13-001 | BUAT | P0 | Dusk | Buyer | Data standar | MUTU | Kirim, buka daftar Seller | Tiket aktif tunggal, bukti dapat dibaca lawan | UI sebelum dan sesudah |
| DSK-PBI13-002 | BUAT | P1 | Dusk | Seller | Data standar | LAINNYA tanpa lampiran | Kirim dan buka daftar Buyer | Tiket aktif dengan lampiran opsional | UI sebelum dan sesudah |
| DSK-PBI13-003 | GATE | P1 | Dusk | Buyer | Tanpa penerimaan | PO DALAM_PENGIRIMAN | Buka pilihan PO | PO tidak tersedia | UI sebelum dan sesudah |
| DSK-PBI13-004 | GATE | P1 | Dusk | Buyer | PO DITERIMA umur 4 hari | Klaim manual | Buka pilihan PO | PO tidak tersedia | UI sebelum dan sesudah |
| DSK-PBI13-005 | GATE | P1 | Dusk | Buyer | Tiket aktif | PO sama | Coba buat kedua | Tidak ada duplikasi | UI sebelum dan sesudah |
| DSK-PBI13-006 | WAKTU | P1 | Dusk | Buyer | 71 jam 59 menit | Klaim baru | Kirim | Diterima | UI sebelum dan sesudah |
| DSK-PBI13-007 | WAKTU | P1 | PHPUnit | Buyer | Tepat 3 hari | Klaim baru | Evaluasi tenggat pada jam tetap | Masih dalam jendela | Jam dan DB |
| DSK-PBI13-008 | WAKTU | P1 | PHPUnit | Buyer | 3 hari 1 detik | Klaim baru | Evaluasi tenggat pada jam tetap | Tidak dapat dibuat | Jam dan DB |
| DSK-PBI13-009 | RESPON | P0 | Dusk | Seller | Tiket Buyer | Tanggapan standar | Kirim lalu buka sebagai Buyer | DIPROSES, tanggapan dapat dibaca | UI sebelum dan sesudah |
| DSK-PBI13-010 | RESPON | P1 | Dusk | Buyer | Tiket Seller | Foto.png | Balas dengan bukti | Seller dapat mengunduh lampiran balasan | UI sebelum dan sesudah |
| DSK-PBI13-011 | RESPON | P1 | Dusk | Buyer | Tiket sendiri | Balasan | Buka detail | Tidak dapat membalas sendiri | UI sebelum dan sesudah |
| DSK-PBI13-012 | TARIK | P1 | Dusk | Buyer | Manual belum dibalas | Tiket sendiri | Tarik dan konfirmasi | Tiket tidak aktif, PO selesai tetap SELESAI | UI sebelum dan sesudah |
| DSK-PBI13-013 | TARIK | P1 | Dusk | Buyer | Sudah ditanggapi | Tiket sendiri | Buka detail | Penarikan dicegah | UI sebelum dan sesudah |
| DSK-PBI13-014 | TARIK | P1 | Dusk | Buyer | Otomatis karena berat | Tiket sendiri | Coba tarik | Tidak bisa ditarik manual, PO SENGKETA | UI sebelum dan sesudah |
| DSK-PBI13-015 | TARIK | P1 | PHPUnit | Buyer | Tiket lama tanpa penerimaan | Tiket sendiri | Uji aturan penarikan | Ditolak, PO tidak berubah | Status DB |
| DSK-PBI13-016 | PUTUS | P0 | Dusk | Admin | Tiket aktif dibalas | Penyesuaian | Pilih penyesuaian, isi nilai dan dasar, simpan | Putusan final Rp50000, cek PO dan jejak keputusan | UI sebelum dan sesudah |
| DSK-PBI13-017 | PUTUS | P0 | Dusk | Admin | Tiket aktif dibalas | Pembatalan | Pilih pembatalan, isi dasar lalu simpan | Transaksi dibatalkan, stok dikembalikan satu kali | UI sebelum dan sesudah |
| DSK-PBI13-018 | PUTUS | P1 | Dusk | Admin | Tiket aktif | Ganti keputusan | Pilih penyesuaian lalu pembatalan | Nilai tidak wajib untuk pembatalan, tanpa kesalahan Alpine | UI sebelum dan sesudah |
| DSK-PBI13-019 | PUTUS | P1 | Dusk | Admin | Tiket aktif | PENGGANTIAN_BARANG | Periksa pilihan | Tidak bisa dipilih saat ini | UI sebelum dan sesudah |
| DSK-PBI13-020 | PUTUS | P1 | PHPUnit | Admin | Tiket aktif | PENGGANTIAN_BARANG | Validasi keputusan | Ditolak tanpa perubahan data | Request dan DB |
| DSK-PBI13-021 | TUNDA | P3 | Dusk | Admin | Terhalang keputusan PM | Penggantian | Setelah disetujui, putus penggantian | Target proposal, cek keterkaitan pengiriman pengganti sesuai keputusan PM | UI sebelum dan sesudah |
| DSK-PBI13-022 | PUTUS | P1 | PHPUnit | Admin | Tanpa waktu penerimaan | Penyesuaian | Proses keputusan | Ditolak tanpa perubahan PO | DB |
| DSK-PBI13-023 | PUTUS | P1 | Dusk | Admin | Tiket final | Pembatalan ulang | Muat ulang halaman keputusan | Tidak dapat memutus lagi | UI sebelum dan sesudah |
| DSK-PBI13-024 | AKSES | P1 | Dusk | Buyer B2 | Tiket B | Detail | Buka detail B | Tidak ada akses | UI sebelum dan sesudah |
| DSK-PBI13-025 | AKSES | P1 | Dusk | Buyer B2 | Tiket B | Lampiran | Buka URL bukti | Tidak ada isi berkas | UI sebelum dan sesudah |
| DSK-PBI13-026 | AKSES | P1 | Dusk | Seller S2 | Tiket B | Balasan | Buka URL bukti tanggapan | Tidak ada isi berkas | UI sebelum dan sesudah |
| DSK-PBI13-027 | AKSES | P1 | Dusk | Inspector | Tiket B | Daftar | Buka /sengketa | Akses tertutup | UI sebelum dan sesudah |
| DSK-PBI13-028 | AKSES | P1 | Dusk | Seller | Tiket Buyer | Putusan | Buka detail | Aksi Admin tidak tersedia | UI sebelum dan sesudah |
| DSK-PBI13-029 | NILAI | P2 | PHPUnit | Admin | Penyesuaian | Nilai kosong | Validasi ResolveDisputeRequest | Tidak lolos validasi | Validasi request |
| DSK-PBI13-030 | NILAI | P2 | PHPUnit | Admin | Penyesuaian | Nilai -0.01 | Validasi ResolveDisputeRequest | Tidak lolos validasi | Validasi request |
| DSK-PBI13-031 | NILAI | P2 | PHPUnit | Admin | Penyesuaian | Nilai 0 | Validasi ResolveDisputeRequest | Lolos batas angka request | Validasi request |
| DSK-PBI13-032 | NILAI | P2 | PHPUnit | Admin | Penyesuaian | Nilai 9999999999.99 | Validasi ResolveDisputeRequest | Lolos batas angka request | Validasi request |
| DSK-PBI13-033 | NILAI | P2 | PHPUnit | Admin | Penyesuaian | Nilai 10000000000 | Validasi ResolveDisputeRequest | Tidak lolos validasi | Validasi request |
| DSK-PBI13-034 | WAJIB | P2 | Dusk | Buyer | PO memenuhi syarat | purchase_orders_id_purchase_order = kosong | Isi form standar, ganti purchase_orders_id_purchase_order, kirim | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI13-035 | WAJIB | P2 | Dusk | Buyer | PO memenuhi syarat | jenis = kosong | Isi form standar, ganti jenis, kirim | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI13-036 | WAJIB | P2 | Dusk | Buyer | PO memenuhi syarat | deskripsi = kosong | Isi form standar, ganti deskripsi, kirim | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI13-037 | KONTROL | P2 | Dusk | Buyer | PO memenuhi syarat | deskripsi = 512 karakter valid | Isi form standar, ganti deskripsi, kirim | Nilai diterima pada batas panjang | Field dan hasil simpan |
| DSK-PBI13-038 | BATAS | P2 | PHPUnit | Buyer | PO memenuhi syarat | deskripsi = 513 karakter | Isi form standar, ganti deskripsi, kirim | Tidak menerima nilai melebihi 512 karakter | Respons dan DB |
| DSK-PBI13-039 | WAJIB | P2 | Dusk | Seller | Tiket Buyer | tanggapan = kosong | Isi form standar, ganti tanggapan, balas | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI13-040 | KONTROL | P2 | Dusk | Seller | Tiket Buyer | tanggapan = 1000 karakter valid | Isi form standar, ganti tanggapan, balas | Nilai diterima pada batas panjang | Field dan hasil simpan |
| DSK-PBI13-041 | BATAS | P2 | PHPUnit | Seller | Tiket Buyer | tanggapan = 1001 karakter | Isi form standar, ganti tanggapan, balas | Tidak menerima nilai melebihi 1000 karakter | Respons dan DB |
| DSK-PBI13-042 | WAJIB | P2 | Dusk | Admin | Tiket aktif | keputusan = kosong | Isi form standar, ganti keputusan, putus | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI13-043 | WAJIB | P2 | Dusk | Admin | Tiket aktif | dasar_putusan = kosong | Isi form standar, ganti dasar_putusan, putus | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI13-044 | KONTROL | P2 | Dusk | Admin | Tiket aktif | dasar_putusan = 400 karakter valid | Isi form standar, ganti dasar_putusan, putus | Nilai diterima pada batas panjang | Field dan hasil simpan |
| DSK-PBI13-045 | BATAS | P2 | PHPUnit | Admin | Tiket aktif | dasar_putusan = 401 karakter | Isi form standar, ganti dasar_putusan, putus | Tidak menerima nilai melebihi 400 karakter | Respons dan DB |
| DSK-PBI13-046 | FILE | P2 | Dusk | Buyer | PO memenuhi syarat | bukti = JPG 100 KiB | Pilih berkas asli, kirim tiket | Lampiran terkait dengan data yang benar dan dapat dibaca pemilik | Respons dan metadata file |
| DSK-PBI13-047 | FILE | P2 | Dusk | Buyer | PO memenuhi syarat | bukti = PNG 100 KiB | Pilih berkas asli, kirim tiket | Lampiran terkait dengan data yang benar dan dapat dibaca pemilik | Respons dan metadata file |
| DSK-PBI13-048 | FILE | P2 | Dusk | Buyer | PO memenuhi syarat | bukti = JPEG 100 KiB | Pilih berkas asli, kirim tiket | Lampiran terkait dengan data yang benar dan dapat dibaca pemilik | Respons dan metadata file |
| DSK-PBI13-049 | FILE | P2 | Dusk | Buyer | PO memenuhi syarat | bukti = PDF 5120 KiB | Pilih berkas asli, kirim tiket | Lampiran terkait dengan data yang benar dan dapat dibaca pemilik | Respons dan metadata file |
| DSK-PBI13-050 | FILE | P2 | Dusk | Buyer | PO memenuhi syarat | bukti = PNG 5121 KiB | Pilih berkas asli, kirim tiket | Format atau ukuran ditolak, tidak ada lampiran baru | Respons dan metadata file |
| DSK-PBI13-051 | FILE | P2 | Dusk | Buyer | PO memenuhi syarat | bukti = TXT 1 KiB | Pilih berkas asli, kirim tiket | Format atau ukuran ditolak, tidak ada lampiran baru | Respons dan metadata file |
| DSK-PBI13-052 | FILE | P2 | Dusk | Seller | Tiket Buyer | bukti = JPG 100 KiB | Pilih berkas asli, kirim tanggapan | Lampiran terkait dengan data yang benar dan dapat dibaca pemilik | Respons dan metadata file |
| DSK-PBI13-053 | FILE | P2 | Dusk | Seller | Tiket Buyer | bukti = PNG 100 KiB | Pilih berkas asli, kirim tanggapan | Lampiran terkait dengan data yang benar dan dapat dibaca pemilik | Respons dan metadata file |
| DSK-PBI13-054 | FILE | P2 | Dusk | Seller | Tiket Buyer | bukti = JPEG 100 KiB | Pilih berkas asli, kirim tanggapan | Lampiran terkait dengan data yang benar dan dapat dibaca pemilik | Respons dan metadata file |
| DSK-PBI13-055 | FILE | P2 | Dusk | Seller | Tiket Buyer | bukti = PDF 5120 KiB | Pilih berkas asli, kirim tanggapan | Lampiran terkait dengan data yang benar dan dapat dibaca pemilik | Respons dan metadata file |
| DSK-PBI13-056 | FILE | P2 | Dusk | Seller | Tiket Buyer | bukti = PNG 5121 KiB | Pilih berkas asli, kirim tanggapan | Format atau ukuran ditolak, tidak ada lampiran baru | Respons dan metadata file |
| DSK-PBI13-057 | FILE | P2 | Dusk | Seller | Tiket Buyer | bukti = TXT 1 KiB | Pilih berkas asli, kirim tanggapan | Format atau ukuran ditolak, tidak ada lampiran baru | Respons dan metadata file |

## Arahan agen untuk tahap implementasi terpisah

Baca sumber di atas, cocokkan ulang revisi, dan mulai dari ID P0. Bentuk fixture independen sesuai prosedur. Cocokkan tiap ekspektasi terhadap tampilan dan kontrak server, catat selisih ke PM sebelum mengubah perilaku bisnis. Pertahankan tes pendamping. Laporkan ID yang dikerjakan, bukti, ID terhalang, serta kebutuhan koordinasi Inaya.
