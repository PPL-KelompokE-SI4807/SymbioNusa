# SymbioNusa

**Platform B2B ekonomi sirkular untuk sisa produksi industri non-B3**

SymbioNusa mempertemukan perusahaan penghasil sisa produksi industri dengan perusahaan yang membutuhkan bahan baku sekunder. Seller dapat menawarkan material seperti potongan plastik atau sisa kain. Buyer dapat mencari material, menegosiasikan penawaran, dan memesan. Inspector dan Admin/DLH mendukung verifikasi dan pengawasan sepanjang transaksi.

Proyek ini dikembangkan oleh **Kelompok SI-48-07 B-A** untuk mata kuliah **Proyek Perangkat Lunak, Telkom University**, dengan tema **SDG 12 (Konsumsi dan Produksi yang Bertanggung Jawab)**.

[Staging](https://symbionusa.me/) · [Demo lokal](#mencoba-demo-lokal) · [Hasil uji staging](#hasil-uji-staging)

[Fitur](#fitur-utama) · [Arsitektur](#arsitektur) · [Setup lokal](#menjalankan-secara-lokal) · [Pengujian](#pengujian) · [Tim dan PBI](#tim-dan-pembagian-pbi) · [Sprint](#sprint-dan-capaian-integrasi)

![Halaman utama SymbioNusa di staging dengan contoh listing pelet plastik](docs/screenshots/staging-landing.jpg)

*Halaman utama staging, diambil 23 Desember 2026. Listing pada gambar menggunakan data demo.*

## Fitur utama

- **Katalog dan pasokan.** Seller menawarkan material non-B3 dan mencatat jadwal pasokan. Buyer dapat mencari listing, mengajukan permintaan material, dan memantau kategori yang dibutuhkan.
- **Negosiasi dan pemesanan.** Buyer mengajukan permintaan penawaran (RFQ). Setelah kedua pihak sepakat, Buyer membuat pesanan pembelian (PO) dan Seller mengonfirmasinya.
- **Verifikasi dan inspeksi.** Admin/DLH memverifikasi perusahaan dan menugaskan Inspector. Inspector memeriksa dokumen non-B3 dan mencatat hasil inspeksi.
- **Tagihan dan logistik.** Seller menerbitkan invoice dan memverifikasi bukti transfer yang diunggah Buyer. Setelah prasyarat terpenuhi, Seller mencatat pengiriman dan membuat manifes. Dana ditransfer melalui bank di luar aplikasi.
- **Penerimaan dan sengketa.** Buyer mencatat berat dan kadar air saat penerimaan. Aplikasi mengevaluasi toleransi PO dan membuka tiket sengketa jika hasilnya di luar batas.
- **Pemantauan dan dampak.** Riwayat status, notifikasi, ulasan, serta metrik tonase, penghematan biaya dan estimasi emisi membantu pengguna menelusuri transaksi dan hasil pemanfaatan material.

| Peran | Aktivitas utama |
| --- | --- |
| **Seller** | Mengelola listing dan pasokan, menanggapi RFQ, mengonfirmasi PO, menerbitkan invoice, dan mencatat pengiriman. |
| **Buyer** | Mencari material, bernegosiasi, membuat PO, mengunggah bukti transfer, dan mencatat penerimaan. |
| **Inspector** | Menangani penugasan, memverifikasi dokumen non-B3, dan mencatat hasil pemeriksaan material. |
| **Admin/DLH** | Mengelola verifikasi perusahaan, registri Inspector, kategori dan faktor dampak, serta memantau transaksi dan menangani sengketa. |

### Cakupan dan batasan

SymbioNusa berfokus pada transaksi antarperusahaan untuk material non-B3. Perusahaan melalui verifikasi sebelum dapat bertransaksi. Buyer dan Seller menyelesaikan transfer melalui bank, sementara aplikasi mencatat invoice dan verifikasi bukti transfer. Listing, transaksi, dan angka dampak yang diberi label demo menggunakan data simulasi.

## Teknologi

| Bagian | Teknologi |
| --- | --- |
| Aplikasi dan database | PHP 8.3, Laravel 13, Eloquent, MySQL 8.0 |
| Antarmuka dan aset | Blade, Livewire 4, Alpine.js, Tailwind CSS 4, Vite 8 |
| Dokumen PDF | Dompdf |
| Pengujian dan kualitas kode | PHPUnit 12, Laravel Dusk, Laravel Pint, Larastan, GitHub Actions |

Versi dependensi dikunci di [composer.lock](composer.lock) dan [package-lock.json](package-lock.json).

## Arsitektur

SymbioNusa berjalan sebagai satu aplikasi Laravel. Blade dan Livewire menyajikan halaman berdasarkan peran, sementara middleware dan Policy memeriksa akses ke aksi dan data. Layanan di `app/Services/` menjalankan aturan bisnis. Eloquent mengakses data transaksi di MySQL, dan Laravel Storage menangani berkas seperti lampiran listing dan dokumen transaksi.

```mermaid
flowchart LR
    Users[Seller, Buyer, Inspector, Admin/DLH] --> UI[Blade dan Livewire]
    subgraph App[Aplikasi Laravel]
        UI --> Actions[Rute, controller, dan aksi Livewire]
        Actions --> Access[Validasi dan otorisasi]
        Access --> Services[Layanan bisnis]
        Services --> Models[Model Eloquent]
    end
    Models --> DB[(MySQL 8.0)]
    Services --> Files[Laravel Storage dan dokumen PDF]
```

- `OrderStateMachine` mengatur perpindahan status PO dan mencatat riwayatnya. PO menyimpan salinan toleransi kategori saat dibuat sehingga perubahan kategori berikutnya tidak mengubah acuan penerimaan PO lama.
- `ToleranceEvaluator` memakai hasil timbang dan kadar air untuk menentukan apakah penerimaan sesuai toleransi. `ImpactCalculator` memakai faktor dampak untuk menghitung metrik pemanfaatan material.
- GitHub Actions menjalankan pemeriksaan CI. Workflow deploy untuk branch `staging` memasang dependensi, membangun aset, menjalankan migrasi, dan mengecek kesehatan aplikasi di OCI. [Workflow CI](.github/workflows/ci.yml) · [Workflow staging](.github/workflows/deploy-staging.yml)

[Aturan bisnis](docs/project-knowledge/business-rules.md) · [ERD](docs/ERD.png) · [DDL](docs/DDL%20ERD%20SymbioNusa.sql)

## Menjalankan secara lokal

### 1. Siapkan prasyarat

- Git, PHP 8.3 atau versi yang kompatibel dengan `composer.lock`, dan Composer 2. Siapkan ekstensi PHP seperti `pdo_mysql`, `mbstring`, `intl`, `gd`, dan `zip`.
- MySQL 8.0 yang berjalan secara lokal.
- Node.js 22.12+ pada seri 22, beserta npm. Vite juga mendukung Node.js 20.19+ pada seri 20.
- Koneksi internet untuk memasang dependensi dan mengunduh font Figtree saat build aset.

### 2. Kloning repo dan siapkan konfigurasi

Perintah berikut memakai PowerShell. Gunakan `staging` untuk mengikuti branch integrasi tim.

```powershell
git clone --branch staging https://github.com/PPL-KelompokE-SI4807/SymbioNusa.git
Set-Location SymbioNusa
composer install
Copy-Item .env.example .env
php artisan key:generate
```

Jalankan SQL berikut di MySQL lokal, misalnya melalui MySQL Workbench atau klien `mysql`.

```sql
CREATE DATABASE IF NOT EXISTS symbionusa_db
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Edit `.env` agar memakai database tersebut dan sesuaikan pengguna serta kata sandi MySQL lokal.

```dotenv
APP_ENV=local
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=symbionusa_db
DB_USERNAME=root
DB_PASSWORD=
```

### 3. Siapkan database dan bangun aset

```powershell
php artisan migrate --seed
php artisan storage:link
npm ci
npm run build
php artisan serve --host=127.0.0.1 --port=8000
```

Buka [http://127.0.0.1:8000](http://127.0.0.1:8000). Saat mengembangkan antarmuka, jalankan `npm run dev` di terminal kedua untuk memuat perubahan aset secara otomatis.

Jika `storage:link` gagal karena izin Windows, aktifkan Developer Mode atau jalankan perintah tersebut dari terminal dengan izin membuat tautan simbolis. Setelah mengubah konfigurasi pada instalasi yang memiliki cache, jalankan `php artisan config:clear`.

## Mencoba demo lokal

Buka [halaman masuk lokal](http://127.0.0.1:8000/login), lalu pilih tombol akun demo **Seller**, **Buyer**, **Inspector**, atau **Admin**. Akun dibuat oleh `php artisan migrate --seed` dan tombol masuk demo aktif secara bawaan di lingkungan `local`. Gunakan profil browser terpisah agar sesi tiap peran tetap terbuka.

Contoh skenario transaksi menggunakan data fiktif.

1. **Seller** menerbitkan listing material non-B3. **Buyer** membuka detail listing dan mengirim RFQ.
2. **Seller** menanggapi atau menawar balik. Setelah penawaran disepakati, **Buyer** membuat PO dan **Seller** mengonfirmasinya.
3. **Admin/DLH** menugaskan **Inspector**. Inspector memeriksa dokumen non-B3 dan mencatat hasil inspeksi untuk PO tersebut.
4. Setelah PO lolos inspeksi, **Seller** menerbitkan invoice. **Buyer** mengunggah bukti transfer simulasi dan Seller memverifikasinya.
5. Setelah pembayaran disetujui dan dokumen non-B3 terverifikasi, **Seller** membuat manifes dan mencatat kedatangan. **Buyer** mencatat hasil penerimaan. Lihat status akhir dan riwayat PO yang sama pada kedua akun.

Untuk mendemonstrasikan beberapa kondisi transaksi dari data yang sudah tersedia, isi database **lokal** dengan skenario tambahan.

```powershell
php artisan db:seed --class=DemoScenarioSeeder
```

Lihat [panduan data simulasi](docs/setup-guides/DATA_SIMULASI_OCI.md) untuk cakupan data dan [skenario lintas peran](docs/testing/laravel-dusk/E2E.md) untuk prasyarat dan hasil yang diharapkan tiap langkah. Halaman utama [staging](https://symbionusa.me/) dapat dibuka langsung. Untuk mencoba modul yang membutuhkan akun, koordinasikan akses dengan tim.

## Hasil uji staging

Uji penerimaan di staging pada **22 Desember 2026** menggunakan data simulasi dan empat peran pengguna. Tautan ke transaksi contoh memerlukan akun dengan akses ke data tersebut. [Commit yang diuji (`3129e54`)](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/commit/3129e544324ec605641bf0400a75e7e126512018)

| Skenario | Hasil yang diamati | Bukti |
| --- | --- | --- |
| **Transaksi dari RFQ sampai penerimaan** | Buyer dan Seller menyepakati 100 kg × Rp7.500/kg. Pesanan lolos inspeksi dan bukti transfer simulasi disetujui. Buyer mencatat 100 kg dengan kadar air 3%. Penerimaan masuk toleransi dan PO berstatus **Selesai**. | [RFQ-0095](https://symbionusa.me/rfq/95) · [PO-0077](https://symbionusa.me/po/77) · [GR-0026](https://symbionusa.me/penerimaan/26) |
| **Penerimaan di luar toleransi** | Buyer mencatat 3.900 kg, di bawah batas minimal 3.920 kg. Aplikasi mencatat penerimaan, mengubah PO menjadi **Sengketa**, dan membuka tiket dengan alasan **Selisih tonase**. | [PO-0070](https://symbionusa.me/po/70) · [GR-0027](https://symbionusa.me/penerimaan/27) |
| **Ekspor pengawasan DLH** | Admin/DLH mengunduh XLSX tanpa filter. Struktur berkas berisi satu lembar, empat baris data, dan kolom **Status Tindak Lanjut**. | [Implementasi dan tes ekspor di PR #53](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/pull/53) |

Hasil di atas berlaku untuk commit dan skenario yang tercatat. Status persetujuan UAT oleh perwakilan pengguna belum terkonfirmasi. [CI untuk commit uji](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/actions/runs/50774662819) · [Deployment saat uji](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/actions/runs/50774663083)

## Pengujian

Buat database MySQL lokal terpisah khusus untuk tes fitur.

```sql
CREATE DATABASE IF NOT EXISTS symbionusa_test
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Salin `.env` ke `.env.testing`, set `APP_ENV=testing` dan `DB_DATABASE=symbionusa_test`, lalu periksa bahwa host dan kredensialnya mengarah ke MySQL lokal. Tes fitur dapat membangun ulang tabel pada database pengujian.

```powershell
php artisan config:clear
php artisan test
php vendor/bin/pint --test
php vendor/bin/phpstan analyse --memory-limit=1G --no-progress
npm run build
```

Lihat [workflow CI](.github/workflows/ci.yml) untuk urutan pemeriksaan otomatis dan [panduan Laravel Dusk](docs/testing/laravel-dusk/README.md) untuk tes browser.

## Struktur repositori

| Lokasi | Isi |
| --- | --- |
| `app/Http/` dan `routes/` | Rute, controller, validasi permintaan, serta middleware. |
| `app/Models/`, `app/Policies/`, dan `app/Services/` | Model Eloquent, otorisasi, dan logika bisnis. |
| `resources/` | Tampilan Blade dan Livewire, CSS, serta JavaScript. |
| `database/` | Migrasi, factory, dan seeder. |
| `tests/` | Unit test, feature test, dan browser test. |
| `docs/` | Proposal, desain, aturan bisnis, bukti pengujian, dan log AI. |

## Dokumentasi dan kontribusi

- [Proposal proyek](docs/design/Proposal_SymbioNusa_lengkap.md) dan [aturan bisnis](docs/project-knowledge/business-rules.md).
- [Desain database](docs/project-knowledge/database-design.md) dan [DDL SymbioNusa](docs/DDL%20ERD%20SymbioNusa.sql).
- [Panduan desain antarmuka](docs/design/README.md) dan [pemetaan PBI](docs/project-knowledge/pbi-traceability.md).
- [Aturan kontribusi dan kepemilikan modul](AGENTS.md) serta [template log penggunaan AI](docs/ai-log/TEMPLATE.md).

Anggota tim bekerja di branch masing-masing dan mengajukan pull request ke `staging`. Cantumkan ID PBI dan issue Jira, perubahan yang dikerjakan, bukti pengujian, serta log AI sesuai panduan tim. [Template pull request](.github/pull_request_template.md)

## Tim dan pembagian PBI

Enam anggota mengerjakan **20 Product Backlog Items (PBI) bisnis** dan empat fondasi bersama (FND-01–04) yang mencakup login, logout, reset kata sandi, dan dasbor dasar. Kolom sprint mengikuti pembagian di proposal.

| Anggota | NIM | Peran dan fokus modul | Sprint 1 | Sprint 2 |
| --- | --- | --- | --- | --- |
| **Mayhesa Rachmadiharja** | `102022400163` | Project Manager & Full-stack Developer · data induk, dampak, dan integrasi | **PBI-01** Registri Inspector<br>**PBI-02** Kategori, spesifikasi, dan toleransi | **PBI-03** Parameter dampak dan faktor emisi |
| **Achmad Dhafi Fadilah** | `102022400362` | Full-stack Developer · transaksi dan status pesanan | **PBI-04** RFQ dan negosiasi<br>**PBI-05** Purchase order | **PBI-06** Invoice dan tagihan |
| **Haris Permana** | `102022400355` | Full-stack Developer · profil perusahaan dan katalog Seller | **PBI-08** Profil dan verifikasi perusahaan<br>**PBI-09** Listing sisa produksi | **PBI-10** Jadwal pasokan berkala |
| **Inaya Keisha Sukmawardy** | `102022400105` | Full-stack Developer · logistik, penerimaan, dan migrasi basis data | **PBI-11** Pengiriman dan manifes<br>**PBI-12** Penerimaan dan toleransi | **PBI-13** Sengketa dan klaim |
| **M Zacky Aghaatsa** | `102022400034` | Full-stack Developer · pembayaran, kebutuhan Buyer, dan notifikasi | **PBI-07** Verifikasi pembayaran<br>**PBI-14** Kebutuhan bahan baku | **PBI-15** Ulasan mitra<br>**PBI-16** Daftar pantau dan notifikasi |
| **Rosita Jian Syahiirah** | `102022430050` | Full-stack Developer · inspeksi dan pengawasan DLH | **PBI-17** Verifikasi dokumen non-B3<br>**PBI-18** Penugasan inspeksi | **PBI-19** Laporan hasil mutu<br>**PBI-20** Pengawasan DLH |

[Pembagian dalam proposal](docs/design/Proposal_SymbioNusa_lengkap.md) · [Pemetaan PBI, Jira, PR, dan skenario uji](docs/project-knowledge/pbi-traceability.md#jejak-implementasi-dan-pengujian)

## Sprint dan capaian integrasi

| Sprint | Periode tercatat di Jira | Fokus | Capaian integrasi ke `staging` |
| --- | --- | --- | --- |
| **Sprint 1** | 26 Oktober–22 November 2026 | Fondasi, data induk, verifikasi perusahaan, katalog, RFQ dan PO, pembayaran, serta penugasan dan verifikasi dokumen. | Review mencatat **4 fondasi dan 10 dari 12 PBI rencana** terintegrasi hingga penutupan pada **23 November**. PBI-11 dan PBI-12 dilanjutkan ke integrasi Sprint 2. |
| **Sprint 2** | 23 November–24 Desember 2026 | Penyelesaian alur transaksi, termasuk laporan inspeksi, invoice, pengiriman, penerimaan dan sengketa, serta dampak, ulasan, dan pengawasan DLH. | **10 PBI tambahan**, termasuk dua item lanjutan. Jejak merge untuk seluruh 20 PBI bisnis tercakup pada commit uji staging **22 Desember**. |

Kolom capaian dihitung dari integrasi kode pada titik pemeriksaan yang disebutkan. Status penutupan Sprint 2 belum terkonfirmasi pada pemeriksaan Jira 23 Desember. [Backlog Sprint 1](docs/SPRINT_1_BACKLOG.md) · [Burnup Jira](https://symbionusa.atlassian.net/jira/software/projects/SYM/boards/1/reports/burnup) · [Riwayat integrasi 20 PBI](docs/project-knowledge/pbi-traceability.md#jejak-implementasi-dan-pengujian)
