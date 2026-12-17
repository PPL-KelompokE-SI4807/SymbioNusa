# Log AI: 2026-12-17 | Testing (Laravel Dusk) | Antigravity | Rosita

- **PBI terkait:** PBI-18 (`SYM-22` — Penugasan Inspeksi) dan PBI-19 (`SYM-23` — Laporan Hasil Verifikasi Mutu)
- **Tujuan sesi:** Melanjutkan implementasi tes browser Laravel Dusk untuk PBI-18 dan PBI-19 berdasarkan katalog dan implementasi aktual pada `staging`, memverifikasi kesiapan fondasi & status Git/GitHub, serta menyusun rencana pemisahan PR.
- **Konteks yang diberikan ke agent (berkas/halaman):**
  - `PANDUAN_AGENT_ANGGOTA.md` (0.3, 3.1, 4.4.1, 6, 7, 10.12), `AGENTS.md`, `docs/testing/laravel-dusk/Panduan-Agent.md`
  - `docs/testing/laravel-dusk/pbi/PBI-18.md`, `docs/testing/laravel-dusk/pbi/PBI-19.md`
  - PBI-18 aktual: `app/Http/Controllers/Admin/InspectionAssignmentController.php`, `app/Http/Requests/AssignInspectionRequest.php`, `app/Services/Inspector/InspectionAssignmentService.php`, `resources/views/admin/inspections/index.blade.php`, `resources/views/admin/inspections/create.blade.php`, `database/factories/InspectorProfileFactory.php`
  - PBI-19 aktual: `app/Http/Controllers/InspectionResultController.php`, `app/Services/Inspector/InspectionEvaluator.php`, `resources/views/inspector/reports/index.blade.php`, `resources/views/inspector/reports/show.blade.php`

## Prompt
```
Nama saya Rosita. PBI saya PBI 18 dan PBI 19.
(Prompt 10.12: Mengerjakan Laravel Dusk dari awal sampai PR dan tindak lanjut review)
```

