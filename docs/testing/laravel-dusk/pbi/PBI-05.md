# PBI-05 · Purchase Order

Dhafi · Rencana, belum dijalankan · origin/staging ddabd60 · SYM-9

## Dasar dan jalur uji

Sumber bisnis di docs/design/Proposal_SymbioNusa_lengkap.md baris PBI-05. Kode AC di bawah adalah pengelompokan kerja lokal. Cocokkan routes/web.php dengan /po serta berkas berikut. Semua nama pengujian mengacu pada tests/Feature kecuali bila ditulis lain.

PurchaseOrderController, app/Services/Po/PoService.php, PurchaseOrder::confirmationDeadline, OrderStateMachine, StorePurchaseOrderRequest, RejectPurchaseOrderRequest, CancelPurchaseOrderRequest, PurchaseOrderTest. Blade po/create memakai #rfq_contracts_id_rfq_contract, #jarak_km dan button[name=action] draft atau send. Usulan @po-confirm, @po-cancel dan @po-delete.

**Data dasar** — Kain stok 1000, B membeli 800 kg × Rp600, jarak 25,5 km, susut 5%, air 20% + 2 poin. D adalah tanggal lokal Asia/Jakarta. N×A berarti teks A berulang N karakter. Setiap variasi memakai salinan data bersih.

1. Buka /po/create sebagai B, pilih RFQ dan tunggu rincian Alpine
2. Periksa 800 × 600, isi jarak dan klik simpan draf
3. Buka draf dari daftar, kirim dan cek status menunggu
4. S buka sesi berbeda, cari nomor PO, periksa detail dan konfirmasi
5. B muat ulang, cek status dan stok bersama S

Untuk variasi field, jalankan urutan utama sampai form terkait, ganti satu nilai, lanjutkan aksi pada baris. Untuk penolakan periksa pesan di field atau validitas HTML, lalu pastikan jumlah dan isi rekaman tetap. Untuk sukses cocokkan identitas, angka dan status di detail atau daftar setelah refresh. Jika masukan tidak dapat diwakili kontrol browser, pisahkan bukti pembatasan UI dan uji server lewat PHPUnit. Verifikasi database, waktu terkontrol dan transaksi bersamaan selalu memakai pengujian pendamping. Simpan bukti dengan ID kasus, bersihkan sesi, berkas dan data sintetis setelah setiap kasus.

## Risiko dan keputusan

Batas standar 48 jam sejak riwayat kirim bergantung konfigurasi. Gunakan jam beku untuk detik batas. Setiap transisi berhasil memerlukan satu history dengan aktor dan urutan benar, kegagalan tidak menambah riwayat. Dua browser saja tidak membuktikan lock MySQL.

## Peta cakupan

- Draf — 001
- Reservasi — 002
- Kirim langsung — 003
- Validasi jarak_km — 004 s.d. 010
- Validasi rfq_contracts_id_rfq_contract — 011 s.d. 015
- Validasi action — 016 s.d. 017
- Tolak alasan_penolakan — 018 s.d. 022
- Batal alasan — 023 s.d. 025
- Daftar q — 026 s.d. 027
- Siklus PO — 028 s.d. 038
- Tenggat — 039 s.d. 046
- Akses — 047 s.d. 050

## Kasus

