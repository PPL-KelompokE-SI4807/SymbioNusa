# Panduan implementasi Laravel Dusk untuk SymbioNusa

Panduan ini mendampingi katalog test case. Gunakan satu fondasi Dusk untuk seluruh tim, dengan satu pemilik untuk perubahan bersama. Pemilik PBI menambah tes pada area tanggung jawabnya. Gunakan SHA yang sama untuk membandingkan hasil antaranggota. Lihat [evaluasi pilot lokal](Hasil-Pilot.md) untuk temuan dan bukti.

## Jalankan pilot pada Windows

1. Gunakan checkout yang memuat perubahan pilot, PHP dan Composer yang dapat dijalankan dari PowerShell, Node sesuai lock, Chrome dan MySQL Server untuk Windows. Runner mencari `mysqld.exe`, `mysql.exe` dan `mysqladmin.exe` dalam satu folder dari PATH atau instalasi standar di Program Files. Runner lokal mencoba memakai port loopback 33317, 8017 dan 19515.
2. Pasang dependensi dengan `composer install` dan `npm ci`, lalu buat aset dengan `npm run build`. Jika checkout belum mempunyai `.env`, salin `.env.example` ke `.env`. Hentikan server Vite checkout ini jika `public/hot` masih aktif. Simpan konfigurasi pengembangan yang sudah ada.
3. Pasang ChromeDriver dari PowerShell. Bila Chrome diperbarui dan sesi gagal dibuat, ulangi langkah ini.

   ```powershell
   $previousAppEnv = $env:APP_ENV
   try {
       $env:APP_ENV = 'dusk-pilot'
       php artisan dusk:chrome-driver --detect
   } finally {
       $env:APP_ENV = $previousAppEnv
   }
   ```

4. Jalankan dua putaran dari root repository. Untuk satu putaran dengan jendela Chrome terlihat, gunakan `-Repeat 1 -Browse`. Saat mulai menambah tes milikmu, jalankan grup tracker seperti `-Group SYM-6` untuk memilih tes browser PBI-02.

   ```powershell
   ./scripts/dusk-pilot.ps1
   ```

   Jika MySQL dipasang di lokasi khusus atau runner menemukan beberapa instalasi, pilih folder `bin` yang sesuai dengan `-MySqlBin 'C:/Program Files/MySQL/MySQL Server 9.1/bin'`.

5. Periksa hasil CLI dan XML JUnit di `storage/framework/dusk-pilot/<id-run>/`. Direktori itu juga memuat log PHP dan MySQL serta direktori data sementara. Pada kegagalan browser, periksa `tests/Browser/screenshots`, `tests/Browser/console`, dan `tests/Browser/source` sebelum mengulang, karena Dusk dapat membersihkan bukti dari putaran sebelumnya.

Runner menyiapkan instance MySQL sendiri dan skema berawalan `symbionusa_dusk_` yang baru setiap putaran. Akun aplikasi hanya mendapat izin untuk skema putarannya. Laravel memakai sesi database, email array, queue sinkron serta APP_KEY sintetis. Runner memeriksa identitas direktori data sebelum membuat skema dan menutup prosesnya saat selesai. Jalankan dari mesin lokal dan simpan log tanpa menyalin kredensial. Setelah proses selesai dan bukti diambil, data sementara dalam direktori run tersebut dapat dibersihkan.

Deteksi paket Dusk dibatasi ke APP_ENV `dusk-pilot`. Gunakan `composer install --no-dev` untuk deployment. Fixture pilot dibuat dengan model dan disimpan sebelum request browser, karena HTTP memakai koneksi terpisah. Konfigurasi browser memakai `phpunit.dusk.xml.dist` dan suite biasa tetap memakai `phpunit.xml`.

## Pola tes yang harus diikuti

- Baca kolom langkah bersama, ID, masukan, ekspektasi, dan acuan modul di katalog sebelum menulis tes. Berlakukan hasil bisnis dari kode dan proposal yang sudah diperiksa. Laporkan konflik kepada PM.
- Pakai satu nama metode yang memuat ID kasus. Contoh `test_dsk_pbi02_001_admin_can_save_category_with_required_parameter`. Tambahkan `#[Group('SYM-6')]` untuk PBI-02. Simpan grup `dusk-pilot` untuk tiga tes percontohan.
- Pakai akun, data, dan ID sintetis baru. Pertahankan asersi jumlah atau identitas objek untuk menemukan perubahan ganda. Gunakan sesi yang bersih sebelum kasus autentikasi atau perubahan aktor.
- Gunakan elemen yang benar-benar dihasilkan oleh Blade. Contoh di pilot memakai `#email`, `#category-form`, `#param-nama-1`, dan `[data-table][aria-label="Parameter templat spesifikasi"]`. Atribut label terpasang pada pembungkus, sehingga mencari `table[aria-label=...]` gagal walaupun kontennya tampil. Usulkan atribut Dusk hanya jika selector yang stabil belum tersedia.
- Periksa isi awal formulir. Form kategori baru memuat tiga contoh parameter. Untuk menyimpan satu parameter seperti pada katalog, pilot menghapus tiga contoh lewat UI, menambahkan Ukuran, lalu memeriksa isi templat tersimpan secara keseluruhan.
- Tunggu hasil yang dapat diamati melalui `waitForLocation`, `waitFor`, atau `waitForText`. Untuk kasus simpan, periksa pesan, buka detail, muat ulang dan cek nilai tetap ada. Tambahkan asersi database untuk state yang kritis.
- Bedakan validasi browser dan server. `DSK-PBI02-004` memeriksa fokus nama, `validity.valueMissing`, URL form, dan jumlah kategori yang tetap. Gunakan PHPUnit Feature untuk memeriksa error bag Form Request ketika permintaan mencapai server.
- Saat memakai UI untuk memastikan alur login, isi formulir dengan kredensial fixture seperti pada `LoginPage`. Jangan menggunakan login pintas untuk kasus yang menilai alur autentikasi.
- Mulai dengan satu jalur utama per PBI yang tersedia lalu tambah kasus negatif prioritas. Sebelum menguji role lain, data lintas perusahaan, atau alur berantai, verifikasi prasyarat dan pembagian tanggung jawab. Setiap tes perlu dapat dijalankan sendiri.

## Handoff per anggota

Salin prompt 10.12 dari berkas PANDUAN_AGENT_ANGGOTA.md yang dibagikan PM. Isi nama dan satu atau beberapa nomor PBI. Agent mencari sendiri key Jira, ID kasus, status fitur dan dependensinya dari dokumen modul. Setelah pilot lulus, agent mengerjakan satu alur utama dan satu kasus negatif berisiko untuk memvalidasi setup dan fixture. Agent lalu melanjutkan seluruh ID P0, P1, dan P2 yang siap sesuai metode di katalog, dengan memakai kembali tes yang setara dan mencatat buktinya. Jika satu kasus terblokir, agent mencatat alasannya dan melanjutkan ID lain yang siap. PBI tuntas setelah seluruh ID dalam cakupan lulus dengan bukti.

Sebelum panduan dibagikan ke semua anggota, jalankan ulang di satu laptop anggota. Periksa apakah instalasi driver, lokasi biner MySQL, perintah build dan pembacaan hasil dapat diikuti tanpa bantuan lisan. Rancangan GitHub Actions masih di [Teknis.md](Teknis.md).
