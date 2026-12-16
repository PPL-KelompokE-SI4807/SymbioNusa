# PBI-07 · Verifikasi pembayaran

Zacky · origin/staging ddabd60 · Semua skenario direncanakan, belum dijalankan.

## Jejak kebutuhan dan implementasi

Acuan bisnis di `docs/design/Proposal_SymbioNusa_lengkap.md`, baris PBI-07. Kode AC di tabel adalah pengelompokan lokal untuk penelusuran. Periksa rute di `routes/web.php`, request di `app/Http/Requests`, policy di `app/Policies`, service di `app/Services`, tampilan di `resources/views` dan tes pendamping di `tests/Feature`.

PaymentController::store dan processVerify, StorePaymentRequest, VerifyPaymentRequest, PaymentPolicy, Payment/PaymentService dan PaymentTest.php. Tampilan payments/buyer/create dan payments/seller/verify. PBI-06 menyediakan invoice, PBI-11 menunggu konfirmasi.

**Risiko dan keputusan PM.** Cabang Zacky f66dd8c berfokus daftar pantau. Bedakan /daftar untuk pengelolaan invoice dari antrean pembayaran. Periksa konfigurasi batas unggah 5 MB dan pemicu peringatan sebelum menjadwalkan demo.

## Prosedur untuk setiap ID

1. Siapkan transaksi atau entitas baru per ID, terpisah dari suite lain. Gunakan pasangan Seller S dan Buyer B terverifikasi, perusahaan pembanding S2 dan B2. T berarti hari eksekusi WIB.
2. Data standar jika tidak diganti pada baris kasus — PO INVOICED, invoice TERBIT Rp2.000.000, tanggal T, bank Uji, nomor 000123, nama Mitra Uji, bukti A.pdf 80 KiB.
3. Masuk dengan aktor kasus dan cocokkan peran aktif. Buka /buyer/invoices, pilih invoice, tekan bayar, isi tanggal, nominal, bank, nomor, nama, lalu pilih bukti. Untuk Seller, buka /seller/invoices, cocokkan nomor, buka /seller/payments/{payment}/verifikasi dan periksa bukti sebelum memutuskan.
4. Ganti hanya nilai yang disebut, jalankan aksi pada baris, tunggu respons atau validasi native, cocokkan hasil lalu muat ulang daftar atau detail. Pada kegagalan, periksa data lama dan jumlah record tidak berubah. Pada keberhasilan, periksa nilai tersimpan setelah refresh. Untuk PHPUnit gunakan kontrak request atau service langsung dengan data setara.
5. Simpan bukti per ID, samarkan identitas, tutup sesi dan bersihkan hanya fixture milik kasus. Verifikasi basis data, file privat serta riwayat memakai PHPUnit pendamping. Jangan menebak teks kesalahan native browser.

## Peta otomasi

Usulan kelas `tests/Browser/Pbi07Test.php`, metode `test_pbi07_NNN` memakai tiga digit akhir ID Dusk. Gunakan selector name untuk field yang tersedia, usulkan `@pbi07-submit`, `@pbi07-row-{id}`, `@pbi07-error-{field}` dan `@pbi07-status` untuk kontrol ambigu. Selector usulan belum dipasang. Untuk KONTROL, pastikan nilai tersimpan tanpa terpotong. Untuk BATAS, jika HTML membatasi panjang, pastikan nilai berlebih tidak dapat dikirim dan cek penolakan server di PHPUnit.

