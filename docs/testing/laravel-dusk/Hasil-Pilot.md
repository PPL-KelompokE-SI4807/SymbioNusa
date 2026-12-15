# Evaluasi pilot lokal Laravel Dusk

14 Desember 2026, Windows. Basis kode `ddabd60` pada cabang `mayhesa` dengan perubahan pilot lokal. Implementasi memakai Laravel Dusk 8.9.0, PHP 8.5.6, MySQL 9.1.0, Chrome 158.0.8127.108 dan ChromeDriver 158.0.8127.107.

## Hasil akhir

Ketiga kasus lulus dalam dua putaran berturut-turut. Setiap putaran membuat skema baru, menjalankan migrasi dan memulai server aplikasi dengan konfigurasi uji tersendiri.

|Putaran|Lulus|Asersi|Durasi suite|Bukti lokal dari root repo|
|---|---:|---:|---:|---|
|1|3/3|31|15,8 detik|`storage/framework/dusk-pilot/f7c702c9843e/run-1.xml`|
|2|3/3|31|14,3 detik|`storage/framework/dusk-pilot/f7c702c9843e/run-2.xml`|

Durasi suite berasal dari keluaran PHPUnit. Inisialisasi MySQL dan migrasi berjalan sebelum pengukuran itu.

## Kasus yang dijalankan

|ID|Fokus dan bukti|
|---|---|
|DSK-FND01-001|Login lewat form. Dashboard menampilkan nama akun setelah refresh dan memiliki tautan kategori Admin.|
|DSK-PBI02-001|Simpan kategori induk kosong dengan toleransi 5%, kadar air 20%, tambahan 2 poin dan satu parameter Ukuran wajib. Muat ulang detail, buka edit dan bandingkan rekaman DB.|
|DSK-PBI02-004|Klik Simpan dengan nama kosong. Chrome memfokuskan input yang wajib diisi, halaman tetap pada form dan jumlah kategori tidak berubah.|

## Temuan saat pengujian

|Pengamatan|Perbaikan dan pelajaran|
|---|---|
|Percobaan pertama lulus 2 dari 3 tes. Tes simpan gagal mencari label pada elemen tabel.|Blade menetapkan label pada pembungkus. Gunakan selector yang ditemukan pada DOM aktual.|
|Percobaan berikutnya masih lulus 2 dari 3. Rekaman DB menyimpan tiga parameter karena form baru sudah memuat tiga contoh.|Hapus ketiga contoh melalui UI sebelum menambahkan parameter Ukuran. Pertahankan asersi jumlah dan isi untuk membuktikan data tidak bertambah tanpa disengaja.|
|Kasus nama kosong berhenti pada validasi HTML.|Gunakan asersi fokus dan `validity.valueMissing` untuk kasus Dusk ini. Gunakan PHPUnit Feature untuk menilai respons ketika Form Request menerima permintaan.|
|Layanan Dusk menyediakan rute untuk masuk melalui akun fixture.|Batasi penyedia layanan ke lingkungan pilot. Pemeriksaan route list menunjukkan nol rute Dusk pada lingkungan local biasa dan tiga pada dusk-pilot.|

Kasus dan penyesuaian di atas tercermin pada [Panduan Agent](Panduan-Agent.md).

## Pemeriksaan pendukung

- PHPUnit melalui `php artisan test` pada instance MySQL sementara terpisah memberi 363 tes lulus dan 1.891 asersi.
- Composer validate, npm run build, Pint pada berkas PHP yang diubah, dan Larastan lulus. Build Vite mencatat bahwa optimasi fallback font opsional memerlukan Fontaine. Build selesai dan manifest tersedia.
- Instalasi Composer melaporkan 51 advisori pada 9 paket. Percobaan perincian audit terhalang timeout Packagist. Hasil fungsional pilot tidak mencakup penilaian advisori dependensi.
- GitHub Actions dan percobaan di laptop anggota masih dalam rencana. Versi MySQL yang dipakai pilot lokal adalah 9.1.0, sementara workflow CI yang ada memakai MySQL 8.0.
