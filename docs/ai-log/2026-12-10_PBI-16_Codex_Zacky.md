# Log AI: 2026-12-10 | Implementasi Sprint 2 | Codex | Zacky

- **PBI terkait:** PBI-16 / SYM-20 — Daftar Pantau & Peringatan Material
- **Tujuan sesi:** Menyusun acceptance criteria, mengimplementasikan pantauan dan notifikasi, lalu memverifikasi test dan tampilan.
- **Konteks yang diberikan ke agent:** PANDUAN_AGENT_ANGGOTA.md, AGENTS.md, proposal, traceability, dependensi, DDL, SCREENS 32–33, mockup, serta modul Listing, Demand Request, dan Notification.

## Prompt

> Kerjakan SYM-20 / PBI-16 untuk Buyer dan Seller. Cocokkan publikasi listing dan kebutuhan. Kirim satu notifikasi per pengguna per publikasi, meski beberapa pantauan cocok. Ikuti mockup 32. Tunggu persetujuan sebelum tiap commit dan jangan push. Pemicu listing menunggu koordinasi dengan Haris.

## Ringkasan hasil

- CRUD, validasi rentang, dan otorisasi per pemilik pantauan.
- Layanan pencocokan listing dan kebutuhan dengan deduplikasi per pengguna. Pembuatan kebutuhan terbuka dan transisi draf ke terbuka terhubung ke layanan.
- Panel Notifikasi Terbaru, tiga ringkasan, penanda baca, dan navigasi yang mengikuti izin detail.
- Pemeriksaan visual Daftar Pantau dengan HTML Blade dari fixture database test yang di-rollback dan Chrome headless. Di 360 px tabel bergulir dalam kartu dan panel berada di bawahnya. Di 1024 px panel juga di bawah tabel. Di 1440 px panel sejajar di kanan tabel. Fokus tombol Lihat terlihat sebagai garis 2 px pada tiga lebar. Tidak ditemukan gulir horizontal seluruh halaman. Rasio kontras lintas posisi gulir dan forced colors belum diukur.
- AC 1, 2, dan 4 tercakup test. Panel AC 5 tercakup untuk notifikasi milik sendiri dan target yang diizinkan. Akses detail kebutuhan antar-Buyer tetap dibatasi oleh kebijakan PBI-14. AC 3 lulus uji integrasi setelah koordinasi dengan Haris. Commit `f66dd8c` menghubungkan ListingService saat listing langsung terbit atau saat draf beralih ke PUBLISHED.

## Penilaian

- Dipakai: Lima AC yang disetujui, mockup 32 untuk komposisi, token desain Kaca untuk tampilan aktual, model dan layanan Laravel repo.
- Ditolak/diperbaiki dan alasannya: Lingkup Ulasan & Rating dialihkan ke SYM-19 setelah konfirmasi tiket. Pemicu listing dikerjakan setelah persetujuan Haris. Pencocokan wilayah kebutuhan memakai alamat perusahaan dan harga memakai harga maksimum karena skema kebutuhan tidak menyimpan lokasi atau harga satuan lain.
- Kesalahan AI yang ditemukan: Pemeriksaan Larastan awal menemukan metadata kolom model yang belum lengkap dan tipe notifikasi di luar cakupan yang belum ditangani. Keduanya diperbaiki dan pemeriksaan ulang lulus. Pemanggilan dua grup sekaligus tidak menemukan test, lalu kedua grup berhasil dijalankan terpisah.

## Bukti

- Commit implementasi di [PR #35](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/pull/35): 33ce8be, ef20bb3, f86ee2b, db7b71c, 1d105ee, 6b8363e, dan f66dd8c. Rosita menyetujui f66dd8c.
- Verifikasi f66dd8c: grup SYM-20 16 test dan 134 asersi. Seluruh suite 317 test dan 1.619 asersi. Pint lulus. Larastan lulus tanpa galat. Build Vite lulus dengan peringatan opsional fontaine.

## Tindak lanjut review PR #35

- Filter bersama di MatchWatchlists membatasi penerima ke Buyer/Seller aktif dari perusahaan lain. Test publikasi listing dan kebutuhan memastikan satu notifikasi untuk penerima yang punya beberapa pantauan cocok dan nol untuk akun nonaktif atau rekan satu perusahaan yang kriterianya tetap cocok.
- Daftar Pantau dan formulir kini memakai breadcrumb. Daftar menampilkan tiga metrik melalui komponen summary-strip dan kpi. Chrome headless memeriksa keduanya pada 360, 1024 dan 1440 px dengan HTML dari fixture Laravel. Tautan Daftar Pantau pada formulir berhasil kembali ke daftar, tiga metrik terlihat, dan lebar dokumen tidak melebihi viewport.
- Kredensial MySQL lokal ditolak pada percobaan awal. Verifikasi diulang pada instance MySQL 8.4.3 yang terisolasi dengan migrasi dan seeder repo.
- Hasil follow-up: grup SYM-20 lulus 16 test dan 138 asersi. Seluruh suite lulus 317 test dan 1.623 asersi. Pint, Larastan (0 galat), build Vite, dan git diff --check lulus. Build melaporkan paket opsional fontaine.
- Perubahan follow-up disiapkan sebagai diff lokal untuk ditinjau Zacky.
