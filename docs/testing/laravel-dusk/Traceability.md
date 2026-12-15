# Kebutuhan, kelompok AC dan variasi

Acuan primer docs/design/Proposal_SymbioNusa_lengkap.md pada staging. Label AC di bawah adalah pengelompokan kerja. Angka tiga digit mewarisi awalan DSK-<modul>-. Cakupan tiap klausa memerlukan konfirmasi pemilik.

## [PBI01 • Registri Inspector](pbi/PBI-01.md)

Aktor: Admin; Inspector (melihat profil sendiri). Deskripsi: Admin mendaftarkan Inspector beserta bidang keahlian (kategori material), wilayah tugas, nomor dan berkas sertifikasi, serta masa berlaku. Status Inspector otomatis menjadi nonaktif ketika sertifikasi kedaluwarsa dan hanya Inspector aktif yang dapat dipilih pada penugasan. Admin dapat mencari dan menyaring registri berdasarkan keahlian, wilayah, dan status. Tujuan bisnis: memastikan hanya Inspector yang berkompeten dan berwenang yang dapat menilai material.

|AC lokal|Dusk atau gabungan|PHPUnit saja|
|---|---|---|
|Registrasi|001|—|
|Validasi id_user|002|003, 004, 005, 006|
|Validasi bidang_keahlian|007, 008|009, 010, 011, 012|
|Validasi wilayah_tugas|013, 014|015|
|Validasi no_sertifikat|016, 017, 018, 019|020|
|Validasi berlaku_sampai|021, 022, 023, 024|025|
|Validasi sertifikat|026, 027, 028, 029, 030, 031, 032, 033|—|
|Daftar q|034, 035|—|
|Daftar keahlian|036|—|
|Daftar wilayah|037|—|
|Daftar status|038|—|
|Siklus profil|039, 040, 041, 042, 043, 044, 045|—|
|Keluarkan alasan|046, 047, 048, 049|050|
|Profil sendiri|051, 052, 053, 054|—|
|Kedaluwarsa|—|055|
|Akses|056, 057, 058, 059|—|

## [PBI02 • Kategori dan toleransi](pbi/PBI-02.md)

Aktor: Admin. Deskripsi: Admin membuat kategori material hierarkis (induk dan subkategori), mendefinisikan templat parameter spesifikasi (misalnya kadar air, ukuran, tingkat kebersihan) beserta parameter wajibnya, serta menandai kategori yang dilarang karena tergolong B3. Setiap kategori juga memuat toleransi selisih tonase (%), batas kadar air maksimum beserta toleransinya (bila relevan), tingkat risiko (rendah atau tinggi), dan penanda wajib tidaknya sertifikat uji laboratorium. Kategori yang masih dipakai listing aktif tidak dapat diarsipkan, dan perubahan toleransi tidak memengaruhi PO yang sudah berjalan. Tujuan bisnis: menyeragamkan klasifikasi dan standar spesifikasi material agar penawaran dapat dibandingkan, bebas B3, dan memiliki batas toleransi yang jelas.

|AC lokal|Dusk atau gabungan|PHPUnit saja|
|---|---|---|
|Hierarki|001, 002|—|
|Validasi nama|003, 004, 005|006|
|Validasi categories_id_categories|007|008, 009|
|Validasi toleransi_susut_persen|010, 011, 012, 013, 014, 015, 016|017|
|Validasi kadar_air_maks_persen|018, 019, 020, 021, 022, 023, 024|025|
|Validasi toleransi_kadar_air_poin|026, 027, 028, 029, 030, 031, 032|033|
|Validasi tingkat_risiko|034, 035|036, 037|
|Validasi spec_schema_json|038, 039, 040, 041, 042, 043, 044, 045, 046, 047|—|
|JSON|048|—|
|Daftar q|049|—|
|Daftar status|050|—|
|Daftar tingkat_risiko|051|—|
|Perubahan|053, 054, 055, 056, 057, 058, 059, 060|052|
|Akses|061, 062, 063, 064|—|

## [PBI03 • Faktor dampak](pbi/PBI-03.md)

