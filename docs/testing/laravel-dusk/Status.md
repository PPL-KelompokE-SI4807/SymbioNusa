# PO • matriks keputusan

Baris asal, kolom tujuan. Nomor kolom mengikuti nomor baris. + berarti diizinkan oleh canTransition saja, − harus ditolak. Buat satu variasi PHPUnit ST-ii-jj per sel. Siapkan PO pada status asal dan aktor sah, evaluasi pasangan, cek hasil boolean. Pada pengujian transition yang sah cek satu history baru dengan asal, tujuan dan aktor. Bila ditolak cek status dan jumlah history tetap. Dusk hanya untuk aksi yang punya route dan diizinkan service. Contoh DIKONFIRMASI ke INVOICED ada di peta, tetapi InvoiceService membatasi kandidat ke LOLOS_INSPEKSI.

|Asal|1|2|3|4|5|6|7|8|9|10|11|12|13|14|
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
|1 DRAFT|−|+|−|−|−|−|−|−|−|−|−|−|+|−|
|2 MENUNGGU_KONFIRMASI|−|−|+|−|−|−|−|−|−|−|−|−|+|+|
|3 DIKONFIRMASI|−|−|−|+|+|−|+|−|−|−|+|−|+|−|
|4 INSPEKSI|−|−|−|−|+|+|−|−|−|−|+|−|+|−|
|5 LOLOS_INSPEKSI|−|−|−|−|−|−|+|−|−|−|+|−|+|−|
|6 GAGAL_INSPEKSI|−|−|−|−|−|−|−|−|−|−|+|−|+|−|
|7 INVOICED|−|−|−|−|−|−|−|+|−|−|+|−|+|−|
|8 DIBAYAR|−|−|−|−|−|−|−|−|+|−|+|−|−|−|
|9 DALAM_PENGIRIMAN|−|−|−|−|−|−|−|−|−|+|+|−|−|−|
|10 DITERIMA|−|−|−|−|−|−|−|−|−|−|+|+|−|−|
|11 SENGKETA|−|−|−|−|−|−|−|−|−|−|−|+|+|−|
|12 SELESAI|−|−|−|−|−|−|−|−|−|−|−|−|−|−|
|13 DIBATALKAN|−|−|−|−|−|−|−|−|−|−|−|−|−|−|
|14 DITOLAK|−|−|−|−|−|−|−|−|−|−|−|−|−|−|
