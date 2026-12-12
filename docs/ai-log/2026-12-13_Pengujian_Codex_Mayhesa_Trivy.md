# Log AI | 2026-12-13 | Pengujian | Codex | Mayhesa

- **PBI terkait** — Pemeriksaan proyek lintas PBI.
- **Tujuan sesi** — Menambahkan workflow manual Trivy untuk pemeriksaan dependency dan kredensial sebelum pengumpulan PPL.
- **Konteks** — Pengumuman praktikum, aturan repo, dan workflow CI serta deploy yang sudah ada.

## Prompt

> Buat workflow manual dengan hasil sebagai laporan. Jangan ubah Code Smell Explorer dulu.

## Ringkasan hasil

- Workflow `Trivy Security Scan` memindai checkout yang dipilih, termasuk dependency pengembangan, dan menyimpan ringkasan serta artifact per SHA.
- Repo publik. Laporan mencatat jumlah temuan kredensial tanpa nilai atau cuplikan kode.
- Temuan scanner bersifat informatif. Kegagalan menjalankan scan atau lockfile yang tidak terbaca tetap membuat job gagal.

## Penilaian

- Dipakai — Pemicu manual, Trivy yang versinya tetap, dan verifikasi checksum binary resmi.
- Ditunda sesuai arahan PM — Adaptasi Code Smell Explorer.

## Bukti

- Workflow — `.github/workflows/trivy.yml`.
- Uji lokal — YAML dan skrip laporan diperiksa dengan tiga kasus contoh, yaitu temuan, hasil bersih, dan lockfile yang hilang.