Aktor: Admin. Deskripsi: Admin mengelola faktor emisi (pembuangan awal, bahan primer, pemrosesan, angkutan), substitution rate, serta harga referensi bahan primer dan biaya buang per kategori. Setiap perubahan membuat versi baru dengan tanggal berlaku; hanya satu versi aktif per kategori, dan hasil perhitungan lama tetap memakai versi saat transaksi selesai. Tersedia simulasi pratinjau dampak untuk contoh volume. Tujuan bisnis: menjaga dasar perhitungan dampak tetap valid, dapat dilacak, dan dapat diperbarui.

|AC lokal|Dusk atau gabungan|PHPUnit saja|
|---|---|---|
|Simulasi|001|—|
|Versi|002|—|
|Aktivasi|003|—|
|Validasi categories_id_categories|004|005, 006, 007|
|Validasi berlaku_dari|008, 009, 010|011, 012|
|Validasi ef_buang|013, 014, 015, 016, 017, 018|019|
|Validasi ef_virgin|020, 021, 022, 023, 024, 025|026|
|Validasi ef_proses|027, 028, 029, 030, 031, 032|033|
|Validasi ef_trans|034, 035, 036, 037, 038, 039|040|
|Validasi harga_virgin_ref|041, 042, 043, 044, 045, 046|047|
|Validasi biaya_buang_ref|048, 049, 050, 051, 052, 053|054|
|Validasi substitution_rate|055, 056, 057, 058, 059, 060|061|
|Simulasi sample_weight|062, 063, 064, 065, 066, 067|068|
|Simulasi sample_distance|069, 070, 071, 072, 073, 074|075|
|Simulasi sample_price|076, 077, 078, 079, 080, 081|082|
|Daftar kategori|083|—|
|Daftar status|084|—|
|Konsistensi|085, 090|086, 087, 088, 089|
|Akses|091, 092, 093, 094|—|

## [PBI04 • RFQ dan negosiasi](pbi/PBI-04.md)

Aktor: Buyer; Seller. Deskripsi: Buyer mengajukan RFQ atas listing (volume, harga yang diajukan, tenggat); Seller menerima, menolak, atau mengajukan penawaran balik. Penawaran bergantian dalam utas dengan batas jumlah putaran, volume tidak boleh melebihi stok listing, RFQ atas listing milik perusahaan sendiri ditolak, dan RFQ yang melewati tenggat berstatus kedaluwarsa otomatis. Penawaran yang disepakati mengunci harga dan volume pada kontrak RFQ. Buyer dapat menarik RFQ yang belum ditanggapi. Tujuan bisnis: mencapai kesepakatan harga dan volume yang transparan dan tercatat.

|AC lokal|Dusk atau gabungan|PHPUnit saja|
|---|---|---|
|Pengajuan|001|—|
|Kesepakatan|002|—|
|Pengajuan volume_kg|003, 004, 005, 006, 007, 008|009|
|Pengajuan harga_per_kg|010, 011, 012, 013, 014|015|
|Pengajuan catatan|016, 017, 018|—|
|Kontra volume_kg|019, 020, 021, 022, 023, 024|025|
|Kontra harga_per_kg|026, 027, 028, 029, 030|031|
|Kontra catatan|032, 033, 034|—|
|Validasi tenggat_hari|035, 036, 037, 039, 041|038, 040, 042, 043, 044|
|Validasi listings_id_listings|045|046, 047|
|Penolakan alasan_penolakan|048, 049, 050, 051|052|
|Daftar q|053, 054|—|
|Negosiasi|055, 056, 057, 058, 059, 060, 061, 062, 063, 067|064, 065, 066|
|Akses|068, 069, 070, 071|—|

## [PBI05 • Purchase Order](pbi/PBI-05.md)

Aktor: Buyer; Seller. Deskripsi: PO dibuat dari kontrak RFQ yang sudah disepakati dan mencatat volume nominal, harga, serta salinan (snapshot) toleransi tonase dan batas kadar air dari kategori pada saat itu. Seller mengonfirmasi atau menolak PO dalam batas waktu; saat dikonfirmasi, stok listing direservasi dengan penguncian baris (lock) agar tidak terjadi pemesanan berlebih oleh dua PO bersamaan. PO hanya dapat dibatalkan sebelum inspeksi dimulai, dan draf PO dapat dihapus. Cakupan PBI ini dibatasi pada status Draf, Menunggu Konfirmasi, Dikonfirmasi, Ditolak, dan Dibatalkan; tahap selanjutnya ditangani PBI lain. Tujuan bisnis: mengikat komitmen pembelian kedua pihak beserta batas toleransi yang disepakati.