## Ringkasan hasil
- Memeriksa Git & GitHub:
  - `origin/staging` berada di `ac8ccde` (memuat pembaruan auto-detect MySQL pada `scripts/dusk-pilot.ps1` lewat PR #42/#43).
  - Branch lokal `rosita` berada di `df5837a` dengan 7 commit lokal `SYM-24` (PBI-20) dan perubahan working tree PBI-20 yang belum selesai, plus berkas Dusk PBI-17 (`tests/Browser/Pbi17Test.php`, `tests/Browser/Pages/Pbi17Page.php`). Seluruh perubahan yang ada dipertahankan utuh.
  - Tidak ada PR terbuka dari branch `rosita`. Fitur PBI-18 (PR #21) dan PBI-19 (PR #38) sudah di-merge ke `staging`.
- Memeriksa prasyarat runner Dusk lokal: biner **MySQL Server 8.0 / 9.x** Windows (`mysqld.exe`, `mysql.exe`, `mysqladmin.exe`) masih belum terpasang di mesin ini (hanya MariaDB 10.4.32 XAMPP dan MySQL Workbench 8.0 CE). Eksekusi 3 pilot Dusk dan suite `SYM-22`/`SYM-23` masih terblokir prasyarat tersebut.
- Menyusun Page Object & tes Dusk untuk **PBI-18 (`SYM-22`)**:
  - `tests/Browser/Pages/Pbi18Page.php` & `tests/Browser/Pbi18Test.php` (`#[Group('SYM-22')]`):
    - `DSK-PBI18-027` (P0, alur utama): Admin menugaskan Inspector mode DESK, verifikasi PO → `INSPEKSI`, `Inspection` → `DITUGASKAN`, `DocumentVerification` → `MENUNGGU`, lalu login Inspector dan memastikan PO muncul di `/inspector/tugas-inspeksi`.
    - `DSK-PBI18-029` (P0, negatif berisiko): Override mode ke LAPANGAN tanpa alasan ditolak dengan pesan validasi bahasa Indonesia; PO tetap `DIKONFIRMASI`.
    - `DSK-PBI18-041` (P0, negatif berisiko): Bentrok jadwal Inspector di hari yang sama ditolak; tidak ada inspeksi baru.
    - `DSK-PBI18-009` (P0): Volume `10000.01` kg memunculkan rekomendasi `Mode LAPANGAN`.
    - `DSK-PBI18-054` (P0, otorisasi): Buyer ditolak `403` saat mengakses form penugasan Admin.
- Menyusun Page Object & tes Dusk untuk **PBI-19 (`SYM-23`)**:
  - `tests/Browser/Pages/Pbi19Page.php` & `tests/Browser/Pbi19Test.php` (`#[Group('SYM-23')]`):
    - `DSK-PBI19-020` (P0, alur utama): Inspector mengisi parameter dalam ambang batas (`9.99`, `5.01`) lalu finalisasi → status `FINAL`, hasil `LULUS`, `Inspection` → `SELESAI`, PO → `LOLOS_INSPEKSI`, tombol finalisasi hilang setelah reload.
    - `DSK-PBI19-024` (P0): Nilai di luar ambang (`10.01`) saat finalisasi → hasil `GAGAL`, PO → `GAGAL_INSPEKSI`.
    - `DSK-PBI19-009` (P1/negatif berisiko): Finalisasi dengan parameter wajib kosong (`Kadar Air`) ditolak dengan pesan error; PO tetap `INSPEKSI`.
    - `DSK-PBI19-006` (P1): Simpan draf lalu revisi nilai sebelum finalisasi → 1 record `DRAF`, nilai terbaru tersimpan, PO tetap `INSPEKSI`.
    - `DSK-PBI19-033` (P0, isolasi): Inspector lain ditolak `403` membuka draf milik Inspector utama.
    - `DSK-PBI19-037` (P0, isolasi): Buyer perusahaan lain di luar PO ditolak `403` melihat laporan final.

## Penilaian
- Dipakai: Keempat berkas tes & Page Object (`Pbi18Page`, `Pbi18Test`, `Pbi19Page`, `Pbi19Test`) menggunakan selector DOM aktual dari Blade, fixture sintetis lengkap, dan asersi DB independen. Perubahan PBI-20 (`SYM-24`) diamankan ke branch lokal `rosita-pbi20-wip` (`32ce68a`) lalu branch `rosita` disinkronkan ke `origin/staging` (`ac8ccde`).
- Ditolak/diperbaiki dan alasannya:
  - Memperbaiki kolom fixture di `Pbi18Test`: `companies.lokasi` → `companies.alamat` dan `categories.wajib_uji_lab` → `categories.wajib_sertifikat_lab` sesuai DDL aktual.
  - Mempersempit selector tombol submit di `Pbi18Page` & `Pbi18Test` dari `form button[type="submit"]` menjadi `form[action$="/tugaskan"] button[type="submit"]` karena layout `layouts.app` memuat form logout lebih awal di DOM.
  - Menyesuaikan ekspektasi label `StatusMap` pada `Pbi19Test` (`DSK-PBI19-024`) dari `Tidak Lolos` menjadi `Tidak lolos` sekaligus menambah asersi `Gagal Inspeksi`.
- Kesalahan AI yang ditemukan: Tiga penyesuaian di atas (nama kolom fixture DDL PBI-18, selector form submit yang terkena form logout, dan huruf kapital label `StatusMap` PBI-19) ditemukan saat eksekusi browser aktual dan seluruhnya diperbaiki tanpa melemahkan asersi.

## Bukti
- SHA basis: `ac8ccde` (`origin/staging`); backup PBI-20 di branch lokal `rosita-pbi20-wip` (`32ce68a`).
- Lingkungan uji: PHP `8.4.13`, MySQL `8.4.13`, Chrome `158.0.8127.109`, ChromeDriver `158.0.8127.107`, Laravel Dusk `8.9.0`.
- Commit/PR: Menunggu persetujuan akhir publikasi PR khusus tes Dusk (`SYM-21`, `SYM-22`, `SYM-23`) ke `staging`.
- Test:
  - `scripts/dusk-pilot.ps1 -Group dusk-pilot -Repeat 2`: **3/3 lulus** di kedua putaran (`31` asersi; `89,6 dtk` & `31,3 dtk`; JUnit: `storage/framework/dusk-pilot/38a64d7a50b2/run-1.xml` & `run-2.xml`).
  - `scripts/dusk-pilot.ps1 -Group SYM-21 -Repeat 1`: **5/5 lulus** (`56` asersi, `82,8 dtk`; JUnit: `storage/framework/dusk-pilot/2e9a88ce1996/run-1.xml`).
  - `scripts/dusk-pilot.ps1 -Group SYM-22 -Repeat 1`: **5/5 lulus** (`36` asersi, `59,7 dtk`; JUnit: `storage/framework/dusk-pilot/0cef98e9da55/run-1.xml`).
  - `scripts/dusk-pilot.ps1 -Group SYM-23 -Repeat 1`: **6/6 lulus** (`44` asersi, `88,2 dtk`; JUnit: `storage/framework/dusk-pilot/879d5775f010/run-1.xml`).
  - `php vendor/bin/pint --test` pada seluruh 6 berkas Dusk: **lulus** (`passed`).
