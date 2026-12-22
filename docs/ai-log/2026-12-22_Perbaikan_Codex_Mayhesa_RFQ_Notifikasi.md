# Log AI — 2026-12-22 | Perbaikan | Codex | Mayhesa

- **PBI terkait** — PBI-04/SYM-8 dan PBI-16/SYM-20.
- **Tujuan sesi** — Memperbaiki pilihan material dari katalog dan menyediakan akses ke notifikasi in-app sebelum freeze.
- **Konteks** — Temuan UAT di staging `3129e544`, skenario pengajuan RFQ dalam proposal, desain SymbioNusa, dan pengecualian koordinasi modul yang diberikan Mayhesa sebagai PM untuk patch ini.

## Prompt

> yang minor bug ga diperbaiki? perbaiki aja, terus juga saya cek fitur notifikasi kok kayak belum bisa?

## Ringkasan hasil

- Tautan Ajukan RFQ kini meneruskan parameter `listing_id` yang dibaca formulir. Pengajuan baru juga mengirim notifikasi kepada akun Seller aktif pemilik listing dalam transaksi yang sama.
- Lonceng membuka daftar notifikasi per akun, dengan jumlah belum dibaca dan aksi Tandai dibaca. Aksi hanya menerima ID notifikasi milik akun aktif dan mempertahankan waktu baca pertama.
- Data notifikasi lama ditampilkan lewat skema yang sudah ada. Panel kecocokan Daftar Pantau tetap menangani tautan ke listing dan kebutuhan.

## Penilaian

- Dipakai — Tautan/form dan layanan notifikasi yang sudah ada, pencatatan dalam transaksi RFQ, serta otorisasi per akun untuk baca dan daftar.
- Ditolak — Mengarahkan lonceng ke Daftar Pantau, karena panel itu hanya memuat kecocokan Watchlist dan tidak mencakup notifikasi transaksi.
- Kesalahan AI yang ditemukan — Menjalankan pemilihan dua grup sekaligus di runner lokal menghasilkan nol tes. Hasil yang dipakai berasal dari eksekusi suite atau filter yang berhasil.

## Bukti

- Base — [staging 3129e544](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/commit/3129e544324ec605641bf0400a75e7e126512018).
- PR — [#55 ke staging](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/pull/55).
- Verifikasi — [CI awal lulus](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/actions/runs/50994862939). Uji browser Chrome lokal melewati detail katalog, pilihan listing otomatis, pengajuan RFQ, pembukaan lonceng Seller, dan aksi baca dengan Enter.
- Pemeriksaan tampilan — Visual QA dijalankan pada 320–1440 px. Tombol Tandai dibaca diperbesar menjadi 44 px setelah pemeriksaan mobile. Pemindaian otomatis melaporkan dua anomali pengambilan sampel kontras pada dua tautan sidebar bersama di 1024 × 768.