|AC lokal|Dusk atau gabungan|PHPUnit saja|
|---|---|---|
|Draf|001|—|
|Reservasi|002|—|
|Kirim langsung|003|—|
|Validasi jarak_km|004, 005, 006, 007, 008, 009|010|
|Validasi rfq_contracts_id_rfq_contract|011|012, 013, 014, 015|
|Validasi action|—|016, 017|
|Tolak alasan_penolakan|018, 019, 020, 021|022|
|Batal alasan|023, 024|025|
|Daftar q|026, 027|—|
|Siklus PO|028, 029, 030, 031, 032, 033, 034, 036, 037, 038|035|
|Tenggat|—|039, 040, 041, 042, 043, 044, 045, 046|
|Akses|047, 048, 049, 050|—|

## [PBI06 • Penerbitan invoice](pbi/PBI-06.md)

Aktor: Seller; Buyer (melihat dan mengunduh). Deskripsi: Seller menerbitkan invoice atas PO yang telah lolos inspeksi. Nomor invoice dibuat otomatis, total dihitung dari volume nominal dan harga PO, dan jatuh tempo ditetapkan. Invoice dapat diunduh sebagai PDF, tersedia rekap umur tagihan, dan invoice yang belum dibayar dapat dibatalkan (void) tanpa dihapus demi jejak audit. Selisih akibat toleransi tonase tidak mengubah invoice, melainkan dicatat sebagai nota penyesuaian pada penerimaan (PBI-12). Tujuan bisnis: menagih pembayaran atas transaksi yang telah lolos pemeriksaan.

|AC lokal|Dusk atau gabungan|PHPUnit saja|
|---|---|---|
|Penerbitan|001|—|
|Validasi purchase_orders_id_purchase_order|002|003, 004, 005, 006|
|Integritas|013, 014, 015|007, 008, 009, 010, 011, 012|
|Daftar q|016|—|
|Daftar buyer|017|—|
|Daftar period|018|—|
|Daftar status|019|—|
|Filter|—|020, 021, 022, 023, 024|
|Umur tagihan|025, 026, 027, 028, 029, 030, 031, 032|—|
|PDF|033, 034|—|
|Void alasan|035, 036, 037, 038|039|
|Larangan void|—|040, 041, 042, 043, 044|
|Void|045, 046|—|
|Akses|047, 048, 049, 050, 051, 052|—|

## [PBI07 • Verifikasi pembayaran](pbi/PBI-07.md)

Aktor: Buyer; Seller. Deskripsi: Buyer mengunggah bukti transfer (tanggal, nominal, rekening asal); Seller memverifikasi atau menolak dengan alasan. Nominal harus sama dengan invoice, bukti hanya dapat diganti sebelum diverifikasi, bukti yang tidak diunggah sampai batas waktu setelah invoice diberi peringatan, dan verifikasi yang valid mengubah status order menjadi Dibayar. Tujuan bisnis: memastikan dana telah diterima sebelum material dikirim.

|AC lokal|Dusk atau gabungan|PHPUnit saja|
|---|---|---|
|UNGGAH|001|—|
|NOMINAL|002, 003, 004, 005|—|
|TANGGAL|—|006|
|GANTI|007, 008|—|
|TERIMA|009|—|
|TOLAK|010, 011|—|
|ULANG|012|—|
|VOID|013, 014|—|
|RACE|015|—|
|AKSES|016, 017, 018|—|
|ROLLBACK|—|019|
|PERINGATAN|020|—|
|WAJIB|021, 022, 023, 026, 029, 032, 033|—|
|KONTROL|024, 027, 030, 034|—|
|BATAS|—|025, 028, 031, 035|
|FILE|036, 037, 038, 039, 040, 041|—|

## [PBI08 • Profil dan verifikasi legalitas perusahaan](pbi/PBI-08.md)

