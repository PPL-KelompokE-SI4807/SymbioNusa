# FND-04 • Dashboard

DashboardController@index dan resources/views/dashboard, tests/Feature/Dashboard{,Mocked}Test.php. AppShell memakai usulan @nav-toggle, @role-title, @company-name, @pending-count. Cek teks terhadap Blade pada SHA eksekusi. Pisahkan kartu statis dari perhitungan aktual. AC Navigasi mencakup akses, Ringkasan mencakup data. Setelah kasus pulihkan viewport dan sesi.
| ID | AC | Prioritas | Layer | Aktor | Prasyarat | Data | Langkah | Ekspektasi | Bukti |
|---|---|---|---|---|---|---|---|---|---|
| DSK-FND04-001 | Navigasi | P1 | Dusk | Admin | Akun aktif | 360px | Masuk → /dashboard → buka menu → pilih modul kategori → kembali | Dashboard Admin konsisten, tautan kategori dapat digunakan tanpa tumpang tindih | Menu dan URL |
| DSK-FND04-002 | Navigasi | P1 | Dusk | Admin | Akun aktif | 768px | Masuk → /dashboard → buka menu → pilih modul kategori → kembali | Dashboard Admin konsisten, tautan kategori dapat digunakan tanpa tumpang tindih | Menu dan URL |
| DSK-FND04-003 | Navigasi | P1 | Dusk | Admin | Akun aktif | 1440px | Masuk → /dashboard → buka menu → pilih modul kategori → kembali | Dashboard Admin konsisten, tautan kategori dapat digunakan tanpa tumpang tindih | Menu dan URL |
| DSK-FND04-004 | Navigasi | P1 | Dusk | Seller | Akun aktif | 360px | Masuk → /dashboard → buka menu → pilih modul listing → kembali | Dashboard Seller konsisten, tautan listing dapat digunakan tanpa tumpang tindih | Menu dan URL |
| DSK-FND04-005 | Navigasi | P1 | Dusk | Seller | Akun aktif | 768px | Masuk → /dashboard → buka menu → pilih modul listing → kembali | Dashboard Seller konsisten, tautan listing dapat digunakan tanpa tumpang tindih | Menu dan URL |
| DSK-FND04-006 | Navigasi | P1 | Dusk | Seller | Akun aktif | 1440px | Masuk → /dashboard → buka menu → pilih modul listing → kembali | Dashboard Seller konsisten, tautan listing dapat digunakan tanpa tumpang tindih | Menu dan URL |
| DSK-FND04-007 | Navigasi | P1 | Dusk | Buyer | Akun aktif | 360px | Masuk → /dashboard → buka menu → pilih modul kebutuhan → kembali | Dashboard Buyer konsisten, tautan kebutuhan dapat digunakan tanpa tumpang tindih | Menu dan URL |
| DSK-FND04-008 | Navigasi | P1 | Dusk | Buyer | Akun aktif | 768px | Masuk → /dashboard → buka menu → pilih modul kebutuhan → kembali | Dashboard Buyer konsisten, tautan kebutuhan dapat digunakan tanpa tumpang tindih | Menu dan URL |
| DSK-FND04-009 | Navigasi | P1 | Dusk | Buyer | Akun aktif | 1440px | Masuk → /dashboard → buka menu → pilih modul kebutuhan → kembali | Dashboard Buyer konsisten, tautan kebutuhan dapat digunakan tanpa tumpang tindih | Menu dan URL |
| DSK-FND04-010 | Navigasi | P1 | Dusk | Inspector | Akun aktif | 360px | Masuk → /dashboard → buka menu → pilih modul verifikasi dokumen → kembali | Dashboard Inspector konsisten, tautan verifikasi dokumen dapat digunakan tanpa tumpang tindih | Menu dan URL |
| DSK-FND04-011 | Navigasi | P1 | Dusk | Inspector | Akun aktif | 768px | Masuk → /dashboard → buka menu → pilih modul verifikasi dokumen → kembali | Dashboard Inspector konsisten, tautan verifikasi dokumen dapat digunakan tanpa tumpang tindih | Menu dan URL |
| DSK-FND04-012 | Navigasi | P1 | Dusk | Inspector | Akun aktif | 1440px | Masuk → /dashboard → buka menu → pilih modul verifikasi dokumen → kembali | Dashboard Inspector konsisten, tautan verifikasi dokumen dapat digunakan tanpa tumpang tindih | Menu dan URL |
| DSK-FND04-013 | Akses | P0 | Dusk | Tamu | Tanpa cookie | /dashboard | Buka URL langsung | Kembali ke /login | URL |
| DSK-FND04-014 | Ringkasan | P1 | Dusk | Admin | Nol perusahaan pending | 0 | Muat dashboard → periksa kartu verifikasi | Nol atau keadaan kosong sesuai tampilan | Kartu |
| DSK-FND04-015 | Ringkasan | P1 | Dusk | Admin | 2 pending + 1 disetujui | 2 | Muat → setujui satu di modul → kembali dan refresh | Jumlah pending berubah 2 ke 1 bila kartu terhubung, catat gap jika statis | Dua angka |
| DSK-FND04-016 | Ringkasan | P1 | Dusk | Buyer | Dua perusahaan | Buyer A dan B | Masuk A → keluar → masuk B di profil sama | Tidak ada nama atau transaksi A pada B | Header |
| DSK-FND04-017 | Ringkasan | P2 | PHPUnit | Peran lain | Role tanpa view khusus | Fallback | Panggil index dengan pengguna uji | dashboard.generic terpilih | View |
| DSK-FND04-018 | Dampak | P2 | Dusk | Seller | Kartu terhubung diperlukan | 1 PO selesai | Buka kartu → bandingkan dengan kalkulasi PBI03 | Angka sesuai faktor transaksi atau BLOCKED bila belum terhubung | Kartu |
