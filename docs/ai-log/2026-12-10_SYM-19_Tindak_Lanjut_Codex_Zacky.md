# Log AI — 10 Desember 2026 | Tindak lanjut SYM-19 | Codex | Zacky

- **PBI terkait** PBI-15 / SYM-19 — Ulasan & Rating Mitra.
- **Tujuan sesi** Memeriksa migrasi dan menyiapkan aturan sunting serta skenario uji setelah moderasi.
- **Konteks** `AGENTS.md`, proposal PBI-15, dan usulan perubahan skema untuk `reviews`.

## Prompt

Lanjutkan pekerjaan SYM-19 sesuai urutan yang dibahas setelah pemeriksaan progres.

## Ringkasan hasil

- Setelah `git fetch origin`, migrasi rating per aspek dan waktu ulasan belum ditemukan di `origin/staging` atau `origin/inaya`.
- Policy sunting mengizinkan pihak penulis pada PO berstatus Selesai hingga tepat tujuh hari sejak ulasan dibuat. Enam kasus unit mencakup batas waktu, ulasan lama tanpa timestamp, pihak lain, dan PO yang belum selesai. Policy siap dihubungkan saat alur sunting dikerjakan.

## Skenario uji setelah migrasi

1. Untuk satu PO Selesai, Buyer dan Seller masing-masing berhasil mengirim satu ulasan dengan tiga rating yang valid. Masing-masing ditolak saat mengirim ulasan kedua sebelum moderasi.
2. Admin menghapus ulasan Buyer dengan alasan. Verifikasi ulasan hilang dan snapshot audit menyimpan ID PO, perusahaan penulis, serta alasan penghapusan.
3. Buyer mencoba mengirim lagi dari akun perusahaan yang sama pada PO tersebut. Pengiriman ditolak dan baris ulasan Buyer tidak muncul kembali. Ulasan Seller pada PO tersebut tetap ada.
4. Buyer masih dapat mengirim ulasan untuk PO Selesai lain, meskipun ulasan di PO pertama pernah dihapus.

## Draf koordinasi

> Inaya, apakah migrasi SYM-19 untuk `rating_mutu`, `rating_ketepatan`, `rating_komunikasi`, `dibuat_pada`, dan `diubah_pada` sudah ada di PR? Kalau sudah, boleh kirim tautannya? Aku akan lanjutkan alur simpan dan sunting setelah migrasinya tersedia di `staging`.

## Bukti

- Grup SYM-19 lulus dengan 26 tes dan 66 assertion.
- Seluruh rangkaian tes lulus dengan 291 tes dan 1.398 assertion.
- Pint lulus untuk berkas PHP yang diubah. Larastan lulus tanpa error.
