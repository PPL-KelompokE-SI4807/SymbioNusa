# PBI Traceability — SymbioNusa

> Dokumen ini memetakan seluruh Fondasi (FND-01 s.d. FND-04) dan PBI (PBI-01 s.d. PBI-20) ke dalam kebutuhan aktor, database, komponen teknis, dan acceptance criteria.

| ID | Nama PBI / Fondasi | Aktor Utama | Tabel DB Utama | Komponen Teknis Utama (Model, Service, Policy) | Acceptance Criteria Utama |
|---|---|---|---|---|---|
| **FND-01** | Login | Semua Peran | `users`, `companies` | `Auth`, `LoginRequest`, `AuthenticatedSessionController` | Pengguna dapat masuk dengan email dan `password_hash`, diarahkan ke dashboard sesuai peran. |
| **FND-02** | Logout | Semua Peran | `users` | `AuthenticatedSessionController` | Sesi aktif diakhiri dan token CSRF diregenerasi. |
| **FND-03** | Reset Password | Semua Peran | `users`, `password_reset_tokens` | `PasswordResetLinkController`, `NewPasswordController` | Permintaan tautan reset via email dan form ubah sandi baru berfungsi. |
| **FND-04** | Main Dashboard Dasar | Semua Peran | Berbagai tabel | Dashboard Controllers / Livewire Layouts | Kerangka halaman utama per peran menampilkan navigasi dan kartu ringkasan modul. |
| **PBI-01** | Registri Inspector | Admin, Inspector | `inspector_profiles`, `users` | `InspectorService`, `InspectorPolicy` | Admin mendaftarkan inspector beserta wilayah dan sertifikasi; status otomatis nonaktif jika kedaluwarsa. |
| **PBI-02** | Master Kategori & Toleransi | Admin | `categories` | `CategoryService`, `CategoryPolicy` | Admin mengelola kategori hierarkis, templat spesifikasi JSON, toleransi susut, dan tanda `is_b3_prohibited`. |
| **PBI-03** | Parameter Dampak & Faktor Emisi | Admin | `impact_factors` | `ImpactFactorService`, `ImpactCalculator` | Admin mengelola faktor emisi berversi dengan tanggal berlaku; versi historis tetap terjaga untuk order lama. |
| **PBI-04** | RFQ & Negosiasi Penawaran | Buyer, Seller | `rfq_contracts`, `rfq_offers`, `listings` | `RfqService`, `RfqPolicy` | Buyer ajukan RFQ; Seller terima, tolak, atau *counter-offer* (maks 5 putaran). |
| **PBI-05** | Purchase Order (PO) | Buyer, Seller | `purchase_orders`, `rfq_contracts` | `OrderStateMachine`, `PoService`, `PoPolicy` | Buyer buat PO (snapshot toleransi); Seller konfirmasi dengan stok di-lock via `lockForUpdate()`. |
| **PBI-06** | Penerbitan Invoice | Seller, Buyer | `invoices`, `purchase_orders` | `InvoiceNumberGenerator`, `InvoiceService`, `InvoicePolicy` | Seller menerbitkan invoice resmi atas PO Lolos Inspeksi; unduh PDF via dompdf; fitur *void*. |
| **PBI-07** | Verifikasi Pembayaran | Buyer, Seller | `payments`, `invoices` | `NotificationService`, `PaymentService`, `PaymentPolicy` | Buyer upload bukti transfer; Seller verifikasi atau tolak; valid mengubah status order ke `DIBAYAR`. |
| **PBI-08** | Profil & Verifikasi Perusahaan | Perusahaan, Admin | `companies`, `company_documents` | `EnsureCompanyVerified`, `CompanyService`, `CompanyPolicy` | Perusahaan kelola profil & dokumen legalitas; Admin verifikasi; hanya perusahaan terverifikasi bisa transaksi. |
| **PBI-09** | Listing Sisa Produksi | Seller | `listings`, `listing_attachments`, `categories` | `ListingService`, `ListingPolicy` | Seller buat listing (spesifikasi, volume, harga, bukti non-B3); otomatis ditolak jika kategori B3. |
| **PBI-10** | Jadwal Pasokan Berkala | Seller | `supply_schedules`, `listings` | `SupplyScheduleService`, `SupplySchedulePolicy` | Seller menetapkan jadwal pasokan berulang (mingguan/bulanan) per listing. |
| **PBI-11** | Pengiriman & Manifes Angkut | Seller, Buyer | `shipments_manifests`, `shipment_documents` | `ManifestGenerator`, `ShipmentPolicy` | Seller catat logistik (syarat: dibayar & dokumen non-B3 OK); sistem terbitkan Manifes Angkut PDF. |
| **PBI-12** | Penerimaan Barang & Realisasi Tonase | Buyer, Seller | `goods_receipts`, `purchase_orders` | `ToleranceEvaluator`, `OrderStateMachine`, `GoodsReceiptPolicy` | Buyer catat berat/kadar air; `ToleranceEvaluator` cek toleransi (dalam $\rightarrow$ Selesai, luar $\rightarrow$ Sengketa). |
| **PBI-13** | Sengketa & Klaim Ketidaksesuaian | Buyer, Seller, Admin | `disputes`, `purchase_orders` | `DisputeService`, `OrderStateMachine`, `DisputePolicy` | Pengelolaan tiket sengketa dan putusan penyelesaian oleh Admin. |
| **PBI-14** | Kebutuhan Bahan Baku Sekunder | Buyer | `demand_requests`, `categories` | `DemandService`, `DemandPolicy` | Buyer publikasikan kebutuhan bahan baku; Seller melihat lewat papan kebutuhan. |
| **PBI-15** | Ulasan & Rating Mitra | Seller, Buyer | `reviews`, `purchase_orders` | `ReviewService`, `ReviewPolicy` | Saling beri ulasan pasca order Selesai; sunting maksimal 7 hari; hitung skor rata-rata. |
| **PBI-16** | Daftar Pantau & Peringatan | Semua Peran | `watchlists` | `MatchWatchlists`, `NotificationService`, `WatchlistPolicy` | Pengguna buat kriteria pantauan dan terima notifikasi in-app saat listing cocok dipublikasikan. |
| **PBI-17** | Verifikasi Dokumen Legalitas Non-B3 | Inspector | `document_verifications`, `purchase_orders` | `DocumentVerificationService`, `InspectionPolicy` | Inspector periksa dokumen per order via checklist dan setujui/tolak. |
| **PBI-18** | Penugasan Inspeksi | Admin | `inspections`, `purchase_orders` | `InspectorMatchingService`, `InspectionModeAdvisor`, `InspectionPolicy` | Admin tugaskan inspector berdasarkan keahlian & rekomendasi mode (Desk / Lapangan). |
| **PBI-19** | Laporan Hasil Verifikasi Mutu | Inspector | `inspection_results`, `inspections` | `InspectionEvaluator`, `OrderStateMachine`, `InspectionPolicy` | Inspector isi laporan mutu; status lulus/gagal ubah status order menjadi Lolos/Gagal Inspeksi. |
| **PBI-20** | Pengawasan & Tindak Lanjut DLH | Admin / DLH | `compliance_notes`, `companies` | `DlhdComplianceService`, `CompliancePolicy` | DLH catat temuan/peringatan perusahaan, perbarui status tindak lanjut, dan ekspor laporan Excel. |