Aktor: Seller; Buyer; Admin. Deskripsi: Perusahaan mendaftar dan mengelola profil (NIB, alamat, koordinat, kontak, serta tipe mitra: Seller, Buyer, atau keduanya) dan mengunggah dokumen wajib sesuai tipe mitra, yaitu dokumen legalitas usaha, dokumen lingkungan yang relevan sesuai skala usaha, dan untuk Buyer dokumen yang menunjukkan kegiatan pemanfaatan, masing-masing dengan masa berlaku. Pendaftaran mensyaratkan persetujuan syarat dan ketentuan (versi dan waktu persetujuan dicatat). Admin meninjau dan menyetujui atau menolak dengan alasan. Hanya perusahaan berstatus Terverifikasi yang dapat memublikasikan listing, kebutuhan, atau bertransaksi; dokumen kedaluwarsa dapat dihapus dan diganti, dan status kembali ke Tinjauan Ulang bila dokumen wajib kedaluwarsa. Tujuan bisnis: memastikan hanya mitra terverifikasi yang bertransaksi.

|AC lokal|Dusk atau gabungan|PHPUnit saja|
|---|---|---|
|PROFIL|001, 002|—|
|PERAN|003, 004|—|
|NIB|005, 006|—|
|WAKTU|007, 008, 009|—|
|SETUJU|010, 011, 012|—|
|TOLAK|013, 014|—|
|EXPIRE|015|—|
|GANTI|016|—|
|AKSES|017, 018, 019, 020|—|
|DAFTAR|021|—|
|WAJIB-DOK|022, 023, 024, 025|—|
|KOORD|026, 027, 028, 029, 030, 031, 032, 033|—|
|WAJIB|034, 037, 038, 041, 044, 047, 048, 049|—|
|KONTROL|035, 039, 042, 045|—|
|BATAS|—|036, 040, 043, 046|
|FILE|050, 051, 052, 053, 054, 055|—|

## [PBI09 • Listing sisa produksi](pbi/PBI-09.md)

Aktor: Seller; Admin (moderasi); Buyer (melihat katalog). Deskripsi: Seller membuat listing (kategori, spesifikasi mengikuti templat kategori, volume, harga per kg, lokasi, metode pembuangan sebelumnya, biaya buang) dari draf hingga publikasi, dan melampirkan bukti material: surat pernyataan non-B3, foto sampel beserta tanggal pengambilan, dan sertifikat uji laboratorium bila diwajibkan kategori. Lampiran dapat diperbarui sebelum inspeksi dan menjadi bahan verifikasi Inspector. Kategori B3 ditolak, stok berkurang oleh reservasi PO, dan listing dapat diarsipkan. Katalog menyediakan pencarian dan penyaringan. Tujuan bisnis: menawarkan sisa produksi ke pasar secara terspesifikasi dan berbukti.

|AC lokal|Dusk atau gabungan|PHPUnit saja|
|---|---|---|
|DRAF|001|—|
|TERBIT|002|—|
|B3|003|004|
|SPEC|005, 006|—|
|FILE|007, 048, 049, 050, 051, 052, 053, 054, 055, 056, 057, 058, 059, 060, 061, 062, 063, 064, 065, 066|—|
|LAB|008, 009|—|
|FOTO|010, 011|—|
|GANTI|012, 013|—|
|STOK|014|—|
|ARSIP|015|—|
|MODERASI|016|—|
|AKSES|017, 018, 019, 020|—|
|KATALOG|021, 022, 023, 024, 025|—|
|ANGKA|026, 027, 028, 029, 030, 031, 032, 033, 034, 035|—|
|WAJIB|036, 039, 040, 041, 042, 047|—|
|KONTROL|037, 043, 045|—|
|BATAS|—|038, 044, 046|

## [PBI10 • Jadwal pasokan berkala](pbi/PBI-10.md)

Aktor: Seller; Buyer (melihat). Deskripsi: Seller menetapkan jadwal pasokan berulang (mingguan atau bulanan) per listing dengan volume per periode. Volume periode tidak boleh melebihi kapasitas yang diumumkan, perubahan tidak mempengaruhi periode yang sudah dipesan, dan jadwal dapat dihentikan. Tersedia tampilan kalender dan proyeksi volume. Tujuan bisnis: memberi kepastian pasokan terjadwal bagi Buyer.

|AC lokal|Dusk atau gabungan|PHPUnit saja|
|---|---|---|
|BUAT|001, 002|—|
|BULAN|003|004|
|PROYEKSI|005|—|
|NAV|006|—|
|TANGGAL|007, 008, 009|010|
|KAPASITAS|011, 012, 013, 014|015|
|UBAH|016, 017|—|
|STOP|018, 019|—|
|KATALOG|020, 021|—|
|RIWAYAT|022|—|
|AKSES|023, 024, 025, 026|—|
|VOLUME|027, 028, 029, 030, 031|—|
|WAJIB|032, 033, 034, 035|—|

