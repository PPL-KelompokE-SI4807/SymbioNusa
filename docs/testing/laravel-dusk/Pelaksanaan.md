# Pelaksanaan setelah persetujuan terpisah

Implementasi awal menggunakan tiga kasus login dan kategori untuk memeriksa fondasi bersama. Lihat [Panduan Agent](Panduan-Agent.md). Sembilan ID di bawah merupakan sasaran demo pembayaran dan penerimaan berikutnya.

## Demo 6–8 menit

Siapkan run bersih, tampilan Chrome terlihat, data sintetis dan rekaman cadangan dari eksekusi sungguhan. Tampilkan SHA dan filter kasus. Sampaikan bahwa data awal transaksi dibuat terpisah. Setiap baris berikut independen. Jangan memakai status akhir baris sebelumnya sebagai prasyarat kecuali dalam perjalanan E2E.

|Urutan|ID|Masukan|Hasil yang harus terlihat|
|---|---|---|---|
|1|DSK-FND01-001|admin1@example.test|/dashboard tetap menampilkan peran Admin dan akun yang benar|
|2|DSK-FND01-011|Sandi salah|Email atau kata sandi salah, atau akun tidak aktif. Kembali ke login|
|3|DSK-FND02-001|Dashboard Admin|Anda telah keluar dari SymbioNusa. Akses berikutnya menuju /login|
|4|DSK-PBI07-001|2000000|Bukti MENUNGGU, PO belum dibayar|
|5|DSK-PBI07-002|1999999|Nominal kurang ditolak|
|6|DSK-PBI07-009|VALID|Invoice dan PO DIBAYAR, satu riwayat, Buyer menerima pemberitahuan|
|7|DSK-PBI12-001|1000 kg|SELESAI, tanpa nota, tidak ada tiket|
|8|DSK-PBI12-018|Diterima 949.99 kg|SENGKETA, tiket SELISIH_TONASE|
|9|DSK-PBI12-019|Diterima 950 kg|SELESAI, nota Rp-100000|


- Menit 0–1 perkenalkan perbedaan Pint, PHPUnit dan Dusk. Perlihatkan daftar dan status awal.
- Menit 1–2 tunjukkan login, login gagal dan logout. Tutupi kredensial.
- Menit 2–4 tunjukkan pengajuan pembayaran, selisih Rp1 dan keputusan Seller pada fixture terpisah. Sorot status PO, jangan tampilkan dokumen pembayaran asli.
- Menit 4–6 bandingkan penerimaan tepat, di bawah dan pada batas. Tandai tiket yang tercipta dan nilai penyesuaian.
- Menit 6–8 perlihatkan laporan hasil, bukti, cakupan yang belum dapat dijalankan dan tindak lanjut. Jika pengujian langsung gagal, pertahankan hasil gagal. Labeli rekaman lama dengan SHA dan waktu. Bila belum ada eksekusi, presentasikan sebagai rancangan saja.

## Urutan dan dependensi

```mermaid
flowchart LR
 F[FND 01–04] --> C[08 Perusahaan]
 M[02 Kategori] --> L[09 Listing]
 C --> L
 L --> Q[04 RFQ] --> P[05 PO]
 I[01 Inspector] --> T[18 Penugasan]
 P --> T
 T --> V[17 Dokumen]
 T --> H[19 Mutu]
 H --> A[06 Invoice] --> B[07 Bayar] --> K[11 Pengiriman]
 V --> K
 K --> R[12 Penerimaan]
 R --> D[13 Sengketa]
 R --> U[15 Ulasan jika selesai]
 R --> E[03 Dampak]
 L --> S[10 Jadwal]
 L --> W[16 Pantauan]
 C --> N[14 Kebutuhan]
 C --> X[20 Pengawasan]
```

