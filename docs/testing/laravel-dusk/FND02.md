# FND-02 • Keluar

routes/auth.php, AuthenticatedSessionController@destroy, tests/Feature/Auth/LogoutTest.php. Gunakan menu profil dan usulan @logout-submit pada AppShell. AC Keluar mencakup konfirmasi dan berakhirnya sesi. Hapus tab dan cookie setelah tiap variasi.
| ID | AC | Prioritas | Layer | Aktor | Prasyarat | Data | Langkah | Ekspektasi | Bukti |
|---|---|---|---|---|---|---|---|---|---|
| DSK-FND02-001 | Keluar | P0 | Dusk | Admin | Sesi aktif | Dashboard Admin | Buka menu akun → Keluar → buka ulang /dashboard | Anda telah keluar dari SymbioNusa. Akses berikutnya menuju /login | Banner dan URL |
| DSK-FND02-002 | Keluar | P0 | Dusk | Seller | Sesi aktif | Dashboard Seller | Buka menu akun → Keluar → buka ulang /dashboard | Anda telah keluar dari SymbioNusa. Akses berikutnya menuju /login | Banner dan URL |
| DSK-FND02-003 | Keluar | P0 | Dusk | Buyer | Sesi aktif | Dashboard Buyer | Buka menu akun → Keluar → buka ulang /dashboard | Anda telah keluar dari SymbioNusa. Akses berikutnya menuju /login | Banner dan URL |
| DSK-FND02-004 | Keluar | P0 | Dusk | Inspector | Sesi aktif | Dashboard Inspector | Buka menu akun → Keluar → buka ulang /dashboard | Anda telah keluar dari SymbioNusa. Akses berikutnya menuju /login | Banner dan URL |
| DSK-FND02-005 | Sesi | P1 | Dusk | Admin | Dua tab satu profil | Tab A dan B | Keluar di A → refresh B | B perlu login lagi | URL B |
| DSK-FND02-006 | Sesi | P1 | Dusk | Buyer | Baru logout | Halaman privat | Back → refresh → pilih halaman privat | Permintaan baru tidak menampilkan data privat | URL |
| DSK-FND02-007 | Sesi | P1 | Dusk | Seller | Profil terpisah Buyer aktif | Dua browser | Keluar Seller → refresh Buyer | Buyer tetap melihat akun sendiri | Header Buyer |
| DSK-FND02-008 | Token | P1 | PHPUnit | Admin | Sesi aktif | Token awal | Kirim POST /logout → bandingkan sesi dan token | Sesi lama invalid dan token berganti | Boolean tanpa token |
| DSK-FND02-009 | Token | P2 | PHPUnit | Admin | Form lama | Token usang | Kirim form logout lama | Redirect login tanpa halaman 419 HTML | Respons |
