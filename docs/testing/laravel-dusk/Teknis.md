# Rancangan implementasi dan eksekusi

Untuk menjalankan pilot lokal yang tersedia, gunakan [Panduan Agent](Panduan-Agent.md). Keputusan berikut mencakup rancangan lebih luas untuk pengembangan setelah pilot.

## Keputusan arsitektur

Satu instalasi Dusk untuk tim, satu job browser tersendiri dan data sementara per proses. Gunakan Chrome terlihat untuk demo dan headless untuk CI. Firefox dan Edge hanya eksplorasi manual bila dosen meminta. PHPUnit menjaga aturan domain, transaksi serentak, kegagalan storage, perhitungan dan isi berkas. Gunakan Dusk untuk aksi dan hasil yang terlihat. Untuk baris gabungan, hasil lulus mensyaratkan kedua lapisan. Inventaris menyimpan variasi rinci. Implementasi awal mengambil alur utama sesuai AGENTS.md, perluas setelah PM memutuskan biaya perawatan.

## Pemeriksaan lokal pada 13 Desember

- CLI berasal dari C:/xampp/php/php.exe, PHP 8.5.6 dengan zip, mysqli, pdo_mysql. Node 22.23.1. Chrome terdeteksi 158.0.8127.108. Biner basis data XAMPP 10.4.32 menunjukkan keluarga MariaDB, bukan jaminan server aktif atau DB proyek. Proses mysqld, httpd, php dan Chrome tidak terlihat saat snapshot. Pastikan di tahap implementasi versi server yang benar-benar dipakai. CI proyek memakai MySQL 8.0, PHP 8.3 dan Node 20. Samakan versi untuk reproduksi, hindari mengandalkan perbedaan dialek lokal.
- Snapshot awal staging pada 13 Desember belum memuat laravel/dusk dan tests/Browser. Pilot berikutnya memakai Dusk 8.9.0 dan WebDriver sesuai composer.lock pada perubahan fondasi. Lihat [hasil pilot](Hasil-Pilot.md) untuk konfigurasi yang benar-benar digunakan dan [metadata Dusk](https://packagist.org/packages/laravel/dusk) untuk kompatibilitas paket.
- [Laravel Dusk 13](https://laravel.com/docs/13.x/dusk) menjadi acuan instalasi, selektor, browser, pengelolaan database dan Actions. [Versi ChromeDriver](https://developer.chrome.com/docs/chromedriver/downloads/version-selection) menjadi acuan pencocokan Chrome. [Livewire 4](https://livewire.laravel.com/docs/4.x/wire-loading) menjadi acuan indikator proses dan [PHPUnit 12.5](https://docs.phpunit.de/en/12.5/attributes.html) untuk grup pengujian.

## Urutan persiapan yang diusulkan

1. Setelah persetujuan implementasi, siapkan checkout pengujian terisolasi pada SHA sasaran, catat versi PHP CLI dan PHP server, ekstensi, Node, Composer, Chrome serta driver. Daftarkan Dusk hanya sebagai dependensi pengembangan. Periksa perubahan lock dan pastikan rute bantuan pengujian tidak aktif pada deployment.
2. Target lokal .env.dusk.local saat lingkungan awal local. Pastikan CLI pengujian dan server membaca konfigurasi yang sama, termasuk APP_KEY uji, APP_URL misalnya http://127.0.0.1:8010, port, koneksi, prefix cache, domain cookie dan disk. Hindari konfigurasi lama dari cache. Jangan gunakan server development yang sedang melayani data pribadi. Periksa pemulihan environment setelah interupsi.
3. Gunakan MySQL 8 terisolasi dengan akun terbatas ke symbionusa_dusk_<run> saja. Sebelum migrasi atau pembersihan, cocokkan nama aktual database, host loopback atau service CI sementara, lingkungan uji dan penanda run pada CLI serta proses HTTP. Hentikan jika satu saja berbeda. Jangan gunakan kredensial staging atau database pengembangan. Tidak ada reset terhadap server bersama.
4. Pilih DatabaseMigrations untuk validasi awal lalu pertimbangkan DatabaseTruncation setelah pengukuran. RefreshDatabase yang mengandalkan transaksi tidak sesuai untuk permintaan browser terpisah. Data persiapan harus sudah tersimpan dan terlihat dari koneksi server. Migrasi bersih sekali per job, lalu pengosongan terkontrol dan seed minimal per kasus untuk strategi truncation. Verifikasi tabel FK, AUTO_INCREMENT, data master dan record audit setelah reset.
5. Siapkan direktori storage, unduhan dan log per run. Gunakan email sink lokal tanpa pengiriman eksternal, session file terpisah, cache berprefix unik, queue sinkron untuk jalur deterministik. Untuk notifikasi antrean nyata jalankan worker uji terpisah dan tunggu ID hasil. Jangan mengandalkan fake di proses PHPUnit untuk request server berbeda.
6. Bangun aset Vite sesuai lock sebelum browser. Pastikan manifest dapat dibaca dan tidak ada rujukan hot server lama. Jalankan server uji pada host yang sama dengan APP_URL. Verifikasi halaman login, aset, dan koneksi ke DB sementara dengan penanda nonsensitif.
7. Cocokkan Chrome dengan driver per platform dan build. Gunakan satu pemilik proses driver, cek port 9515 bila menggunakan default, pastikan sesi dapat membuka login. Mulai dengan DSK-FND01-001 dan DSK-FND02-001. Ulangi dari keadaan bersih dua kali. Baru lanjutkan modul lain.
8. Sesudah kasus simpan bukti terpilih, pisahkan browser dan data antar-ID. Akhiri hanya proses milik run. Buang fixture dan lampiran uji setelah konfirmasi lokasi. Catat versi, durasi, seed, SHA, hasil dan referensi artefak. Tidak ada rahasia di log.

## Organisasi calon berkas

|Lokasi usulan di tests/Browser|Tanggung jawab|Batas|
|---|---|---|
|Pages/LoginPage, ResetPage|Buka formulir, isi, kirim, tunggu hasil|Tes autentikasi selalu melalui form|
|Components/AppShell, DataTable, ConfirmDialog, UploadField|Menu peran, filter, aksi per baris, konfirmasi, lampiran|Selector dalam kontainer, tanpa keputusan bisnis|
|Pages/PbiNNPage|Interaksi halaman pemilik PBI|Pecah Index, Form dan Detail jika alurnya terpisah|
|PbiNNTest, FndNNTest|Susun data, lakukan aksi, periksa hasil, muat ulang|Satu tujuan per ID, data provider untuk variasi identik|
|Journeys/OrderJourneyTest|Pertukaran antarprofil dan checkpoint|Dilarang memakai hasil kasus sebelumnya|
|Support/ScenarioFactory dan Evidence|Bangun data minimal dan nama artefak|Tidak menghitung expected melalui service yang diuji|

Ikuti nama spesifik modul bila berbeda. Untuk DSK-PBI07-003 gunakan test_pbi07_003 atau dataset bernama ID penuh. Kaitkan grup SYM-11 dan suite terpisah. Untuk fondasi gunakan test_fnd01_001 dan seterusnya. E2E menggunakan test_e2e_001, Lintas memakai test_lintas_001. Nama folder adalah usulan. Simpan pemetaan ID ke metode aktual saat implementasi. Jangan memasukkan browser ke job PHPUnit standar secara tidak sengaja.

## Selektor dan sinkronisasi

Gunakan [inventaris statis](Elemen.md) dan cocokkan dengan DOM hasil render. Prioritaskan id atau name yang unik dan stabil. Jika tidak tersedia, usulkan @pbiNN-aksi, @pbiNN-row-<id>, @pbiNN-field-<nama>, @pbiNN-error-<nama>, @pbiNN-status, @dialog-confirm. Setiap atribut usulan harus disepakati pemilik Blade. Jangan bergantung pada urutan baris, kelas warna, XPath panjang atau teks terjemahan untuk mencari elemen. Uji teks sebagai hasil.

- Tabel dinamis — simpan ID bisnis, ubah filter, tunggu baris target dan absennya kontrol pembanding. Ambil ulang elemen setelah render. Jangan menyimpan referensi DOM lama.
- Modal — tunggu kontainer terlihat, cek fokus dan objek, tekan aksi dalam kontainer, tunggu tertutup lalu cek data. Saat validasi gagal cek modal tetap dapat diperbaiki sesuai rancangan.
- Livewire jika dipakai — cocokkan indikator dengan aksi lewat wire:target atau data-loading bila tersedia. Tunggu hasil akhir spesifik dan tombol siap lagi. Hilangnya spinner saja tidak cukup. Untuk Blade biasa gunakan URL, pesan dan nilai sesudah reload.
- Upload — tunggu unggahan sementara selesai dan nama terlihat sebelum simpan. Unduhan harus selesai tanpa berkas parsial. Verifikasi nama dan kemampuan akses melalui browser, isi dan MIME lewat PHPUnit. Bandingkan nomor invoice, aktor, berat, total dan ID PO dengan data persiapan.
- Usulan awal batas tunggu 5 detik untuk DOM, 15 untuk upload dan 30 untuk pekerjaan latar. Ukur ulang di runner. Hindari jeda tetap. Pisahkan timeout infrastruktur dari kegagalan bisnis dengan log server dan console.

## Workflow GitHub Actions yang diusulkan

Alur saat ini di .github/workflows/ci.yml sudah memiliki pemeriksaan PHP dan build aset. Job Dusk perlu aset **sebelum** tes browser. Job terpisah menggunakan checkout SHA PR, dependensi terkunci, PHP 8.3, MySQL 8 sehat, Node yang memenuhi lock, build, environment sementara, server, driver dan smoke. Jangan berbagi .env atau DB lintas job. Jaga izin baca minimum dan jangan gunakan secret deployment.

|Pemicu|Seleksi|Batas awal dan keputusan|
|---|---|---|
|PR ke staging|Smoke + PBI berubah + dependensi langsung|15 menit, informatif sampai stabil|
|Perubahan login, status, layout, policy bersama|Smoke empat role + P0 lintas modul|30 menit, perlu review pemilik terdampak|
|Manual dan pra-demo|Seluruh kasus siap sesuai SHA|60 menit per job, pecah menurut modul setelah pengukuran|
|Regresi berkala bila kuota cukup|Rotasi P1 dan P2, suite lengkap pra-rilis|Hitung menit aktual × frekuensi, sesuaikan jadwal|

Upload screenshot, console tersaring, ringkasan hasil dan versi saat gagal. Usulan retensi 7 hari untuk artefak teknis, bukti laporan disalin terpilih tanpa data rahasia. Simpan hasil gagal pertama meskipun percobaan diagnostik berikutnya lolos. Buka tiket flaky dengan ID, seed dan frekuensi. Baru jadikan smoke syarat merge setelah lima run berturut-turut stabil, pemilik siap menangani kegagalan dan waktu disetujui tim. Sebelum paralelisasi, setiap worker wajib memiliki DB, port, storage, cache, profil dan inbox sendiri.

## Diagnosis

|Gejala|Pemeriksaan pertama|Langkah lanjutan|
|---|---|---|
|Koneksi 9515 ditolak|Proses driver milik run, port dan log|Pastikan hanya satu proses pemilik dan driver cocok|
|Session not created|Versi Chrome dan binary driver|Selaraskan build lalu ulang smoke|
|419 atau login berulang|Host, cookie, APP_KEY, session, token|Gunakan profil baru dan cocokkan konfigurasi proses|
|Fixture tidak muncul|DB aktual kedua proses dan commit data|Hentikan jika target berbeda, hentikan transaksi pembungkus|
|Tampilan tanpa gaya atau kontrol mati|Manifest Vite, hot file, console|Bangun aset dan periksa apakah elemen memang Livewire|
|Hanya gagal di CI|Zona WIB, locale, ukuran layar, izin folder, waktu respons|Reproduksi dengan versi dan seed sama, rekam perbedaan|
|Unggah besar ditolak sebelum aplikasi|Batas PHP post dan upload serta server|Pisahkan batas transport dari validasi bisnis|
|PDF tidak muncul|Viewer Chrome dan lokasi unduhan|Periksa respons HTTP pendamping dan ID file|
