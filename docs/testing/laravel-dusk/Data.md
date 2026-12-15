# Data, keputusan dan pemulihan

Tiap run memakai key unik tanggal, SHA pendek dan nomor variasi. Tambahkan akhiran itu ke kode bisnis selama tidak mengubah batas panjang. Catat ID yang dibuat, jangan menebak ID numerik. D adalah tanggal uji WIB. Untuk tanggal contoh tetap, kendalikan waktu kedua proses atau geser semua tanggal dengan selisih hari sama. Uji pergantian D pukul 23.59 ke D+1 pukul 00.00 secara terpisah. Gunakan data di modul jika berbeda.

|Alias|Kondisi minimal|Kontrol pembanding|
|---|---|---|
|A1, A2|Admin aktif berbeda|Pembuat catatan dan admin lain|
|S1, S2|Seller dua perusahaan terverifikasi|Listing milik S1 tidak dapat diubah S2|
|B1, B2|Buyer dua perusahaan terverifikasi|Invoice B1 tak terlihat B2|
|B3 uji internal|Buyer satu perusahaan dengan S1 jika model mengizinkan|RFQ dan PO ke diri sendiri ditolak, jangan rancukan dengan material B3|
|I1, I2|Inspector aktif area dan kategori cocok, inspector berbeda|Tugas I1 hanya dapat diproses I1|
|I3, I4|Kedaluwarsa D−1 dan berlaku sampai D|Periksa batas masa berlaku sebelum dan sesudah jadwal evaluasi|
|S3, S4|Perusahaan pending dan ditolak|Akses transaksi sampai disetujui|
|Tamu, nonaktif|Tanpa cookie dan akun nonaktif|Tidak mendapat sesi privat|

Alamat memakai domain example.test. Sandi dibuat saat setup, tidak masuk berkas atau rekaman. Tanda S, B, I, A, X mengikuti legenda modul. Untuk multi-peran gunakan sesi bersih tiap aktor. Uji dua tab dalam profil yang sama hanya untuk skenario sesi bersama.

## Paket data mandiri

|Paket|Keadaan sebelum aksi|Pemeriksaan sebelum dan sesudah|
|---|---|---|
|M0|Kain aktif, kayu kontrol, kategori terlarang dan arsip, faktor v1 aktif dan v2 draf|Hitung versi aktif dan referensi kategori|
|M1|S1 stok 1.500 kg, B1, listing terbit, RFQ 1.000 kg × Rp2.000|Salin ID dan saldo sebelum aksi, cek perubahan satu kali|
|M2|PO terkonfirmasi dengan snapshot 5%, maksimum air 10%, tambahan 2 poin|Perubahan kategori kemudian tidak mengubah snapshot|
|M3|Tugas I1, PO INSPEKSI dan dokumen sintetis|Uji persetujuan dokumen terpisah dari hasil mutu|
|M4|PO LOLOS_INSPEKSI, tanpa invoice|PBI06 memulai di sini bila PBI19 belum ada|
|M5|PO INVOICED dan tagihan Rp2.000.000|Varian tanpa bukti, MENUNGGU dan ditolak dipisahkan|
|M6|DIBAYAR dengan dokumen disetujui|Balikkan satu prasyarat tiap kasus negatif|
|M7|Manifes TIBA, belum ada penerimaan, berat kirim 1.020 kg|Periksa penerimaan, tiket, riwayat dan nilai setelah finalisasi|
|M8|PO berbeda untuk SELESAI dan SENGKETA|Ulasan, putusan dan dampak harus mengacu PO yang benar|

|Pembayaran|Dokumen non-B3|Kandidat pengiriman dengan syarat lain lengkap|
|---|---|---|
|Belum|Belum|Tidak|
|Belum|Disetujui|Tidak|
|Dibayar|Belum atau ditolak|Tidak|
|Dibayar|Disetujui|Ya|

## Nilai acuan independen

PO 1.000 kg pada Rp2.000/kg bernilai Rp2.000.000 sebelum komponen lain. Rentang inklusif 950–1.050 kg. Pada 950 kg selisih −Rp100.000. Pada 949,99 kg selisih aritmetis −Rp100.020, penyelesaian menunggu sengketa. Air 12,00% memenuhi 10+2 poin, 12,01% melampaui. Tanpa ambang air, periksa cabang tanpa kewajiban tersebut. Lihat [21 kombinasi angka](Lintas.md) dan PBI12. Untuk dampak, biaya buang acuan Rp100/kg dan harga virgin Rp3.000/kg memberi penghematan Seller Rp2.100.000 dan Buyer Rp1.000.000. Jika emisi dihindari 500 kg, angkut 1 ton × 20 km × 0,1 = 2 kg, maka neto 498 kg CO₂e. Verifikasi unit faktor sebelum memakai data contoh.

## Berkas dan pembersihan

Gunakan PDF satu halaman, JPG dan PNG valid, tanpa metadata pribadi. Siapkan 0 byte, 1 KiB, 5.119, 5.120 dan 5.121 KiB untuk batas 5 MiB bila aturan modul 5120 KiB. Tambahkan jenis tidak didukung, ekstensi tidak sesuai isi serta dua nama sama dengan isi berbeda. Setelah gagal cek tidak ada lampiran yatim. Saat mengganti cek versi yang tersimpan dan akses pemilik. Setiap kasus selesai dengan refresh, perbandingan jumlah entitas baru terhadap baseline, pengecekan akun kontrol, logout, tutup tab, pulihkan waktu/viewport, hapus hanya direktori run dan kosongkan inbox uji. Bila gagal ambil bukti lebih dulu.
