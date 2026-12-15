# Rencana induk Laravel Dusk • SymbioNusa

**13 Desember 2026 · SI-48-07 B-A · snapshot perencanaan setelah Sprint 2**

Untuk mulai mengerjakan tes, buka [panduan agent dan langkah pilot lokal](Panduan-Agent.md). Pilot sudah dijalankan pada Windows. Lihat [hasil pilot](Hasil-Pilot.md) untuk bukti dan versi alat. Angka dan status pada halaman ini merujuk pada snapshot perencanaan.

Pembaruan 15 Desember 2026. [PR #31](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/pull/31) sudah masuk staging di `59c6b0d`. PBI-10 tersedia untuk verifikasi prasyarat. Tanda terblokir untuk PBI-10 di rekap dan workbook berasal dari snapshot sebelumnya. Gunakan [catatan modul terbaru](pbi/PBI-10.md) sebelum memilih kasus.

Dosen menanyakan secara lisan apakah tim sudah menguji dengan Dusk. Tidak ada jumlah minimum atau rubrik tertulis. Target kerja terdekat adalah bukti browser yang dapat diulang minggu depan bila diperlukan. Deadline belum pasti. Mulai dengan [sembilan kasus demonstrasi](Pelaksanaan.md), kemudian perluas per PBI. Jangan mengklaim semua kasus sudah otomatis.

|Lingkup|Jumlah ID|Cara membaca|
|---|---:|---|
|20 PBI|1.053|Baca data dan prosedur bersama sebelum variasi|
|4 fondasi|58|Masuk, keluar, pemulihan akun, dashboard|
|Lintas peran|28|Urutan serah terima, termasuk kontrol serentak|
|Lintas modul|77|Akses, perilaku UI, batas kuantitatif|
|Total|1.216|947 Dusk, 267 PHPUnit, 2 gabungan|

Jumlah ID menghitung variasi yang direncanakan. Matriks 196 pasangan status dan indeks regresi adalah lampiran analisis terpisah. Pada baseline ada 171 ID terblokir, 80 bersyarat dan 965 masih perlu verifikasi prasyarat. Untuk mulai menguji PBI, cek ulang status fitur pada SHA yang dipakai dan catat hasil eksekusi aktual.

## Cara memakai paket

1. PM membaca [audit](Audit.md) dan [rencana kerja, demo dan risiko](Pelaksanaan.md). Versi Word dan PDF adalah arsip laporan PM.
2. Penanggung jawab membuka [katalog Excel](Katalog.xlsx), menyaring pemilik dan ID, lalu membaca prosedur bersama dalam dokumen modul. Markdown dan Excel menyimpan detail operasional.
3. Cocokkan [kebutuhan dan ID](Traceability.md), [elemen dan aturan](Elemen.md), [tes regresi](Regresi.md), [transisi PO](Status.md), dan [desain teknis](Teknis.md). Gunakan [data uji](Data.md) bila baris tidak menentukan variasi lain.
4. AC adalah kelompok uji lokal berdasarkan proposal dan implementasi. Satu ID mewarisi prosedur awal, mengganti hanya input pada barisnya dan berakhir dengan pemeriksaan ulang serta pembersihan. Bila teks tidak terkonfirmasi, uji makna dan catat teks aktual. Jika spesifikasi berbeda dari kode, pisahkan temuan dan minta keputusan PM.

## Indeks modul

|Dokumen|Pemilik|ID|Dusk saja|PHPUnit saja|Gabungan|P0|Terblokir|
|---|---|---:|---:|---:|---:|---:|---:|
|[PBI01 · Registri Inspector](pbi/PBI-01.md)|Mayhesa|59|46|13|0|6|0|
|[PBI02 · Kategori dan toleransi](pbi/PBI-02.md)|Mayhesa|64|55|9|0|14|0|
|[PBI03 · Faktor dampak](pbi/PBI-03.md)|Mayhesa|94|75|19|0|13|0|
|[PBI04 · RFQ dan negosiasi](pbi/PBI-04.md)|Dhafi|71|56|15|0|19|0|
|[PBI05 · Purchase Order](pbi/PBI-05.md)|Dhafi|50|32|18|0|25|0|
|[PBI06 · Penerbitan invoice](pbi/PBI-06.md)|Dhafi|52|31|21|0|24|0|
|[PBI07 · Verifikasi pembayaran](pbi/PBI-07.md)|Zacky|41|35|6|0|4|0|
|[PBI08 · Profil dan verifikasi legalitas perusahaan](pbi/PBI-08.md)|Haris|55|51|4|0|3|0|
|[PBI09 · Listing sisa produksi](pbi/PBI-09.md)|Haris|66|62|4|0|3|0|
|[PBI10 · Jadwal pasokan berkala](pbi/PBI-10.md)|Haris|35|32|3|0|4|35|
|[PBI11 · Pengiriman dan manifes angkut](pbi/PBI-11.md)|Inaya|55|51|4|0|6|0|
|[PBI12 · Penerimaan dan realisasi tonase](pbi/PBI-12.md)|Inaya|40|37|3|0|9|0|
|[PBI13 · Sengketa dan klaim ketidaksesuaian](pbi/PBI-13.md)|Inaya|57|44|13|0|4|0|
|[PBI14 · Kebutuhan bahan baku sekunder](pbi/PBI-14.md)|Zacky|48|30|18|0|14|0|
|[PBI15 · Ulasan dan rating mitra](pbi/PBI-15.md)|Zacky|44|27|17|0|16|0|
|[PBI16 · Daftar pantau dan peringatan](pbi/PBI-16.md)|Zacky|48|20|28|0|13|48|
|[PBI17 · Verifikasi dokumen legalitas non-B3](pbi/PBI-17.md)|Rosita|38|27|11|0|14|0|
|[PBI18 · Penugasan inspeksi](pbi/PBI-18.md)|Rosita|54|35|19|0|25|0|
|[PBI19 · Laporan hasil verifikasi mutu](pbi/PBI-19.md)|Rosita|37|35|2|0|17|37|
|[PBI20 · Pengawasan dan tindak lanjut DLH](pbi/PBI-20.md)|Rosita|45|37|8|0|22|45|
|[FND01 · Masuk](FND01.md)|Tim|17|13|4|0|6|0|
|[FND02 · Keluar](FND02.md)|Tim|9|7|2|0|4|0|
|[FND03 · Pemulihan akses](FND03.md)|Tim|14|11|3|0|2|0|
|[FND04 · Dashboard](FND04.md)|Tim|18|17|1|0|1|0|
|[E2E · Perjalanan lintas peran](E2E.md)|Tim|28|25|1|2|15|6|
|[Lintas · Pemeriksaan lintas modul](Lintas.md)|Tim|77|56|21|0|0|0|
