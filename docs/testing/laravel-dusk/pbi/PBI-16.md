# PBI-16 · Daftar pantau dan peringatan

Zacky · SYM-20 · Terblokir di staging, skenario cabang zacky. Seluruh kasus belum dijalankan.

## Dasar penilaian

Acuan bisnis dari baris PBI-16 pada docs/design/Proposal_SymbioNusa_lengkap.md dan docs/DDL ERD SymbioNusa.sql. Nomor AC lokal menguraikan tujuan uji. Audit statis origin/staging ddabd60.

Cabang origin/zacky f66dd8c, bukan fitur staging. routes/web.php → WatchlistController, WatchlistRequest, app/Services/Watchlist/MatchWatchlists.php dan NotificationService. Tes cabang tests/Feature/Watchlist{,DemandMatch,ListingMatch,Notifications}Test.php menjadi pembanding untuk publikasi, pembacaan dan isolasi.

- **AC16.1** Kelola pantauan
- **AC16.2** Validasi kriteria
- **AC16.3** Distribusi saat publikasi
- **AC16.4** Panel dan akses

## Prosedur bersama dan data dasar

1. Login Buyer B1 atau Seller S1. Buka /daftar-pantau, buat pantauan aktif kategori K, wilayah Bandung, volume 100–200 kg dan harga 1000–2000.
2. Di sesi produsen, terbitkan listing PBI-09 untuk Buyer atau kebutuhan PBI-14 untuk Seller. Gunakan K, Kota Bandung, 150 kg dan 1500. Untuk kebutuhan pakai alamat perusahaan dan harga maksimal.
3. Kembali ke pemilik pantauan, segarkan panel, hitung notifikasi berdasarkan objek baru. Pilih lihat dan periksa target. Kembali ke panel untuk memeriksa status baca.

Setiap baris dimulai dari salinan data dasar baru. Gunakan hanya langkah yang relevan hingga titik variasi, ganti satu nilai sesuai kolom Data, lalu lakukan langkah pada baris. Setelah aksi, tunggu indikator hasil, muat ulang, lalu cocokkan ID, jumlah dan status. Penolakan harus mempertahankan data awal. Sesudah bukti disimpan, tutup sesi dan pulihkan fixture khusus pengujian termasuk berkas. Gunakan PHPUnit untuk nilai yang tidak dapat dikirim melalui kontrol normal.

## Kontrol dan risiko

resources/views/watchlists pada cabang. Kontrol name kriteria[kategori], kriteria[wilayah], kriteria[volume_min], kriteria[volume_max], kriteria[harga_min], kriteria[harga_max], aktif. Usulkan @watch-row-{id}, @alert-open-{id}, @alert-read-{id}.

Pencocokan memakai substring wilayah tanpa membedakan kapital dan batas inklusif. Deduplikasi dalam satu publikasi per pengguna. Jangan asumsikan filter berdasarkan role atau perusahaan asal tanpa keputusan PM. Pisahkan notifikasi dari hak baca objek.

## Matriks kasus