Panah menunjukkan urutan data demo, tidak selalu merupakan FK atau syarat mutlak. Untuk jalur panjang prioritaskan 08–09–04–05–18–17–19–06–07–11–12. Objek lintas peran harus memiliki ID yang sama. Periksa [28 perjalanan](E2E.md) dan [peta status](Status.md). PBI14 dapat diuji terpisah. PBI03 memerlukan master faktor sebelum transaksi.

## Backlog usulan untuk Jira

Jam-orang berikut untuk pilot, termasuk tinjauan. O, R, P adalah optimistis, realistis, pesimistis. Belum ada pengukuran. Pembagian tim dan reviewer belum ditetapkan dalam Jira.

|Task|PIC usulan|Subtugas dan kriteria terima|Pendahulu|O/R/P|
|---|---|---|---|---|
|QA01|Mayhesa|Bekukan SHA, cocokkan rubrik lisan, pilih ID, konfirmasi environment|Persetujuan|1/2/3|
|QA02|Mayhesa|Cek resolusi dependensi, buat rancangan runtime terisolasi, verifikasi Chrome dan aset|QA01|2/4/7|
|QA03|Inaya + Mayhesa|Bangun akun, M5 dan M7, cek reset, bukti tidak bocor|QA02|2/4/8|
|QA04|Mayhesa|LoginPage, AppShell, tiga kasus sesi, ulang dua kali|QA03|2/3/5|
|QA05|Zacky + Dhafi|Tiga kasus bukti, validasi nilai dan verifikasi silang invoice|QA03–04|3/5/8|
|QA06|Inaya + Haris|Tiga kasus penerimaan, hitung batas, cek tiket dan PO|QA03–04|3/5/9|
|QA07|Mayhesa + Rosita|Job CI, sanitasi artefak, banding lokal dan runner|QA04|2/4/8|
|QA08|Tim|Tinjau hasil, ulang dari bersih, rekam demo, perbarui laporan|QA05–07|2/3/6|
|Total pilot|Tim|9 ID jika semua prasyarat terpenuhi| |17/30/54|

Satu hari dengan satu pelaksana cukup untuk mencoba lingkungan, isolasi dan smoke jika waktu mencukupi. Dalam tiga hari dengan tim paralel targetkan QA01–06. Tujuh hari prioritaskan QA07–08 dan satu jalur utama per PBI tersedia. Empat belas hari tambahkan alternatif negatif, regresi, isolasi perusahaan dan perjalanan kritis. Ini pilihan kapasitas, bukan sprint baru. Bila Mayhesa bekerja sendiri urutkan QA01–08 dan minta pemilik modul meninjau perubahan bersama.

## Paket lanjutan per modul

Untuk setiap baris buat subtugas terpisah per kelompok AC pada Traceability. Pecah lagi menjadi pemeriksaan prasyarat, fixture, selector, aksi positif, kasus gagal, bukti, tinjauan dan integrasi. Kompleksitas awal S 10–25 menit untuk adaptasi sederhana, M 25–60 menit untuk satu form dan L 60–150 menit untuk beberapa aktor. Ukur lima contoh per kelas sebelum proyeksi penuh. Berbagi data provider mengurangi biaya, sedangkan kasus yang sudah dicakup PHPUnit cukup diaudit. Jangan memperlakukan 1.216 variasi sebagai komitmen implementasi satu minggu.

|PIC|Lingkup|Reviewer usulan|Ketergantungan dan fokus|
|---|---|---|---|
|Mayhesa|01–03, FND|Rosita|Master data dan keterkaitan inspeksi|
|Dhafi|04–06|Zacky|Listing, stok, status, tagihan|
|Zacky|07,14–16|Dhafi|Invoice, kebutuhan, transaksi selesai, notifikasi|
|Haris|08–10|Inaya|Legalitas, kategori dan kapasitas|
|Inaya|11–13|Mayhesa|Pembayaran, dokumen, toleransi dan dampak|
|Rosita|17–20|Haris|PO, Inspector, legalitas dan pengawasan|

