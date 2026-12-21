# Log AI: 2026-12-21 | Refactor | Codex | Mayhesa

- **PBI terkait:** PBI-01/SYM-5, PBI-02/SYM-6, PBI-03/SYM-7, SYM-28.
- **Tujuan sesi:** Refactor empat area milik Mayhesa dengan mempertahankan perilaku aplikasi.
- **Konteks yang diberikan ke agent:** AGENTS.md, panduan SymbioNusa, proposal, DDL, aplikasi, tes, dan Code Quality Lab lokal.

## Prompt

Permintaan Mayhesa di sesi Codex untuk mengaudit empat area, refactor per batch, uji, commit, push, dan buat draft PR ke staging.

## Ringkasan hasil

- Inspector: berbagi aturan nomor sertifikat, penyimpanan dan audit update/perpanjangan, serta memisahkan query daftar.
- Kategori: membawa trait normalisasi lokal, memisahkan query dari respons, dan menghapus alias service tanpa referensi.
- Dampak: memisahkan pencarian pengiriman dan validasi kapasitas hasil pencatatan.
- Dashboard: membawa builder lokal per peran dan Admin Kaca, berbagi agregat invoice dan pemetaan kartu antrean.

## Penilaian

- Dipakai: ekstraksi untuk aturan dan operasi yang sama, dengan query, otorisasi dan key tampilan yang dipertahankan.
- Ditolak: penggabungan query dengan semantik locking berbeda, serta perubahan signature publik kalkulator dan service Inspector.
- Kesalahan AI yang ditemukan: filter grup gabungan tidak menemukan tes. Baseline diulang dengan filter nama suite. Fixture tes wilayah gagal pada basis data yang sudah berisi Inspector Bali dan disesuaikan ke Aceh dengan assertion yang sama.

## Bukti

- Commit/PR: [Draft PR #54](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/pull/54), branch codex/symbionusa-code-smell dengan empat commit aplikasi.
- Test: baseline checkout asal 113 lulus dan 1 gagal. Kegagalan fixture yang sama muncul setelah refactor sebelum perbaikan fixture. Status SHA akhir tersedia di pemeriksaan PR.
- Code Quality Lab: baseline semiotomatis mode fast (struktur PHP dan riwayat), laporan refactor-before. Scan penuh sesudah refactor dijalankan terpisah. Artefak lokal berada di tools/code-quality-lab/output; folder laporan diabaikan Git.

### Tindak lanjut audit

- SonarQube menandai label, zona waktu dan alias query yang berulang, serta pilihan status bertingkat pada Dashboard. Tindak lanjut menggunakan konstanta dan match dengan nilai yang sama.
- Sebelum tindak lanjut, CI pada 9b3bd3c lulus 450 tes dengan 2.677 asersi. Pengujian lokal pada skema MySQL baru juga lulus 450 tes. Pada skema pengujian lama, kolom review yang diperlukan belum tersedia.
- Sesudah tindak lanjut Dashboard, tes DashboardTest dan DashboardMockedTest lulus 16 tes dengan 119 asersi.

### Audit lanjutan

- SYM-5: Helper penyimpanan menggunakan konteks audit untuk aktor dan IP. Kontrak publik InspectorService tetap sama.
- SYM-6: Pemeriksaan parent sendiri dibuat satu guard dengan perbandingan int yang sama.
- SYM-28: Fixture wilayah menjadi data ber-key eksplisit dan tidak lagi memakai 11 argumen posisi. Perbandingan ketat dengan HEAD sebelumnya menghasilkan payload identik untuk 19 wilayah.
- Tes terarah tiga area lulus 45/45. Dashboard diuji ulang setelah fixture dipindahkan ke konstanta dan lulus 16/16.

### Tindak lanjut kedua

- SYM-5: Konteks aktor dan IP juga dipakai di batas tulis audit. Kegagalan simpan sertifikat punya tipe khusus yang tetap merupakan RuntimeException.
- SYM-6: Action arsip dan pulihkan melepas parameter Request yang tidak dipakai. Route, binding dan Policy tetap sama.
- SYM-7: Pencatatan memisahkan cek order, pemilihan faktor di bawah lock, dan kalkulasi serta upsert. Validasi aktivasi menjaga prioritas pesan yang sama.
- SYM-28: Data wilayah demonstrasi dipisah dari query telemetry. Join kategori pada antrean dan agregat order Buyer/Seller yang semantik perhitungannya sama dipakai bersama.
- Verifikasi: 81 tes terarah dan 16 tes Dashboard ulang lulus.

### Aksesibilitas Blade

- Atas persetujuan Mayhesa, perbaiki semantik status pratinjau dampak, grup kontrol, dialog, judul dinamis, dan target keyboard Dashboard.
- Uji browser pada 360, 1024, dan 1440 px mencakup membuka dialog antrean/laci dari keyboard, fokus awal, Tab, Escape, pengembalian fokus, serta buka/tutup palet.
- Visual QA menemukan label yang rusak akibat decoding di refactor Dashboard sebelumnya. Empat berkas dipulihkan ke konten UTF-8, termasuk delimiter rute.
- PHPUnit terarah lulus 20 tes. Scan awal pada perubahan Blade menghilangkan 17 penanda aksesibilitas. Pemeriksaan SHA final dijalankan terpisah.