## [PBI11 • Pengiriman dan manifes angkut](pbi/PBI-11.md)

Aktor: Seller; Buyer, Inspector, Admin (melihat). Deskripsi: Seller mencatat pengiriman (armada, plat, sopir, jadwal, rute, berat dikirim) dan dapat melampirkan surat jalan internal. Pengiriman hanya dapat dimulai untuk order yang sudah dibayar dan verifikasi dokumen non-B3-nya disetujui, dengan berat dikirim tidak melebihi batas atas toleransi PO. Sistem menerbitkan manifes angkut otomatis (PDF) berisi identitas para pihak, material, berat, kendaraan, dan rujukan verifikasi; draf pengiriman dapat dibatalkan. Status pengiriman diperbarui sampai tiba. Tujuan bisnis: mendokumentasikan perpindahan material secara tertib dan dapat ditelusuri.

|AC lokal|Dusk atau gabungan|PHPUnit saja|
|---|---|---|
|DRAF|001|—|
|EDIT|002|—|
|BATAL|003|—|
|TERBIT|004, 005|—|
|GATE|006, 007, 008, 009|—|
|DUPLIKAT|010|—|
|PLAT|011, 012|—|
|ALASAN|013|—|
|PDF|014, 015|—|
|FILE|016, 017, 018, 019, 050, 051, 052, 053, 054, 055|—|
|KUNCI|020|—|
|TIBA|021|—|
|AKSES|022, 023, 024, 025, 026, 027|—|
|BERAT|028, 029, 030, 031, 032, 033, 034|—|
|WAJIB|035, 036, 039, 042, 043, 046, 047|—|
|KONTROL|037, 040, 044, 048|—|
|BATAS|—|038, 041, 045, 049|

## [PBI12 • Penerimaan dan realisasi tonase](pbi/PBI-12.md)

Aktor: Buyer; Seller, Admin (melihat). Deskripsi: Buyer mencatat berat diterima, berat ditolak, kadar air (bila disyaratkan kategori), dan kondisi material. Jumlah diterima ditambah ditolak tidak boleh melampaui berat dikirim ditambah toleransi penimbangan; koreksi hanya dalam batas waktu. Sistem mengevaluasi hasil terhadap toleransi PO: bila dalam toleransi, order Selesai dan selisih nilai dicatat sebagai nota penyesuaian; bila di luar toleransi, tiket sengketa dibuka otomatis. Berat diterima yang disetujui menjadi sumber data dampak. Tujuan bisnis: menetapkan volume aktual sebagai dasar penutupan transaksi dan perhitungan dampak.

|AC lokal|Dusk atau gabungan|PHPUnit saja|
|---|---|---|
|NORMAL|001|—|
|AIR|002, 003, 024, 025, 026, 027, 028, 029, 030|—|
|GABUNG|004|—|
|SNAPSHOT|005|—|
|ULANG|006|—|
|GATE|007|—|
|KOREKSI|008, 010, 011, 012|009|
|DAMPAK|—|013|
|AKSES|014, 015, 016|—|
|TONASE|017, 018, 019, 020, 021, 022, 023|—|
|TOTAL|031, 032, 033|—|
|VALIDASI|034, 035|—|
|WAJIB|036, 037, 038|—|
|KONTROL|039|—|
|BATAS|—|040|

## [PBI13 • Sengketa dan klaim ketidaksesuaian](pbi/PBI-13.md)

Aktor: Buyer; Seller; Admin. Deskripsi: Pihak yang dirugikan membuat tiket sengketa (jenis, deskripsi, bukti) dalam batas waktu setelah penerimaan; tiket jenis selisih tonase atau kadar air di luar toleransi dibuka otomatis oleh sistem. Pihak lawan menanggapi, Admin memutus penyelesaian (penyesuaian, penggantian, atau pembatalan), dan pelapor dapat menarik tiket sebelum ditanggapi. Tujuan bisnis: menyelesaikan ketidaksesuaian antarmitra secara adil dan terdokumentasi.

