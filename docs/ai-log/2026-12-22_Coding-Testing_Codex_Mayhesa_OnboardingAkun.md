# Log AI · 2026-12-22 · Coding dan Testing · Codex · Mayhesa

- **PBI terkait** Fondasi autentikasi, PBI-01 (SYM-5), dan PBI-08 (SYM-12).
- **Tujuan sesi** Penerbitan akun mitra oleh Admin/DLH, pengaturan kata sandi awal, dan onboarding menggunakan verifikasi perusahaan serta Registri Inspector.
- **Konteks** AGENTS.md, proposal, DDL, DESIGN.md, STITCH_BRIEF.md, dan `origin/staging` pada `742f52980f33f8457cbb27475297ec4ad151fff9`. Mayhesa mengonfirmasi koordinasi dengan Haris untuk perubahan alasan penolakan PBI-08.

## Prompt

Implementasikan alur penerbitan akun Buyer, Seller, dan Inspector dari worktree terpisah. Gunakan password broker, uji pengiriman sintetis dan kegagalan transport, integrasikan dengan PBI-08 serta Registri Inspector, dan selaraskan landing page. Simpan log dan buka draft PR ke staging. Pertahankan registrasi tertutup, data demo, dan perubahan lokal di worktree utama.

## Ringkasan hasil

- Admin aktif dapat menerbitkan akun dengan email unik. Penerbitan dan audit tersimpan dalam transaksi yang sama. Formulir pengiriman ulang hanya menerima akun aktif yang belum memiliki kata sandi.
- Password broker menangani masa berlaku dan jeda pengiriman ulang. Jika transport gagal, akun tetap tersedia dan Admin mendapat pesan untuk mencoba kembali. URL tautan memakai `APP_URL`. Transport `log`, `array`, dan fallback ke keduanya ditolak di lingkungan nonlokal agar tautan tidak tersimpan sebagai log email.
- Buyer/Seller dapat melengkapi profil dan mengunggah dokumen. Alasan penolakan yang baru disimpan ke `audit_logs` dan tampil di profil perusahaan terkait. Penolakan sebelum perubahan ini memakai petunjuk untuk menghubungi Admin/DLH.
- Akun Inspector baru tersedia sebagai kandidat registri. Landing page menjelaskan cara meminta akun melalui Admin/DLH yang mendampingi calon mitra serta memberi akses langsung ke login dan pemulihan kata sandi.

## Penilaian

- **Dipakai** Policy dan komponen Blade Kaca, mekanisme autentikasi, alur PBI-08, serta Registri Inspector yang sudah tersedia.
- **Diperbaiki** Screenshot keadaan galat memperlihatkan pesan duplikat berbahasa Inggris. Pesan validasi diterjemahkan dan target sentuh pada formulir akun diperbesar sebelum audit ulang.
- **Keterbatasan** Visual QA lokal di Chromium pada lima lebar layar tidak menemukan blocker otomatis. Indikasi kontras permukaan Kaca, beberapa target sentuh di komponen bersama, dan advisory fokus pada navigasi landing tetap dicatat. Penilaian manual admin 3,76/5 dan landing 3,72/5, di bawah ambang profil landing 3,80. Pembaca layar dan perangkat fisik belum diuji.

## Bukti

- **Commit/PR** [Commit implementasi c4f3f4e](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/commit/c4f3f4e4de206d18ee8e6b88a7a4b342c0194bc8) dan [draft PR #56 ke staging](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/pull/56).
- **Test** Seluruh 461 tes PHPUnit lulus dengan 2.839 assertion pada MariaDB terisolasi dan transport email `array`. Skenario meliputi route tamu dan peran yang ditolak, akun duplikat, token sekali pakai, login awal, blokir publikasi/transaksi sebelum verifikasi, dokumen serta keputusan PBI-08, dan sertifikat Inspector. Pint, Larastan, build Vite, dan detektor Impeccable lulus.
- **OCI** [Deploy staging terakhir yang terverifikasi](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/actions/runs/50995979331) berhasil pada SHA basis. Pemeriksaan nama variabel dan secret di GitHub tidak mengonfirmasi konfigurasi runtime email pada VM. Pengiriman email OCI dan deployment branch ini belum diuji.
