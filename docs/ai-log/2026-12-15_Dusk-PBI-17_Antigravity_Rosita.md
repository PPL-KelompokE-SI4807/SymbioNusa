# Log AI: 2026-12-15 | Testing (Laravel Dusk) | Antigravity | Rosita

- **PBI terkait:** PBI-17 (`SYM-21` — Verifikasi Dokumen Legalitas Non-B3)
- **Tujuan sesi:** Setup Laravel Dusk, verifikasi kesiapan pilot pada mesin lokal, penyusunan tes browser Dusk untuk PBI-17 berdasarkan katalog dan implementasi aktual, serta persiapan PR khusus tes Dusk ke `staging`.
- **Konteks yang diberikan ke agent (berkas/halaman):**
  - `PANDUAN_AGENT_ANGGOTA.md` (terutama bagian 0.3, 3.1, 4.4.1, 6, 7, dan prompt 10.12)
  - `AGENTS.md`
  - `docs/testing/laravel-dusk/Panduan-Agent.md`, `Hasil-Pilot.md`, `Teknis.md`, `Traceability.md`, `pbi/PBI-17.md`
  - Implementasi PBI-17: `app/Http/Controllers/DocumentVerificationController.php`, `app/Services/Inspector/DocumentVerificationService.php`, `app/Http/Requests/VerifyDocumentRequest.php`, `app/Policies/DocumentVerificationPolicy.php`, `app/Models/DocumentVerification.php`, `resources/views/inspector/verifications/index.blade.php`, `resources/views/inspector/verifications/show.blade.php`, `database/factories/DocumentVerificationFactory.php`, `tests/Feature/DocumentVerificationTest.php`, `tests/Browser/PilotTest.php`, `scripts/dusk-pilot.ps1`

## Prompt
```
Nama saya Rosita. PBI saya PBI 17.
(Prompt 10.12: Mengerjakan Laravel Dusk dari awal sampai PR dan tindak lanjut review)
```

## Ringkasan hasil
- Memeriksa status Git dan GitHub: branch lokal `rosita` berada pada SHA `981861d` (sama dengan `origin/staging`), sementara `origin/rosita` berada pada `ec4577e`. Tidak ada PR terbuka dari `rosita`; fitur PBI-17 sudah di-merge ke `staging` melalui PR #21.
- Mempertahankan seluruh perubahan lokal PBI-20 (`ComplianceNote`) yang belum di-commit di working tree `rosita`.
- Memasang paket `laravel/dusk` (`v8.9.0`) dan `php-webdriver/webdriver` (`1.16.0`) sesuai `composer.lock`, serta memasang ChromeDriver `158.0.8127.107` (cocok dengan Chrome `158.0.8127.109`) setelah mengatasi `cURL error 60` memakai CA bundle Git for Windows (`-d curl.cainfo=...`).
- Mengidentifikasi prasyarat lingkungan yang terblokir untuk menjalankan runner bersama `scripts/dusk-pilot.ps1`: mesin lokal hanya memiliki `C:\xampp\mysql\bin\mysqld.exe` (MariaDB `10.4.32`) dan belum memiliki biner **MySQL Server 8.0/9.x** untuk Windows (`--initialize-insecure`, `--mysqlx=OFF`).
- Menyusun Page Object `tests/Browser/Pages/Pbi17Page.php` dan 5 skenario Dusk PBI-17 pada `tests/Browser/Pbi17Test.php` dengan atribut `#[Group('SYM-21')]`:
  - `DSK-PBI17-011` (P0, alur utama): Inspector menyaring `MENUNGGU`, memeriksa dokumen `SURAT_NON_B3`, mencentang seluruh 5 butir checklist, menyetujui, memuat ulang detail, dan memverifikasi status `SETUJU`, `alasan = null`, checklist tersimpan, serta `Inspection` berubah ke `DIPROSES`.
  - `DSK-PBI17-012` (P0): Inspector menolak verifikasi dengan alasan valid, memuat ulang detail, dan memverifikasi status `DITOLAK`, alasan tersimpan, serta `Inspection` menjadi `DIPROSES`.
  - `DSK-PBI17-013` (P0, kasus negatif berisiko): Penolakan tanpa alasan ditolak dengan pesan `"Catatan penolakan wajib diisi jika verifikasi ditolak."` dan status tetap `MENUNGGU`.
  - `DSK-PBI17-029` (P0, kasus negatif berisiko): Isolasi antar Inspector — Inspector lain ditolak (403) saat membuka detail verifikasi milik Inspector utama.
  - `DSK-PBI17-001` (P1, mencakup filter `MENUNGGU`, `SETUJU`, `DITOLAK`): Filter status pada `/inspector/verifikasi-dokumen` hanya menampilkan PO berstatus sesuai filter.
- Memverifikasi `php -l` dan `php vendor/bin/pint --test` lulus untuk kedua berkas tes Dusk baru.

## Penilaian
- Dipakai: Page Object `Pbi17Page`, seluruh 5 metode tes di `Pbi17Test` dengan fixture sintetis (`checklist => null` agar tidak tercentang otomatis dari factory) dan selector DOM aktual Blade.
- Ditolak/diperbaiki dan alasannya: Tidak mengubah `scripts/dusk-pilot.ps1` untuk MariaDB karena runner merupakan fondasi bersama milik PM dan CI memakai MySQL 8.0; pada 2026-12-17 biner MySQL Community Server `8.4.13` tersedia lokal sehingga seluruh pilot dan `SYM-21` dapat diverifikasi penuh.
- Kesalahan AI yang ditemukan: Tidak ada kegagalan pada `SYM-21` — seluruh 5/5 tes lulus pada eksekusi pertama.

## Bukti
- SHA basis: `ac8ccde` (`origin/staging`)
- Lingkungan uji: PHP `8.4.13`, MySQL `8.4.13`, Chrome `158.0.8127.109`, ChromeDriver `158.0.8127.107`, Laravel Dusk `8.9.0`.
- Commit/PR: Menunggu persetujuan akhir publikasi PR khusus tes Dusk (`SYM-21`, `SYM-22`, `SYM-23`) ke `staging`.
- Test:
  - `scripts/dusk-pilot.ps1 -Group dusk-pilot -Repeat 2`: **3/3 lulus** di kedua putaran (`31` asersi; `89,6 dtk` & `31,3 dtk`; JUnit: `storage/framework/dusk-pilot/38a64d7a50b2/run-1.xml` & `run-2.xml`).
  - `scripts/dusk-pilot.ps1 -Group SYM-21 -Repeat 1`: **5/5 lulus** (`56` asersi, `82,8 dtk`; JUnit: `storage/framework/dusk-pilot/2e9a88ce1996/run-1.xml`).
  - `php vendor/bin/pint --test tests/Browser/Pbi17Test.php tests/Browser/Pages/Pbi17Page.php`: **lulus** (`passed`).