|AC lokal|Dusk atau gabungan|PHPUnit saja|
|---|---|---|
|BUAT|001, 002|—|
|GATE|003, 004, 005|—|
|WAKTU|006|007, 008|
|RESPON|009, 010, 011|—|
|TARIK|012, 013, 014|015|
|PUTUS|016, 017, 018, 019, 023|020, 022|
|TUNDA|021|—|
|AKSES|024, 025, 026, 027, 028|—|
|NILAI|—|029, 030, 031, 032, 033|
|WAJIB|034, 035, 036, 039, 042, 043|—|
|KONTROL|037, 040, 044|—|
|BATAS|—|038, 041, 045|
|FILE|046, 047, 048, 049, 050, 051, 052, 053, 054, 055, 056, 057|—|

## [PBI14 • Kebutuhan bahan baku sekunder](pbi/PBI-14.md)

Aktor: Buyer; Seller (melihat). Deskripsi: Buyer memublikasikan kebutuhan (kategori, spesifikasi minimal mengikuti templat, volume, frekuensi, harga maksimal, masa berlaku). Kebutuhan otomatis tertutup saat masa berlaku habis atau terpenuhi, dan draf dapat dihapus. Seller melihat papan kebutuhan beserta penyaringannya. Tujuan bisnis: menyampaikan permintaan pasar kepada Seller agar penawaran lebih terarah.

|AC lokal|Dusk atau gabungan|PHPUnit saja|
|---|---|---|
|AC14.1|001, 002, 003, 004, 005, 006, 007, 008, 009, 010, 011|—|
|AC14.2|012, 013, 014, 015, 016, 017, 018, 019, 020, 034|021, 022, 023, 024, 025, 026, 027, 028, 029, 030, 031, 032, 033|
|AC14.3|035, 036, 037, 038, 039, 040, 041, 042, 043|—|
|AC14.4|—|044, 045, 046, 047, 048|

## [PBI15 • Ulasan dan rating mitra](pbi/PBI-15.md)

Aktor: Buyer; Seller; Admin (moderasi). Deskripsi: Setelah order Selesai, kedua pihak dapat memberi satu ulasan per order (mutu, ketepatan, komunikasi) dan menyuntingnya dalam 7 hari. Sistem menghitung skor rata-rata mitra dan menampilkannya pada profil dan katalog. Admin dapat menghapus ulasan yang melanggar ketentuan. Tujuan bisnis: membangun reputasi dan kepercayaan antarmitra.

|AC lokal|Dusk atau gabungan|PHPUnit saja|
|---|---|---|
|AC15.1|001, 002, 003, 004, 005, 006, 007, 008, 009, 010|—|
|AC15.2|011, 012, 013, 023, 024, 025, 026, 027|014, 015, 016, 017, 018, 019, 020, 021, 022, 028|
|AC15.3|029, 034|030, 031, 032, 033|
|AC15.4|036, 037, 038, 039, 040, 042, 044|035, 041, 043|

## [PBI16 • Daftar pantau dan peringatan](pbi/PBI-16.md)

Aktor: Buyer; Seller. Deskripsi: Pengguna membuat pantauan berdasarkan kriteria (kategori, wilayah, rentang volume, rentang harga) dan menerima notifikasi otomatis ketika listing atau kebutuhan baru yang cocok dipublikasikan. Kriteria dapat diubah dan pantauan dapat dihapus. Tujuan bisnis: memberi tahu pengguna peluang transaksi yang relevan tanpa pencarian manual.

|AC lokal|Dusk atau gabungan|PHPUnit saja|
|---|---|---|
|AC16.1|001, 002, 003, 004, 005, 006, 007, 008, 009|—|
|AC16.2|021, 022|010, 011, 012, 013, 014, 015, 016, 017, 018, 019, 020, 023, 024, 025|
|AC16.3|026, 027, 028, 029, 030, 031, 032|033, 034, 035, 036, 037, 038, 039, 040, 041, 042, 043, 044|
|AC16.4|045, 046|047, 048|

## [PBI17 • Verifikasi dokumen legalitas non-B3](pbi/PBI-17.md)

Aktor: Inspector; Seller (melihat hasil). Deskripsi: Inspector memeriksa dokumen per order memakai checklist per jenis dokumen: surat pernyataan non-B3 Seller, dokumen legalitas dan dokumen lingkungan para pihak (dari PBI-08), serta bukti pada listing (dari PBI-09), lalu menyetujui atau menolak dengan alasan. Hasil verifikasi menjadi syarat sebelum order dapat dikirim; verifikasi yang keliru dapat dibatalkan. Tujuan bisnis: memastikan legalitas non-B3 material sebelum dikirim.

