# Log AI — 10 Desember 2026 | Migrasi ulasan | Codex | Zacky

- **PBI terkait** PBI-15 / SYM-19 — Ulasan & Rating Mitra.
- **Tujuan sesi** Menerapkan Usulan Skema 2 setelah Zacky menyampaikan persetujuan PM.
- **Konteks** Usulan Skema 2, migrasi awal skema SymbioNusa, dan tes layanan ulasan.

## Prompt

Buat migrasi ulasan. PM mengizinkan Zacky mengerjakannya.

## Ringkasan hasil

- Migrasi baru menambahkan tiga kolom rating aspek dan dua kolom waktu yang dapat bernilai `NULL`. Skor keseluruhan tetap menggunakan `rating`.
- Tes layanan memakai tabel `reviews` hasil migrasi. Definisi tabel sementara dihapus dari tes.
- Migrasi dijalankan pada MySQL lokal `symbionusa_test`. Pemeriksaan skema mengonfirmasi lima kolom baru, indeks unik PO dan perusahaan, serta relasi yang sudah ada.

## Penilaian

- Perubahan skema memakai berkas migrasi baru. Berkas usulan dan DDL kanonis tetap mengikuti alur pembaruan PM setelah masuk `staging`.
- Rollback disediakan untuk menghapus lima kolom tambahan. Rollback belum dijalankan.

## Bukti

- `artisan migrate` untuk berkas baru berhasil. Pint dan Larastan lulus.
- Seluruh rangkaian tes lulus dengan 295 tes dan 1.420 assertion pada skema hasil migrasi.