Satu PR fondasi dahulu. Pemilik mengerjakan branch nama sendiri, sinkronisasi staging sesuai aturan proyek saat implementasi. Pisahkan perubahan komponen bersama di PR kecil. Tetapkan satu editor untuk helper bersama. Hindari mengubah migration lama. Untuk jalur lintas modul, reviewer kedua memeriksa dampak pada pengguna penerima.

## Risiko dan keputusan

|Pemicu|Konsekuensi|Penanggung jawab dan respons|
|---|---|---|
|#31 dan #35 belum masuk staging|Jadwal dan pantauan belum dapat didemokan pada baseline|Haris dan Zacky memeriksa ulang setelah merge|
|19 dan 20 belum terhubung|Laporan mutu dan pengawasan memutus demo lengkap|Rosita konfirmasi kontrak, gunakan M4, pisahkan segmen|
|origin/inaya empat commit tambahan|Dampak transaksi final dan UI putusan dapat berbeda|Inaya bandingkan ulang setelah integrasi, cek duplikasi pencatatan|
|PBI02 JSON, PBI04 tenggat, PBI06 void|UI dan aturan service berpotensi berbeda|Mayhesa dan Dhafi tentukan perilaku acuan sebelum membekukan hasil|
|PBI13 penggantian nonaktif|Pilihan yang belum tersedia dinilai gagal secara tidak tepat|Inaya pisahkan uji kontrol nonaktif dari alur masa depan|
|PBI17 checklist dan PBI18 rekomendasi|Bobot saran dapat disalahartikan sebagai larangan|Rosita konfirmasi aturan wajib dan batas skor|
|Perbedaan DB, driver atau waktu|Hasil lokal tidak konsisten dengan CI|Mayhesa ikuti diagnosis Teknis dan catat versi|
|Kebocoran data atau status berubah dua kali|Risiko kritis|Hentikan demo, simpan bukti tersaring dan minta pemilik memperbaiki|

## Standar penerimaan dan laporan

P0 menyangkut pembayaran, otorisasi, integritas dan jalan utama. P1 fungsi inti dan penolakan penting. P2 variasi dan pemulihan. P3 eksplorasi. Keparahan bug dinilai terpisah setelah observasi. S1 data bocor atau rusak, S2 alur utama terhenti, S3 masih ada jalan lain, S4 kosmetik.

**Siap dikerjakan** bila ada sumber AC, SHA, aktor, data, hasil terukur, pemilik dan lingkungan aman. **Selesai** bila metode tertaut ID, data mandiri, dua run bersih konsisten, hasil CI dan lokal ditinjau, bukti disamarkan, tes pendamping dan pemeriksaan proyek hijau, reviewer menyetujui serta log AI diperbarui. Definisi ini target usulan.

- Cakupan rancangan = AC yang sudah dipetakan / AC tervalidasi. Belum ada denominator AC formal dari dosen. Laporkan jumlah ID dan kelompok lokal.
- Cakupan implementasi = ID dengan otomasi ditinjau / ID dalam pilihan rilis. Eksekusi = (lulus + gagal) / ID pilihan. Tingkat lulus = lulus / (lulus + gagal). Saat penyebut nol tulis belum ada data. Laporkan terblokir dan N/A sendiri.
- Catatan eksekusi per run — ID, SHA, tanggal WIB, tester, seed, OS, Chrome/driver, mode, langkah gagal, aktual, hasil, bukti, tiket dan retest. Duplikasi workbook per run untuk menjaga histori.
- Tiket defect — ID kasus, kondisi awal, reproduksi minimum, ekspektasi dan acuan, aktual, dampak, severity, frekuensi, pemilik, tautan bukti dan status perbaikan. Jangan mengirim otomatis.
- Bukti — gunakan nama SHA/ID/nomor-langkah-aktor. Ambil kondisi sebelum, sesudah dan kegagalan pertama. Tutup token, password, data rekening, identitas dan dokumen asli. Sisakan ID sintetis. Simpan tautan bukti di Excel.
- Draf Slack — “Rencana Dusk sudah mencakup 20 PBI dan 4 fondasi. Mohon masing-masing pemilik cek prosedur dan data modulnya. Prioritas demo awal adalah sesi, pembayaran, dan penerimaan. Jadwal, pantauan, laporan mutu dan DLH masih menunggu integrasi pada staging.”