|AC lokal|Dusk atau gabungan|PHPUnit saja|
|---|---|---|
|AC17.1|001, 002, 003, 004, 005, 006, 007, 008, 009, 010|—|
|AC17.2|011, 012, 013, 014, 020, 021, 022|015, 016, 017, 018, 019|
|AC17.3|—|023, 024, 025, 026, 027, 028|
|AC17.4|029, 030, 031, 032, 033, 034, 035, 036, 037, 038|—|

## [PBI18 • Penugasan inspeksi](pbi/PBI-18.md)

Aktor: Admin; Inspector (menerima). Deskripsi: Admin menugaskan Inspector untuk order yang telah dikonfirmasi. Pilihan hanya memunculkan Inspector aktif yang bidang keahliannya sesuai (berdasarkan PBI-01). Sistem merekomendasikan mode verifikasi berdasarkan tingkat risiko kategori, volume, dan riwayat Seller: Desk (tinjauan bukti digital, tanpa kunjungan) untuk kasus berisiko rendah, atau Lapangan (pemeriksaan di luar platform, dengan penyaringan wilayah tugas) untuk kasus lain; Admin dapat menimpa rekomendasi dengan alasan tercatat. Penugasan menetapkan jadwal, mencegah bentrok jadwal, dan dapat ditugaskan ulang atau dibatalkan. Tujuan bisnis: menugaskan pemeriksa dan tingkat verifikasi yang tepat pada setiap transaksi.

|AC lokal|Dusk atau gabungan|PHPUnit saja|
|---|---|---|
|AC18.1|001, 002, 003, 004, 005, 006, 007, 008, 009, 010, 011, 012|—|
|AC18.2|013, 014, 015, 016, 017, 018, 019, 020|021, 022, 023, 024, 025, 026|
|AC18.3|027, 028, 029, 030, 031, 032, 041, 042, 043|033, 034, 035, 036, 037, 038, 039, 040|
|AC18.4|044, 045, 051, 052, 053, 054|046, 047, 048, 049, 050|

## [PBI19 • Laporan hasil verifikasi mutu](pbi/PBI-19.md)

Aktor: Inspector; Seller, Buyer, Admin (melihat). Deskripsi: Inspector mengisi hasil verifikasi mutu berdasarkan parameter templat kategori (nilai parameter, sumber bukti, dan lampiran). Pada mode Desk, penilaian bertumpu pada foto sampel, sertifikat laboratorium, dan data parameter dari Seller; pada mode Lapangan, Inspector mencatat hasil pemeriksaan yang dilakukan di luar platform. Sistem menetapkan lulus atau gagal berdasarkan ambang parameter, laporan dapat direvisi sebelum difinalisasi, dan laporan final mengubah status order menjadi Lolos atau Gagal Inspeksi. Tujuan bisnis: memastikan mutu material sesuai spesifikasi yang dijanjikan.

|AC lokal|Dusk atau gabungan|PHPUnit saja|
|---|---|---|
|AC19.1|001, 002, 003, 004, 005, 006, 007|008|
|AC19.2|009, 010, 011, 012, 013, 014, 015, 016, 017, 018, 019|—|
|AC19.3|020, 021, 022, 023, 024, 025, 026, 027, 028, 029|030|
|AC19.4|031, 032, 033, 034, 035, 036, 037|—|

## [PBI20 • Pengawasan dan tindak lanjut DLH](pbi/PBI-20.md)

Aktor: Admin/DLH; Seller dan Buyer (melihat catatan perusahaan sendiri). Deskripsi: DLH mencatat temuan atau peringatan terhadap perusahaan (jenis, deskripsi, tenggat), memperbarui status tindak lanjut (Temuan, Peringatan, Ditindaklanjuti, Selesai), menyaring daftar per perusahaan atau status, serta mengekspor daftar temuan. Catatan yang keliru dapat dihapus oleh pembuatnya. Tujuan bisnis: menjaga kepatuhan perusahaan terhadap ketentuan lingkungan.