| ID | AC | Prioritas | Layer | Aktor | Prasyarat | Data | Langkah | Ekspektasi | Bukti |
|---|---|---|---|---|---|---|---|---|---|
| DSK-PBI16-001 | AC16.1 | P0 | Dusk | Buyer | B1 aktif | Semua kriteria | Buat pantauan lalu buka ubah | Kriteria kembali lengkap | Kartu pantauan |
| DSK-PBI16-002 | AC16.1 | P1 | Dusk | Seller | S1 | Hanya aktif | Simpan tanpa kriteria | Pantauan tersimpan | Kartu pantauan |
| DSK-PBI16-003 | AC16.1 | P1 | Dusk | Buyer | B1 aktif | Bogor | Ganti wilayah dan simpan | Wilayah baru menetap | Kartu pantauan |
| DSK-PBI16-004 | AC16.1 | P1 | Dusk | Buyer | B1 aktif | Nonaktif | Matikan pantauan lalu terbitkan listing cocok | Tidak ada peringatan baru | Kartu pantauan |
| DSK-PBI16-005 | AC16.1 | P1 | Dusk | Buyer | B1 aktif | Aktif kembali | Nyalakan dan terbitkan objek baru | Satu peringatan | Kartu pantauan |
| DSK-PBI16-006 | AC16.1 | P1 | Dusk | Buyer | B1 aktif | Hapus | Konfirmasi lalu terbitkan objek cocok | Kartu hilang, tidak ada peringatan baru | Kartu pantauan |
| DSK-PBI16-007 | AC16.1 | P0 | Dusk | Buyer | B2 satu perusahaan | ID B1 | Buka ubah milik B1 | Tidak diberi akses | Kartu pantauan |
| DSK-PBI16-008 | AC16.1 | P0 | Dusk | Admin | B1 aktif | Menu | Buka URL langsung | Akses ditolak | Kartu pantauan |
| DSK-PBI16-009 | AC16.1 | P0 | Dusk | Inspector | B1 aktif | Menu | Buka URL langsung | Akses ditolak | Kartu pantauan |
| DSK-PBI16-010 | AC16.2 | P1 | PHPUnit | Buyer | Data dasar | Kategori asing | Uji validasi Kategori asing | Ditolak pada kriteria atau aktif | Galat atribut |
| DSK-PBI16-011 | AC16.2 | P1 | PHPUnit | Buyer | Data dasar | Wilayah 151 karakter | Uji validasi Wilayah 151 karakter | Ditolak pada kriteria atau aktif | Galat atribut |
| DSK-PBI16-012 | AC16.2 | P1 | PHPUnit | Buyer | Data dasar | Volume min -1 | Uji validasi Volume min -1 | Ditolak pada kriteria atau aktif | Galat atribut |
| DSK-PBI16-013 | AC16.2 | P1 | PHPUnit | Buyer | Data dasar | Volume maks -1 | Uji validasi Volume maks -1 | Ditolak pada kriteria atau aktif | Galat atribut |
| DSK-PBI16-014 | AC16.2 | P1 | PHPUnit | Buyer | Data dasar | Harga min -1 | Uji validasi Harga min -1 | Ditolak pada kriteria atau aktif | Galat atribut |
| DSK-PBI16-015 | AC16.2 | P1 | PHPUnit | Buyer | Data dasar | Harga maks -1 | Uji validasi Harga maks -1 | Ditolak pada kriteria atau aktif | Galat atribut |
| DSK-PBI16-016 | AC16.2 | P1 | PHPUnit | Buyer | Data dasar | Volume maks abc | Uji validasi Volume maks abc | Ditolak pada kriteria atau aktif | Galat atribut |
| DSK-PBI16-017 | AC16.2 | P1 | PHPUnit | Buyer | Data dasar | Harga min abc | Uji validasi Harga min abc | Ditolak pada kriteria atau aktif | Galat atribut |
| DSK-PBI16-018 | AC16.2 | P1 | PHPUnit | Buyer | Data dasar | Aktif kosong | Uji validasi Aktif kosong | Ditolak pada kriteria atau aktif | Galat atribut |
| DSK-PBI16-019 | AC16.2 | P1 | PHPUnit | Buyer | Data dasar | Aktif 2 | Uji validasi Aktif 2 | Ditolak pada kriteria atau aktif | Galat atribut |
| DSK-PBI16-020 | AC16.2 | P1 | PHPUnit | Buyer | Data dasar | Kunci tidak dikenal | Uji validasi Kunci tidak dikenal | Ditolak pada kriteria atau aktif | Galat atribut |
| DSK-PBI16-021 | AC16.2 | P1 | Dusk | Buyer | Data dasar | Volume 200 sampai 100 | Simpan rentang terbalik | Batas maksimum harus sama dengan atau lebih besar dari batas minimum | Galat atribut |
| DSK-PBI16-022 | AC16.2 | P1 | Dusk | Buyer | Data dasar | Harga 2000 sampai 1000 | Simpan rentang terbalik | Batas maksimum harus sama dengan atau lebih besar dari batas minimum | Galat atribut |
| DSK-PBI16-023 | AC16.2 | P1 | PHPUnit | Buyer | Data dasar | Wilayah 150 karakter | Validasi Wilayah 150 karakter | Diterima | Galat atribut |
| DSK-PBI16-024 | AC16.2 | P1 | PHPUnit | Buyer | Data dasar | Volume 0 sampai 0 | Validasi Volume 0 sampai 0 | Diterima | Galat atribut |
| DSK-PBI16-025 | AC16.2 | P1 | PHPUnit | Buyer | Data dasar | Harga 1000 sampai 1000 | Validasi Harga 1000 sampai 1000 | Diterima | Galat atribut |
| DSK-PBI16-026 | AC16.3 | P0 | Dusk | Buyer | Pantauan dasar aktif | Listing langsung | Terbitkan satu listing lalu segarkan panel | Tepat satu peringatan listing | Panel dan ID objek |
| DSK-PBI16-027 | AC16.3 | P0 | Dusk | Buyer | Pantauan dasar aktif | Draf menjadi terbit | Terbitkan satu listing lalu segarkan panel | Tepat satu peringatan listing | Panel dan ID objek |
| DSK-PBI16-028 | AC16.3 | P0 | Dusk | Buyer | Pantauan dasar aktif | Dua pantauan cocok | Terbitkan satu listing lalu segarkan panel | Tepat satu peringatan listing | Panel dan ID objek |
| DSK-PBI16-029 | AC16.3 | P0 | Dusk | Seller | Pantauan dasar aktif | Kebutuhan langsung | Terbitkan kebutuhan lalu buka panel | Tepat satu peringatan kebutuhan | Panel dan ID objek |
| DSK-PBI16-030 | AC16.3 | P0 | Dusk | Buyer | Pantauan dasar aktif | Draf listing | Simpan saja | Nol peringatan | Panel dan ID objek |
| DSK-PBI16-031 | AC16.3 | P0 | Dusk | Seller | Pantauan dasar aktif | Draf kebutuhan | Simpan lalu hitung selisih | Nol tambahan | Panel dan ID objek |
| DSK-PBI16-032 | AC16.3 | P0 | Dusk | Seller | Pantauan dasar aktif | Ubah kebutuhan terbuka | Simpan lalu hitung selisih | Nol tambahan | Panel dan ID objek |
| DSK-PBI16-033 | AC16.3 | P1 | PHPUnit | Buyer | Pantauan dasar aktif | Volume 99 | Terbitkan listing dengan Volume 99 | Tidak cocok | Panel dan ID objek |
| DSK-PBI16-034 | AC16.3 | P1 | PHPUnit | Buyer | Pantauan dasar aktif | Volume 201 | Terbitkan listing dengan Volume 201 | Tidak cocok | Panel dan ID objek |
| DSK-PBI16-035 | AC16.3 | P1 | PHPUnit | Buyer | Pantauan dasar aktif | Harga 999 | Terbitkan listing dengan Harga 999 | Tidak cocok | Panel dan ID objek |
| DSK-PBI16-036 | AC16.3 | P1 | PHPUnit | Buyer | Pantauan dasar aktif | Harga 2001 | Terbitkan listing dengan Harga 2001 | Tidak cocok | Panel dan ID objek |
| DSK-PBI16-037 | AC16.3 | P1 | PHPUnit | Buyer | Pantauan dasar aktif | Kategori K2 | Terbitkan listing dengan Kategori K2 | Tidak cocok | Panel dan ID objek |
| DSK-PBI16-038 | AC16.3 | P1 | PHPUnit | Buyer | Pantauan dasar aktif | Lokasi Bogor | Terbitkan listing dengan Lokasi Bogor | Tidak cocok | Panel dan ID objek |
| DSK-PBI16-039 | AC16.3 | P1 | PHPUnit | Buyer | Pantauan dasar aktif | Volume 100 | Terbitkan listing dengan Volume 100 | Satu notifikasi | Panel dan ID objek |
| DSK-PBI16-040 | AC16.3 | P1 | PHPUnit | Buyer | Pantauan dasar aktif | Volume 200 | Terbitkan listing dengan Volume 200 | Satu notifikasi | Panel dan ID objek |
| DSK-PBI16-041 | AC16.3 | P1 | PHPUnit | Buyer | Pantauan dasar aktif | Harga 1000 | Terbitkan listing dengan Harga 1000 | Satu notifikasi | Panel dan ID objek |
| DSK-PBI16-042 | AC16.3 | P1 | PHPUnit | Buyer | Pantauan dasar aktif | Harga 2000 | Terbitkan listing dengan Harga 2000 | Satu notifikasi | Panel dan ID objek |
| DSK-PBI16-043 | AC16.3 | P1 | PHPUnit | Buyer | Pantauan dasar aktif | Lokasi BANDUNG Barat | Terbitkan listing dengan Lokasi BANDUNG Barat | Satu notifikasi | Panel dan ID objek |
| DSK-PBI16-044 | AC16.3 | P1 | PHPUnit | Seller | Pantauan dasar aktif | Tanpa harga maks | Terbitkan kebutuhan | Tidak cocok dengan batas harga | Panel dan ID objek |
| DSK-PBI16-045 | AC16.4 | P1 | Dusk | Buyer | B1 punya satu peringatan | Listing belum dibaca | Pilih lihat dua kali | Listing tepat, satu perubahan ke dibaca | Panel dan tujuan |
| DSK-PBI16-046 | AC16.4 | P1 | Dusk | Buyer | B1 punya satu peringatan | Kebutuhan perusahaan lain | Tandai dibaca | Status berubah tanpa membuka data terlarang | Panel dan tujuan |
| DSK-PBI16-047 | AC16.4 | P0 | PHPUnit | Buyer | B1 punya satu peringatan | Peringatan B2 | Coba tandai dari layanan panel | Ditolak dan status tidak berubah | Panel dan tujuan |
| DSK-PBI16-048 | AC16.4 | P0 | PHPUnit | Buyer | B1 punya satu peringatan | Notifikasi di luar pantauan | Coba tandai dari layanan panel | Ditolak dan status tidak berubah | Panel dan tujuan |

## Prompt implementasi mendatang

Baca AGENTS.md dan cocokkan ulang SYM-20 dengan SHA sasaran. Klarifikasi celah di atas bersama PM sebelum mengotomasi perilaku yang belum disepakati. Gunakan tests/Browser/Pbi16Test.php dan Pages/Pbi16Page untuk baris Dusk. Petakan tiga digit terakhir ke test_pbi16_NNN. Dahulukan P0, lanjutkan P1 lalu P2. Pada baris PHPUnit perluas tes pendukung yang ada bila belum mencakup variasinya. Cocokkan hasil UI dengan sumber data independen dan lampirkan bukti bernama ID kasus. Tandai baris yang belum memiliki prasyarat sebagai terblokir.