## Prompt kerja berikutnya

Gunakan hanya ketika implementasi disetujui. Salin prompt umum lalu tambahkan baris PIC dan bagian implementasi dari dokumen PBI.

> Baca AGENTS.md dan rencana Dusk di docs/testing/laravel-dusk. Konfirmasi SHA, cek perbedaan dengan ddabd60, baca proposal, DDL, kode dan tes pada area milikmu. Pilih hanya ID yang ditugaskan dan sudah siap. Ikuti Teknis.md dan Data.md. Laporkan gap sebelum mengubah kontrak bisnis atau Blade lintas pemilik. Kerjakan satu tujuan per ID, gunakan selektor stabil, data terpisah dan pemeriksaan negatif. Jalankan pemeriksaan terkait di lingkungan uji khusus setelah disetujui. Laporkan ID, metode, hasil nyata, bukti, kasus tertunda dan log AI. Jangan menandai lulus tanpa hasil.

### Mayhesa

> Ambil PBI01 Registri Inspector, PBI02 Kategori dan toleransi, PBI03 Faktor dampak. Mulai dari DSK-PBI01-001, DSK-PBI02-001, DSK-PBI03-001. Tinjau P0 berikutnya pada modul yang tersedia. Kembalikan dependensi yang belum siap kepada PM dan pisahkan dari bukti eksekusi.

### Dhafi

> Ambil PBI04 RFQ dan negosiasi, PBI05 Purchase Order, PBI06 Penerbitan invoice. Mulai dari DSK-PBI04-001, DSK-PBI05-001, DSK-PBI06-001. Tinjau P0 berikutnya pada modul yang tersedia. Kembalikan dependensi yang belum siap kepada PM dan pisahkan dari bukti eksekusi.

### Haris

> Ambil PBI08 Profil dan verifikasi legalitas perusahaan, PBI09 Listing sisa produksi, PBI10 Jadwal pasokan berkala. Mulai dari DSK-PBI08-001, DSK-PBI09-001. Tinjau P0 berikutnya pada modul yang tersedia. Kembalikan dependensi yang belum siap kepada PM dan pisahkan dari bukti eksekusi.

### Inaya

> Ambil PBI11 Pengiriman dan manifes angkut, PBI12 Penerimaan dan realisasi tonase, PBI13 Sengketa dan klaim ketidaksesuaian. Mulai dari DSK-PBI11-001, DSK-PBI12-001, DSK-PBI13-001. Tinjau P0 berikutnya pada modul yang tersedia. Kembalikan dependensi yang belum siap kepada PM dan pisahkan dari bukti eksekusi.

### Zacky

> Ambil PBI07 Verifikasi pembayaran, PBI14 Kebutuhan bahan baku sekunder, PBI15 Ulasan dan rating mitra, PBI16 Daftar pantau dan peringatan. Mulai dari DSK-PBI07-001, DSK-PBI14-001, DSK-PBI15-001. Tinjau P0 berikutnya pada modul yang tersedia. Kembalikan dependensi yang belum siap kepada PM dan pisahkan dari bukti eksekusi.

### Rosita

> Ambil PBI17 Verifikasi dokumen legalitas non-B3, PBI18 Penugasan inspeksi, PBI19 Laporan hasil verifikasi mutu, PBI20 Pengawasan dan tindak lanjut DLH. Mulai dari DSK-PBI17-001, DSK-PBI18-001. Tinjau P0 berikutnya pada modul yang tersedia. Kembalikan dependensi yang belum siap kepada PM dan pisahkan dari bukti eksekusi.