| ID | AC | Prioritas | Layer | Aktor | Prasyarat | Data | Langkah | Ekspektasi | Bukti |
|---|---|---|---|---|---|---|---|---|---|
| DSK-PBI05-001 | Draf | P0 | Dusk | Buyer | RFQ disepakati B dan S terverifikasi, belum dipakai | Dasar | Lakukan 1–2 | DRAFT Rp480.000, snapshot 5/20/2, stok 1000 | Tangkapan + detail setelah muat ulang |
| DSK-PBI05-002 | Reservasi | P0 | Dusk | Buyer + Seller | RFQ disepakati B dan S terverifikasi, belum dipakai | Dasar | Lakukan 1–5 | DIKONFIRMASI, stok menjadi 200 sekali | Tangkapan + detail setelah muat ulang |
| DSK-PBI05-003 | Kirim langsung | P1 | Dusk | Buyer | RFQ disepakati B dan S terverifikasi, belum dipakai | action=send | Pada langkah 2 tekan kirim | MENUNGGU_KONFIRMASI, stok tetap 1000 | Tangkapan + detail setelah muat ulang |
| DSK-PBI05-004 | Validasi jarak_km | P1 | Dusk | Buyer | RFQ disepakati B dan S terverifikasi, belum dipakai | jarak_km = kosong | Kirim formulir utama dengan satu perubahan, cek jarak_km dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI05-005 | Validasi jarak_km | P1 | Dusk | Buyer | RFQ disepakati B dan S terverifikasi, belum dipakai | jarak_km = 0 | Kirim formulir utama dengan satu perubahan, cek jarak_km dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI05-006 | Validasi jarak_km | P1 | Dusk | Buyer | RFQ disepakati B dan S terverifikasi, belum dipakai | jarak_km = 0.1 | Kirim formulir utama dengan satu perubahan, cek jarak_km dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI05-007 | Validasi jarak_km | P1 | Dusk | Buyer | RFQ disepakati B dan S terverifikasi, belum dipakai | jarak_km = 999999 | Kirim formulir utama dengan satu perubahan, cek jarak_km dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI05-008 | Validasi jarak_km | P1 | Dusk | Buyer | RFQ disepakati B dan S terverifikasi, belum dipakai | jarak_km = -0.1 | Kirim formulir utama dengan satu perubahan, cek jarak_km dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI05-009 | Validasi jarak_km | P1 | Dusk | Buyer | RFQ disepakati B dan S terverifikasi, belum dipakai | jarak_km = 1000000 | Kirim formulir utama dengan satu perubahan, cek jarak_km dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI05-010 | Validasi jarak_km | P1 | PHPUnit | Buyer | RFQ disepakati B dan S terverifikasi, belum dipakai | jarak_km = abc | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI05-011 | Validasi rfq_contracts_id_rfq_contract | P1 | Dusk | Buyer | RFQ disepakati B dan S terverifikasi, belum dipakai | rfq_contracts_id_rfq_contract = kosong | Kirim formulir utama dengan satu perubahan, cek rfq_contracts_id_rfq_contract dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI05-012 | Validasi rfq_contracts_id_rfq_contract | P1 | PHPUnit | Buyer | RFQ disepakati B dan S terverifikasi, belum dipakai | rfq_contracts_id_rfq_contract = kontrak lain | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI05-013 | Validasi rfq_contracts_id_rfq_contract | P1 | PHPUnit | Buyer | RFQ disepakati B dan S terverifikasi, belum dipakai | rfq_contracts_id_rfq_contract = belum disepakati | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI05-014 | Validasi rfq_contracts_id_rfq_contract | P1 | PHPUnit | Buyer | RFQ disepakati B dan S terverifikasi, belum dipakai | rfq_contracts_id_rfq_contract = sudah dipakai | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI05-015 | Validasi rfq_contracts_id_rfq_contract | P1 | PHPUnit | Buyer | RFQ disepakati B dan S terverifikasi, belum dipakai | rfq_contracts_id_rfq_contract = ID hilang | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI05-016 | Validasi action | P1 | PHPUnit | Buyer | RFQ disepakati B dan S terverifikasi, belum dipakai | action = kosong | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI05-017 | Validasi action | P1 | PHPUnit | Buyer | RFQ disepakati B dan S terverifikasi, belum dipakai | action = confirm | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI05-018 | Tolak alasan_penolakan | P1 | Dusk | Seller | Menunggu 1 jam | alasan_penolakan = 3×A | Tolak PO dengan satu perubahan, cek alasan_penolakan dan muat ulang | DITOLAK, stok tetap 1000 | Hasil aksi + nilai tersimpan |
| DSK-PBI05-019 | Tolak alasan_penolakan | P1 | Dusk | Seller | Menunggu 1 jam | alasan_penolakan = 500×A | Tolak PO dengan satu perubahan, cek alasan_penolakan dan muat ulang | DITOLAK, stok tetap 1000 | Hasil aksi + nilai tersimpan |
| DSK-PBI05-020 | Tolak alasan_penolakan | P1 | Dusk | Seller | Menunggu 1 jam | alasan_penolakan = kosong | Tolak PO dengan satu perubahan, cek alasan_penolakan dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI05-021 | Tolak alasan_penolakan | P1 | Dusk | Seller | Menunggu 1 jam | alasan_penolakan = 2×A | Tolak PO dengan satu perubahan, cek alasan_penolakan dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI05-022 | Tolak alasan_penolakan | P1 | PHPUnit | Seller | Menunggu 1 jam | alasan_penolakan = 501×A | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI05-023 | Batal alasan | P1 | Dusk | Buyer | Menunggu 1 jam | alasan = kosong | Batalkan dengan satu perubahan, cek alasan dan muat ulang | DIBATALKAN, stok tetap 1000 | Hasil aksi + nilai tersimpan |
| DSK-PBI05-024 | Batal alasan | P1 | Dusk | Buyer | Menunggu 1 jam | alasan = 500×A | Batalkan dengan satu perubahan, cek alasan dan muat ulang | DIBATALKAN, stok tetap 1000 | Hasil aksi + nilai tersimpan |
| DSK-PBI05-025 | Batal alasan | P1 | PHPUnit | Buyer | Menunggu 1 jam | alasan = 501×A | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI05-026 | Daftar q | P2 | Dusk | Buyer | Dua PO B | q = nomor PO | Buka daftar, terapkan filter, periksa baris, bersihkan filter | Hanya baris cocok lalu seluruh baris berizin kembali | Daftar sebelum dan sesudah |
| DSK-PBI05-027 | Daftar q | P2 | Dusk | Buyer | Dua PO B | q = Kain | Buka daftar, terapkan filter, periksa baris, bersihkan filter | Hanya baris cocok lalu seluruh baris berizin kembali | Daftar sebelum dan sesudah |
| DSK-PBI05-028 | Siklus PO | P0 | Dusk | Buyer | PO sesuai status | DRAFT | Hapus lalu buat ulang dari RFQ | Draf hilang dan kontrak bisa digunakan lagi | Tangkapan + detail setelah muat ulang |
| DSK-PBI05-029 | Siklus PO | P0 | Dusk | Buyer | PO sesuai status | Menunggu | Periksa aksi hapus | Tidak dapat dihapus | Tangkapan + detail setelah muat ulang |
| DSK-PBI05-030 | Siklus PO | P0 | Dusk | Buyer | PO sesuai status | Dikonfirmasi | Batalkan sebelum inspeksi | DIBATALKAN, stok kembali 1000 | Tangkapan + detail setelah muat ulang |
| DSK-PBI05-031 | Siklus PO | P0 | Dusk | Buyer | PO sesuai status | INSPEKSI | Cek aksi pembatalan | Diblokir dan stok tetap 200 | Tangkapan + detail setelah muat ulang |
| DSK-PBI05-032 | Siklus PO | P0 | Dusk | Seller | PO sesuai status | Stok 799 | Konfirmasi | Ditolak, stok 799 dan status menunggu | Tangkapan + detail setelah muat ulang |
| DSK-PBI05-033 | Siklus PO | P0 | Dusk | Seller | PO sesuai status | Stok 800 | Konfirmasi | Stok 0 dan DIKONFIRMASI | Tangkapan + detail setelah muat ulang |
| DSK-PBI05-034 | Siklus PO | P0 | Dusk | Seller | PO sesuai status | Dua tab menunggu | Konfirmasi di tab satu lalu ulang di tab dua | Stok hanya berkurang 800 sekali | Tangkapan + detail setelah muat ulang |
| DSK-PBI05-035 | Siklus PO | P0 | PHPUnit | Seller | PO sesuai status | Dua PO masing-masing 800 | Konfirmasi serentak dua koneksi MySQL | Satu berhasil dan stok akhir 200 | Respons + selisih basis data |
| DSK-PBI05-036 | Siklus PO | P0 | Dusk | Buyer | PO sesuai status | B belum terverifikasi | Buka form PO | Pembuatan diblokir | Tangkapan + detail setelah muat ulang |
| DSK-PBI05-037 | Siklus PO | P0 | Dusk | Seller | PO sesuai status | S belum terverifikasi | Konfirmasi | Ditolak tanpa reservasi | Tangkapan + detail setelah muat ulang |
| DSK-PBI05-038 | Siklus PO | P0 | Dusk | Seller | PO sesuai status | Dua peran aktif sebagai Seller | Buka PO masuk | Aksi sesuai Seller | Tangkapan + detail setelah muat ulang |
| DSK-PBI05-039 | Tenggat | P0 | PHPUnit | Seller | Menunggu, batas 48 jam | 47:59:59 | Tolak dengan alasan Stok habis dengan waktu dibekukan | DITOLAK | Respons + selisih basis data |
| DSK-PBI05-040 | Tenggat | P0 | PHPUnit | Seller | Menunggu, batas 48 jam | 48:00:00 | Tolak dengan alasan Stok habis dengan waktu dibekukan | DITOLAK | Respons + selisih basis data |
| DSK-PBI05-041 | Tenggat | P0 | PHPUnit | Seller | Menunggu, batas 48 jam | 48:00:01 | Tolak dengan alasan Stok habis dengan waktu dibekukan | Tetap menunggu tanpa perubahan | Respons + selisih basis data |
| DSK-PBI05-042 | Tenggat | P0 | PHPUnit | Seller | Menunggu, batas 48 jam | riwayat kirim kosong | Tolak dengan alasan Stok habis dengan waktu dibekukan | Tetap menunggu tanpa perubahan | Respons + selisih basis data |
| DSK-PBI05-043 | Tenggat | P0 | PHPUnit | Seller | Menunggu, batas 48 jam | 47:59:59 | Konfirmasi dengan waktu dibekukan | DIKONFIRMASI | Respons + selisih basis data |
| DSK-PBI05-044 | Tenggat | P0 | PHPUnit | Seller | Menunggu, batas 48 jam | 48:00:00 | Konfirmasi dengan waktu dibekukan | DIKONFIRMASI | Respons + selisih basis data |
| DSK-PBI05-045 | Tenggat | P0 | PHPUnit | Seller | Menunggu, batas 48 jam | 48:00:01 | Konfirmasi dengan waktu dibekukan | Tetap menunggu tanpa perubahan | Respons + selisih basis data |
| DSK-PBI05-046 | Tenggat | P0 | PHPUnit | Seller | Menunggu, batas 48 jam | riwayat kirim kosong | Konfirmasi dengan waktu dibekukan | Tetap menunggu tanpa perubahan | Respons + selisih basis data |
| DSK-PBI05-047 | Akses | P0 | Dusk | Tamu | ID sah, sesi sesuai aktor | /po/{id B} | Buka langsung, periksa tujuan dan isi | Diarahkan ke login tanpa data | Tujuan akhir dan halaman penolakan |
| DSK-PBI05-048 | Akses | P0 | Dusk | Buyer lain | ID sah, sesi sesuai aktor | /po/{id B} | Buka langsung, periksa tujuan dan isi | Akses ditolak tanpa detail atau tombol mutasi | Tujuan akhir dan halaman penolakan |
| DSK-PBI05-049 | Akses | P0 | Dusk | Seller lain | ID sah, sesi sesuai aktor | /po/{id B} | Buka langsung, periksa tujuan dan isi | Akses ditolak tanpa detail atau tombol mutasi | Tujuan akhir dan halaman penolakan |
| DSK-PBI05-050 | Akses | P0 | Dusk | Inspector | ID sah, sesi sesuai aktor | /po/{id B} | Buka langsung, periksa tujuan dan isi | Akses ditolak tanpa detail atau tombol mutasi | Tujuan akhir dan halaman penolakan |

## Arahan implementasi untuk Dhafi

> Baca AGENTS.md dan ulangi pemeriksaan sumber PBI-05 pada SHA yang akan diuji. Siapkan tests/Browser/PBI05/PBI05Test.php dan Pages/PBI05Page.php sebagai usulan. Gunakan test_pbi05_NNN sesuai nomor kasus. Dahulukan P0 lalu P1, perluas P2 setelah stabil. Kaitkan tiap hasil dengan ID dan bukti, gunakan akun terpisah dan tunggu perubahan DOM yang spesifik. Jangan membuat ulang pengujian server yang sudah memadai. Catat ketidaksesuaian untuk PM sebelum menetapkan ekspektasi baru.
