# Log AI: 2026-12-09 | Review Follow-up | Antigravity | Haris

- **PBI terkait:** PBI-10 (SYM-14: Jadwal Pasokan Berkala) — PR [#31](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/pull/31)
- **Tujuan sesi:** Menindaklanjuti 4 temuan wajib dan 2 saran dari review `MayhesaR` pada commit `b5e634b`, menjalankan uji konkurensi, verifikasi UI 360/1024/1440 px, push ke `origin/haris`, memantau CI, membalas 6 thread review, dan meminta re-review.
- **Konteks yang diberikan ke agent (berkas/halaman):**
  - 6 komentar review PR #31 (`4856143011`, `4856143025`, `4856143039`, `4856143049`, `4856143057`, `4856143064`)
  - `AGENTS.md`, `docs/PANDUAN_AGENT_ANGGOTA.md` (§6.4 & §8), `docs/DDL ERD SymbioNusa.sql`

## Ringkasan perubahan
1. **Temuan A (Lock & kapasitas di transaksi):** `SupplyScheduleService::createSchedule()` dan `updateSchedule()` kini mengunci baris `Listing` (`lockForUpdate()`) terlebih dahulu, lalu mengunci baris `SupplySchedule` aktif terkait dan memvalidasi kapasitas/overlap via `assertCapacityWithinLimit()` dan `calculateOverlappingActiveVolume()` di dalam transaksi.
2. **Temuan B (Validasi tanggal tidak valid):** `ValidatesSupplySchedule`, `StoreSupplyScheduleRequest`, dan `UpdateSupplyScheduleRequest` menghentikan callback `after` bila validasi dasar field `listings_id_listings`, `volume_per_periode_kg`, `mulai`, atau `selesai` gagal sehingga format tanggal salah mengembalikan error validasi (bukan HTTP 500).
3. **Temuan C (Jadwal kedaluwarsa):** Menambahkan `SupplySchedule::scopeActiveNotExpired()` (zona `Asia/Jakarta`, `selesai` kosong atau `>=` hari ini), diterapkan pada `Listing::activeSupplySchedules()`, katalog Buyer, panel aktif detail Seller, proyeksi 3 bulan, dan hitungan aktif; kalender tetap mempertahankan riwayat periode aktif pada bulan lampau.
4. **Temuan D (Dialog Kaca penghentian):** Mengganti `confirm()` native di `resources/views/seller/schedules/index.blade.php` dengan dialog Kaca (`role="dialog"`, `aria-modal="true"`) yang menampilkan nama listing, periode, volume, konsekuensi permanen, urutan tombol `Batal` sebelum `Hentikan`, fokus awal ke `Batal`, perangkap `Tab`, serta `Esc` yang mengembalikan fokus ke tombol pembuka.
5. **Saran 1 (Presisi desimal volume):** Menambahkan `Format::kgDecimal()` (hingga 2 angka desimal format Indonesia) dan menerapkannya pada katalog, tabel jadwal, kalender, proyeksi, detail listing Seller, dan pesan kapasitas.
6. **Saran 2 (Policy di UpdateSupplyScheduleRequest):** `UpdateSupplyScheduleRequest::authorize()` kini memakai `$user->can('update', $schedule)` sehingga GET edit dan PUT update berbagi aturan `SupplySchedulePolicy` (termasuk 403 untuk jadwal `DIHENTIKAN`).

## Bukti & Pengujian
- **Uji konkurensi MySQL 2 proses paralel:** Listing 5.000 kg dengan 2 proses PHP terpisah masing-masing mencoba menyimpan 3.000 kg -> 1 berhasil (`OK:1`), 1 ditolak (`Total volume jadwal aktif pada periode yang sama melebihi kapasitas listing (sisa kuota jadwal tersedia: 2.000 kg).`), `FINAL_COUNT=1; FINAL_SUM=3000`.
- `php artisan test --group=SYM-14` -> 13 passed (90 assertions)
- `php artisan test` -> passed (226 tests, 226 passed, 1110 assertions, 43.92s)
- `php vendor/bin/pint --test` -> passed
- `php vendor/bin/phpstan analyse --memory-limit=1G --no-progress` -> passed (0 errors)
- `npm run build` -> passed
- `git diff --check` -> passed
- **Verifikasi UI Browser (`127.0.0.1:8010`):**
  - 1440px, 1024px, 360px: 0 overflow horizontal halaman.
  - Dialog Kaca penghentian sempat ditemukan bug `@js(...)` tidak terkompilasi di atribut komponen Blade; diperbaiki dengan `data-stop-payload` + `JSON.parse($el.dataset.stopPayload)` dan diuji ulang: fokus awal ke `Batal`, `Tab` berputar di dalam dialog, `Esc` menutup dan mengembalikan fokus ke tombol pemicu, dan konfirmasi `Hentikan` berhasil.
  - Demo Buyer: `/seller/jadwal-pasokan` -> 403 Forbidden; `/katalog/1` menampilkan kartu `Jadwal Pasokan Berkala`.