| ID | AC | Prioritas | Layer | Aktor | Prasyarat | Data | Langkah | Ekspektasi | Bukti |
|---|---|---|---|---|---|---|---|---|---|
| DSK-PBI07-001 | UNGGAH | P0 | Dusk | Buyer | Data standar | 2000000 | Kirim lalu buka antrean Seller | Bukti MENUNGGU, PO belum dibayar | UI sebelum dan sesudah |
| DSK-PBI07-002 | NOMINAL | P0 | Dusk | Buyer | Data standar | 1999999 | Kirim bukti | Nominal kurang ditolak | UI sebelum dan sesudah |
| DSK-PBI07-003 | NOMINAL | P1 | Dusk | Buyer | Data standar | 2000001 | Kirim bukti | Nominal lebih ditolak | UI sebelum dan sesudah |
| DSK-PBI07-004 | NOMINAL | P1 | Dusk | Buyer | Data standar | 0 | Kirim bukti | Tidak sama dengan invoice | UI sebelum dan sesudah |
| DSK-PBI07-005 | NOMINAL | P1 | Dusk | Buyer | Data standar | -1 | Kirim bukti | Tidak boleh negatif | UI sebelum dan sesudah |
| DSK-PBI07-006 | TANGGAL | P1 | PHPUnit | Buyer | Data standar | 31 Februari | Validasi tgl_transfer | Format tanggal transfer tidak valid. | UI sebelum dan sesudah |
| DSK-PBI07-007 | GANTI | P1 | Dusk | Buyer | MENUNGGU | B.png | Pilih invoice yang sama dan kirim ulang | Bukti aktif berubah menjadi B, antrean tidak ganda | UI sebelum dan sesudah |
| DSK-PBI07-008 | GANTI | P1 | Dusk | Buyer | VALID | B.png | Buka kembali halaman bayar | Tidak bisa mengganti bukti | UI sebelum dan sesudah |
| DSK-PBI07-009 | TERIMA | P0 | Dusk | Seller | MENUNGGU | VALID | Periksa A, setujui, buka invoice lalu PO | Invoice dan PO DIBAYAR, satu riwayat, Buyer menerima pemberitahuan | UI sebelum dan sesudah |
| DSK-PBI07-010 | TOLAK | P0 | Dusk | Seller | MENUNGGU | DITOLAK, rekening keliru | Tolak lalu masuk sebagai Buyer | Alasan terbaca, PO tetap INVOICED | UI sebelum dan sesudah |
| DSK-PBI07-011 | TOLAK | P1 | Dusk | Seller | MENUNGGU | alasan kosong | Klik tolak dan konfirmasi | Wajib alasan, tetap MENUNGGU | UI sebelum dan sesudah |
| DSK-PBI07-012 | ULANG | P1 | Dusk | Buyer | DITOLAK | C.jpg | Kirim ulang lalu cek antrean | C dapat diverifikasi | UI sebelum dan sesudah |
| DSK-PBI07-013 | VOID | P1 | Dusk | Buyer | invoice VOID | A.pdf | Buka tautan bayar lama | Unggah tercegah, tidak ada file baru | UI sebelum dan sesudah |
| DSK-PBI07-014 | VOID | P1 | Dusk | Seller | VOID setelah form dibuka | VALID | Konfirmasi form lama | Verifikasi tertahan | UI sebelum dan sesudah |
| DSK-PBI07-015 | RACE | P1 | Dusk | Seller | Dua tab MENUNGGU | VALID dua kali | Setujui bergantian, refresh | Hanya satu transisi DIBAYAR | UI sebelum dan sesudah |
| DSK-PBI07-016 | AKSES | P1 | Dusk | Buyer B2 | Invoice B | Nomor invoice B | Buka URL bayar B | Detail dan unggah tertutup | UI sebelum dan sesudah |
| DSK-PBI07-017 | AKSES | P1 | Dusk | Seller S2 | Pembayaran S | ID pembayaran | Buka URL verifikasi S | Tidak dapat meninjau | UI sebelum dan sesudah |
| DSK-PBI07-018 | AKSES | P1 | Dusk | Buyer B2 | Bukti B | A.pdf | Buka /payments/{payment}/bukti | Isi file tidak tampil | UI sebelum dan sesudah |
| DSK-PBI07-019 | ROLLBACK | P1 | PHPUnit | Buyer | Simulasi kegagalan transaksi sesudah simpan | A.pdf | Picu rollback dan ulangi penyimpanan | Satu file sukses, tanpa file yatim | Disk dan DB |
| DSK-PBI07-020 | PERINGATAN | P1 | Dusk | Buyer | Tenggat lewat, belum bayar | Tenggat T−1 | Jalankan pemicu di fixture, buka notifikasi Buyer | Peringatan mengacu invoice terkait, tandai terhalang bila pemicu belum tersedia | UI sebelum dan sesudah |
| DSK-PBI07-021 | WAJIB | P2 | Dusk | Buyer | Invoice TERBIT | tgl_transfer = kosong | Isi form standar, ganti tgl_transfer, kirim | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI07-022 | WAJIB | P2 | Dusk | Buyer | Invoice TERBIT | nominal = kosong | Isi form standar, ganti nominal, kirim | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI07-023 | WAJIB | P2 | Dusk | Buyer | Invoice TERBIT | bank_asal = kosong | Isi form standar, ganti bank_asal, kirim | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI07-024 | KONTROL | P2 | Dusk | Buyer | Invoice TERBIT | bank_asal = 50 karakter valid | Isi form standar, ganti bank_asal, kirim | Nilai diterima pada batas panjang | Field dan hasil simpan |
| DSK-PBI07-025 | BATAS | P2 | PHPUnit | Buyer | Invoice TERBIT | bank_asal = 51 karakter | Isi form standar, ganti bank_asal, kirim | Tidak menerima nilai melebihi 50 karakter | Respons dan DB |
| DSK-PBI07-026 | WAJIB | P2 | Dusk | Buyer | Invoice TERBIT | nomor_rekening_asal = kosong | Isi form standar, ganti nomor_rekening_asal, kirim | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI07-027 | KONTROL | P2 | Dusk | Buyer | Invoice TERBIT | nomor_rekening_asal = 50 karakter valid | Isi form standar, ganti nomor_rekening_asal, kirim | Nilai diterima pada batas panjang | Field dan hasil simpan |
| DSK-PBI07-028 | BATAS | P2 | PHPUnit | Buyer | Invoice TERBIT | nomor_rekening_asal = 51 karakter | Isi form standar, ganti nomor_rekening_asal, kirim | Tidak menerima nilai melebihi 50 karakter | Respons dan DB |
| DSK-PBI07-029 | WAJIB | P2 | Dusk | Buyer | Invoice TERBIT | nama_rekening_asal = kosong | Isi form standar, ganti nama_rekening_asal, kirim | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI07-030 | KONTROL | P2 | Dusk | Buyer | Invoice TERBIT | nama_rekening_asal = 100 karakter valid | Isi form standar, ganti nama_rekening_asal, kirim | Nilai diterima pada batas panjang | Field dan hasil simpan |
| DSK-PBI07-031 | BATAS | P2 | PHPUnit | Buyer | Invoice TERBIT | nama_rekening_asal = 101 karakter | Isi form standar, ganti nama_rekening_asal, kirim | Tidak menerima nilai melebihi 100 karakter | Respons dan DB |
| DSK-PBI07-032 | WAJIB | P2 | Dusk | Buyer | Invoice TERBIT | bukti = kosong | Isi form standar, ganti bukti, kirim | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI07-033 | WAJIB | P2 | Dusk | Seller | MENUNGGU | alasan_tolak = kosong | Isi form standar, ganti alasan_tolak, tolak | Isian wajib ditandai atau aksi ditahan, tidak tersimpan | Field dan hasil simpan |
| DSK-PBI07-034 | KONTROL | P2 | Dusk | Seller | MENUNGGU | alasan_tolak = 512 karakter valid | Isi form standar, ganti alasan_tolak, tolak | Nilai diterima pada batas panjang | Field dan hasil simpan |
| DSK-PBI07-035 | BATAS | P2 | PHPUnit | Seller | MENUNGGU | alasan_tolak = 513 karakter | Isi form standar, ganti alasan_tolak, tolak | Tidak menerima nilai melebihi 512 karakter | Respons dan DB |
| DSK-PBI07-036 | FILE | P2 | Dusk | Buyer | Invoice TERBIT | bukti = JPG 100 KiB | Pilih berkas asli, kirim bukti | Lampiran terkait dengan data yang benar dan dapat dibaca pemilik | Respons dan metadata file |
| DSK-PBI07-037 | FILE | P2 | Dusk | Buyer | Invoice TERBIT | bukti = PNG 100 KiB | Pilih berkas asli, kirim bukti | Lampiran terkait dengan data yang benar dan dapat dibaca pemilik | Respons dan metadata file |
| DSK-PBI07-038 | FILE | P2 | Dusk | Buyer | Invoice TERBIT | bukti = JPEG 100 KiB | Pilih berkas asli, kirim bukti | Lampiran terkait dengan data yang benar dan dapat dibaca pemilik | Respons dan metadata file |
| DSK-PBI07-039 | FILE | P2 | Dusk | Buyer | Invoice TERBIT | bukti = PDF 5120 KiB | Pilih berkas asli, kirim bukti | Lampiran terkait dengan data yang benar dan dapat dibaca pemilik | Respons dan metadata file |
| DSK-PBI07-040 | FILE | P2 | Dusk | Buyer | Invoice TERBIT | bukti = PNG 5121 KiB | Pilih berkas asli, kirim bukti | Format atau ukuran ditolak, tidak ada lampiran baru | Respons dan metadata file |
| DSK-PBI07-041 | FILE | P2 | Dusk | Buyer | Invoice TERBIT | bukti = TXT 1 KiB | Pilih berkas asli, kirim bukti | Format atau ukuran ditolak, tidak ada lampiran baru | Respons dan metadata file |

## Arahan agen untuk tahap implementasi terpisah

Baca sumber di atas, cocokkan ulang revisi, dan mulai dari ID P0. Bentuk fixture independen sesuai prosedur. Cocokkan tiap ekspektasi terhadap tampilan dan kontrak server, catat selisih ke PM sebelum mengubah perilaku bisnis. Pertahankan tes pendamping. Laporkan ID yang dikerjakan, bukti, ID terhalang, serta kebutuhan koordinasi Zacky.
