# Bukti uji demo void invoice SYM-10

- Skenario memakai MariaDB 10.4.32 terisolasi, server Laravel lokal, dan Edge headless.
- Baseline branch dhafi mencakup merge 3ce9873. Pengujian memakai konfigurasi normal dengan void aktif.
- Invoice demo INV-2026-0001 berasal dari seeder lokal.

## Skenario dan hasil

| Akun | Aksi | Hasil aktual |
| --- | --- | --- |
| seller@symbionusa.test | Membuka dialog void pada 360, 1024, dan 1440 px. | Nomor invoice benar, alasan kosong ditolak, batas 500 karakter, fokus awal di Batal, dan Escape mengembalikan fokus. Dialog muat dan tidak ada scroll horizontal. |
| seller@symbionusa.test | Mengirim alasan “Verifikasi PR 28 pada database demo.” | Halaman menampilkan sukses dan tombol void tidak lagi muncul untuk invoice tersebut. |
| buyer@symbionusa.test | Memuat daftar invoice, lalu mengakses halaman pembayaran invoice langsung. | Invoice berlabel Void, aksi bayar hilang, dan GET halaman bayar menghasilkan HTTP 403. |

Query demo mengonfirmasi record invoice berstatus VOID dan satu audit invoice.void berisi akun Seller dan alasan di atas. Status PO fixture tercatat DIKONFIRMASI. Feature test dengan PO berstatus INVOICED memeriksa status PO tetap INVOICED sesudah void.

Pada browser, aksi dijalankan berurutan. Feature test menguji POST unggah tanpa record baru atau file bukti, dan regresi SYM-11 menguji pembacaan ulang terhadap state yang berubah. Pengujian dua transaksi bersamaan tidak dilakukan.
Query terpisah mengonfirmasi jumlah record pembayaran untuk fixture adalah 0 dan jumlah audit void adalah 1.