|AC lokal|Dusk atau gabungan|PHPUnit saja|
|---|---|---|
|AC20.1|001, 002, 003, 004, 005, 006, 010, 011, 012, 013, 014, 015, 016|007, 008, 009|
|AC20.2|017, 018, 019, 020, 021|022|
|AC20.3|023, 024, 025, 026, 027|028, 029, 030, 031|
|AC20.4|032, 033, 034, 035, 036, 037, 038, 039, 040, 041, 042, 043, 044, 045|—|

## [FND01 • Masuk](FND01.md)

Autentikasi dengan email dan kata sandi (Laravel Breeze), pembuatan sesi, dan pengalihan ke halaman sesuai peran.

|AC lokal|Dusk atau gabungan|PHPUnit saja|
|---|---|---|
|Masuk|001, 002, 003, 004|—|
|Tujuan|005|—|
|Validasi|006, 007, 008, 009, 011, 012, 013|010|
|Limiter|014|015|
|Sesi|—|016|
|Demo|—|017|

## [FND02 • Keluar](FND02.md)

Mengakhiri sesi aktif dan meregenerasi token CSRF.

|AC lokal|Dusk atau gabungan|PHPUnit saja|
|---|---|---|
|Keluar|001, 002, 003, 004|—|
|Sesi|005, 006, 007|—|
|Token|—|008, 009|

## [FND03 • Pemulihan akses](FND03.md)

Permintaan tautan reset melalui email dengan token berbatas waktu dan pengaturan kata sandi baru.

|AC lokal|Dusk atau gabungan|PHPUnit saja|
|---|---|---|
|Tautan|001, 002, 003, 004, 005|006|
|Ubah|007, 008, 009, 010, 011|—|
|Token|012|013, 014|

## [FND04 • Dashboard](FND04.md)

Kerangka halaman utama per peran (navigasi, layout, dan kartu ringkasan). Setiap anggota menyumbang satu kartu ringkasan dari modulnya; mesin perhitungan dampak menyuplai kartu dampak.

|AC lokal|Dusk atau gabungan|PHPUnit saja|
|---|---|---|
|Navigasi|001, 002, 003, 004, 005, 006, 007, 008, 009, 010, 011, 012|—|
|Akses|013|—|
|Ringkasan|014, 015, 016|017|
|Dampak|018|—|

## [E2E • Perjalanan lintas peran](E2E.md)

Skenario integrasi turunan dari dokumen modul terkait.

|AC lokal|Dusk atau gabungan|PHPUnit saja|
|---|---|---|
|02→09|001, 022|—|
|08→09|002|—|
|09→04|003|—|
|04→05|004, 005|—|
|01→05→18|006|—|
|18→17|007|—|
|17→11|008|—|
|18→19→06|009|—|
|19→06|010|—|
|06→07|011|—|
|07→11|012|—|
|07→06|013|—|
|11→12|014|—|
|12→15|015|—|
|12→13|016|—|
|13→12|017|—|
|15→15|018|—|
|12→03|019|—|
|16→09|020|—|
|10→09|021|—|
|03→12|023|—|
|20→08|024|—|
|02→09→04→05→18→17→19→06→07→11→12→15→03→20|025|—|
|14→09|026|—|
|05→06|027|—|
|05→09|—|028|

## [Lintas • Pemeriksaan lintas modul](Lintas.md)

Skenario integrasi turunan dari dokumen modul terkait.

|AC lokal|Dusk atau gabungan|PHPUnit saja|
|---|---|---|
|Layout kategori|001, 002, 003|—|
|Akses kategori|004, 005|—|
|Layout listing|006, 007, 008|—|
|Akses listing|009, 010|—|
|Layout kebutuhan|011, 012, 013|—|
|Akses kebutuhan|014, 015|—|
|Layout verifikasi|016, 017, 018|—|
|Akses verifikasi|019, 020|—|
|Daftar invoice|021, 022, 023, 024, 025, 026|—|
|Daftar PO|027, 028, 029, 030, 031, 032|—|
|Daftar sengketa|033, 034, 035, 036, 037, 038|—|
|Daftar penerimaan|039, 040, 041, 042, 043, 044|—|
|Pemulihan penerbitan invoice|045, 047, 049, 051, 053, 055|—|
|Pemulihan unggah pembayaran|046, 048, 050, 052, 054, 056|—|
|Batas 12|—|057, 058, 059, 060, 061, 062, 063, 064, 065, 066, 067, 068, 069, 070, 071, 072, 073, 074, 075, 076, 077|