## Jejak implementasi dan pengujian

PR pada tabel adalah rujukan integrasi tiap PBI ke `staging` hingga [commit `3129e54` yang diuji pada 22 Desember 2026](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/commit/3129e544324ec605641bf0400a75e7e126512018). Satu PR dapat mengintegrasikan beberapa PBI. Tautan Jira dan PR mengikuti izin akses repositori dan board. Kolom rencana uji mengarah ke skenario dan ekspektasi pengujian.

| PBI | PIC | Issue Jira | PR integrasi | Rencana uji |
| --- | --- | --- | --- | --- |
| **PBI-01** Registri Inspector | Mayhesa | [SYM-5](https://symbionusa.atlassian.net/browse/SYM-5) | [#14](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/pull/14) | [PBI-01](../testing/laravel-dusk/pbi/PBI-01.md) |
| **PBI-02** Kategori dan toleransi | Mayhesa | [SYM-6](https://symbionusa.atlassian.net/browse/SYM-6) | [#12](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/pull/12) | [PBI-02](../testing/laravel-dusk/pbi/PBI-02.md) |
| **PBI-03** Parameter dampak dan faktor emisi | Mayhesa | [SYM-7](https://symbionusa.atlassian.net/browse/SYM-7) | [#34](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/pull/34) | [PBI-03](../testing/laravel-dusk/pbi/PBI-03.md) |
| **PBI-04** RFQ dan negosiasi | Dhafi | [SYM-8](https://symbionusa.atlassian.net/browse/SYM-8) | [#13](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/pull/13) | [PBI-04](../testing/laravel-dusk/pbi/PBI-04.md) |
| **PBI-05** Purchase order | Dhafi | [SYM-9](https://symbionusa.atlassian.net/browse/SYM-9) | [#20](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/pull/20) | [PBI-05](../testing/laravel-dusk/pbi/PBI-05.md) |
| **PBI-06** Invoice dan tagihan | Dhafi | [SYM-10](https://symbionusa.atlassian.net/browse/SYM-10) | [#28](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/pull/28) | [PBI-06](../testing/laravel-dusk/pbi/PBI-06.md) |
| **PBI-07** Verifikasi pembayaran | Zacky | [SYM-11](https://symbionusa.atlassian.net/browse/SYM-11) | [#15](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/pull/15) | [PBI-07](../testing/laravel-dusk/pbi/PBI-07.md) |
| **PBI-08** Profil dan verifikasi perusahaan | Haris | [SYM-12](https://symbionusa.atlassian.net/browse/SYM-12) | [#22](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/pull/22) | [PBI-08](../testing/laravel-dusk/pbi/PBI-08.md) |
| **PBI-09** Listing sisa produksi | Haris | [SYM-13](https://symbionusa.atlassian.net/browse/SYM-13) | [#22](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/pull/22) | [PBI-09](../testing/laravel-dusk/pbi/PBI-09.md) |
| **PBI-10** Jadwal pasokan berkala | Haris | [SYM-14](https://symbionusa.atlassian.net/browse/SYM-14) | [#31](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/pull/31) | [PBI-10](../testing/laravel-dusk/pbi/PBI-10.md) |
| **PBI-11** Pengiriman dan manifes | Inaya | [SYM-15](https://symbionusa.atlassian.net/browse/SYM-15) | [#25](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/pull/25) | [PBI-11](../testing/laravel-dusk/pbi/PBI-11.md) |
| **PBI-12** Penerimaan barang dan toleransi | Inaya | [SYM-16](https://symbionusa.atlassian.net/browse/SYM-16) | [#26](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/pull/26) | [PBI-12](../testing/laravel-dusk/pbi/PBI-12.md) |
| **PBI-13** Sengketa dan klaim | Inaya | [SYM-17](https://symbionusa.atlassian.net/browse/SYM-17) | [#29](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/pull/29) | [PBI-13](../testing/laravel-dusk/pbi/PBI-13.md) |
| **PBI-14** Kebutuhan bahan baku | Zacky | [SYM-18](https://symbionusa.atlassian.net/browse/SYM-18) | [#15](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/pull/15) | [PBI-14](../testing/laravel-dusk/pbi/PBI-14.md) |
| **PBI-15** Ulasan mitra | Zacky | [SYM-19](https://symbionusa.atlassian.net/browse/SYM-19) | [#33](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/pull/33) | [PBI-15](../testing/laravel-dusk/pbi/PBI-15.md) |
| **PBI-16** Daftar pantau dan notifikasi | Zacky | [SYM-20](https://symbionusa.atlassian.net/browse/SYM-20) | [#35](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/pull/35) | [PBI-16](../testing/laravel-dusk/pbi/PBI-16.md) |
| **PBI-17** Verifikasi dokumen non-B3 | Rosita | [SYM-21](https://symbionusa.atlassian.net/browse/SYM-21) | [#21](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/pull/21) | [PBI-17](../testing/laravel-dusk/pbi/PBI-17.md) |
| **PBI-18** Penugasan inspeksi | Rosita | [SYM-22](https://symbionusa.atlassian.net/browse/SYM-22) | [#21](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/pull/21) | [PBI-18](../testing/laravel-dusk/pbi/PBI-18.md) |
| **PBI-19** Laporan hasil mutu | Rosita | [SYM-23](https://symbionusa.atlassian.net/browse/SYM-23) | [#38](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/pull/38) | [PBI-19](../testing/laravel-dusk/pbi/PBI-19.md) |
| **PBI-20** Pengawasan dan tindak lanjut DLH | Rosita | [SYM-24](https://symbionusa.atlassian.net/browse/SYM-24) | [#53](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/pull/53) | [PBI-20](../testing/laravel-dusk/pbi/PBI-20.md) |

### Hasil uji yang tercatat

- Pengujian staging 22 Desember mencatat alur transaksi lintas peran (PBI-04–07, PBI-11–12, PBI-17–19), sengketa otomatis (PBI-12–13), dan ekspor pengawasan DLH (PBI-20). [Ringkasan hasil dan tautan bukti](../../README.md#hasil-uji-staging)
- Hasil pilot Dusk memuat kasus yang dijalankan, versi alat, dan hasil eksekusinya. [Hasil Pilot Dusk](../testing/laravel-dusk/Hasil-Pilot.md)
