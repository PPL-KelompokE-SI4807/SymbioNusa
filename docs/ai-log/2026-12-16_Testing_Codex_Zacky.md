# Log AI 16–17 Desember 2026 | Testing | Codex | Zacky

- PBI terkait 07 (SYM-11), 14 (SYM-18), 15 (SYM-19), 16 (SYM-20).
- Tujuan sesi menguji delapan kasus P0 sebelum PR khusus Dusk ke staging.
- Acuan meliputi AGENTS.md, panduan anggota, Panduan-Agent.md, Hasil-Pilot.md, Traceability.md, Katalog.xlsx, dokumen PBI, Blade dan Feature test.

## Prompt

PANDUAN_AGENT_ANGGOTA.md bagian 10.12 dari panduan anggota lokal, dengan input Zacky dan 07,14,15,16I. PBI-16 mengikuti kepemilikan Zacky dan PR #35.

## Ringkasan hasil

Basis e8f677682cdbb6f49982f62ea429e39941d36ff7 dari staging melalui fast-forward. Fitur sudah masuk melalui #15, #32, #33 dan #35. Pengujian memakai akun sintetis, login UI dan skema terpisah. Tidak mengubah aplikasi maupun runner bersama.

## Penilaian

- Dipakai kode tes per PBI dan helper aktor yang sudah tersedia.
- Runner menemukan PHP Laragon dan XAMPP bersamaan. PATH dibatasi untuk proses runner ke PHP 8.3.33 Laragon. MySQL Server 8.0 dipilih dengan -MySqlBin. ChromeDriver 159.0.8154.107.
- Percobaan PHPUnit di port 3306 ditolak sebelum migrasi. Dipakai MySQL lokal sementara port 33318, skema symbionusa_test. Tidak mengubah .env.
- Pembacaan Excel memakai XML di dalam XLSX karena PhpSpreadsheet tidak tersedia.

## Bukti

Direktori JUnit relatif terhadap storage/framework/dusk-pilot/. Durasi mengikuti testsuite XML.

- 10950ad3a06c/run-1.xml dan run-2.xml untuk DSK-FND01-001, DSK-PBI02-001 dan DSK-PBI02-004. Masing-masing 3/3, 31 asersi, 124,64 dan 42,01 detik.
- 60607623341b/run-1.xml SYM-11 DSK-PBI07-001 dan DSK-PBI07-002 lulus 2/2, 26 asersi, 50,04 detik. Bukti transfer masuk antrean Seller dan selisih kurang Rp1 ditolak.
- a3582b7d13fd/run-1.xml SYM-18 DSK-PBI14-001 dan DSK-PBI14-010 lulus 2/2, 16 asersi, 15,81 detik. Kebutuhan SEKALI terlihat oleh Seller dan kategori B3 tidak ditawarkan.
- 88690f87137f/run-1.xml SYM-19 DSK-PBI15-001 dan DSK-PBI15-005 lulus 2/2, 11 asersi, 15,69 detik. Rating 5/4/3 tersimpan untuk Seller dengan rerata 4 dan akses ulasan PO DIBAYAR ditolak.
- e9f5d6b89008/run-1.xml SYM-20 DSK-PBI16-001 dan DSK-PBI16-007 lulus 2/2, 20 asersi, 19,28 detik. Kriteria tersimpan lengkap dan akun lain satu perusahaan ditolak.
- npm ci, npm run build, Pint dan Larastan lulus. Log lokal storage/logs/z-*.log.
- Kesalahan setup pertama setelah migrasi PHPUnit tanpa seeder menghasilkan 425 lulus, 4 error CompanyVerificationTest dan 1 dilewati karena data demo tidak tersedia. Ulangi pada skema baru dengan seeder sesuai CI.
- PHPUnit dengan seeder lulus 430/430, 2.517 asersi dalam 35,67 detik (storage/logs/z-seeded-suite.log). Publikasi disetujui. CI dan review diperiksa setelah PR dibuka.
- [test(SYM-11): uji alur utama dan kasus negatif pembayaran dengan Dusk](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/commit/909a91a8af38d8a0ca9238bf4bd34b8f06d5b08b)
- [test(SYM-18): uji alur utama dan kasus negatif kebutuhan dengan Dusk](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/commit/a9525f854e95bf6b978052d9cec48562d246a84c)
- [test(SYM-19): uji alur utama dan kasus negatif ulasan dengan Dusk](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/commit/f85e416d1ec58214e41ad908c459c0fdf360d3b6)
- [test(SYM-20): uji alur utama dan kasus negatif pantauan dengan Dusk](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/commit/a4c8b9bbc4ee43736133f4a5d4a58ca1c69c3bd4)
