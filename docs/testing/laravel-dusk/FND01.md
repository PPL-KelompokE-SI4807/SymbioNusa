# FND-01 • Masuk

Acuan routes/auth.php, app/Http/Requests/Auth/LoginRequest.php, AuthenticatedSessionController@store, tests/Feature/Auth/{Login,StaleCsrfToken}Test.php. LoginPage memakai #email dan #password. Usulkan @login-submit, @login-error. Pisahkan sesi per kasus. Gunakan akun aktif, sandi benar kecuali disebutkan. AC Masuk memeriksa identitas dan tujuan, Validasi memeriksa penolakan tanpa sesi. Setelah sukses logout dan hapus cookie uji. Bersihkan limiter akun khusus.
| ID | AC | Prioritas | Layer | Aktor | Prasyarat | Data | Langkah | Ekspektasi | Bukti |
|---|---|---|---|---|---|---|---|---|---|
| DSK-FND01-001 | Masuk | P0 | Dusk | Admin | Tamu tanpa intended | admin1@example.test | Buka /login → isi email dan sandi → Masuk → muat ulang | /dashboard tetap menampilkan peran Admin dan akun yang benar | Header + URL |
| DSK-FND01-002 | Masuk | P0 | Dusk | Seller | Tamu tanpa intended | seller1@example.test | Buka /login → isi email dan sandi → Masuk → muat ulang | /dashboard tetap menampilkan peran Seller dan akun yang benar | Header + URL |
| DSK-FND01-003 | Masuk | P0 | Dusk | Buyer | Tamu tanpa intended | buyer1@example.test | Buka /login → isi email dan sandi → Masuk → muat ulang | /dashboard tetap menampilkan peran Buyer dan akun yang benar | Header + URL |
| DSK-FND01-004 | Masuk | P0 | Dusk | Inspector | Tamu tanpa intended | inspector1@example.test | Buka /login → isi email dan sandi → Masuk → muat ulang | /dashboard tetap menampilkan peran Inspector dan akun yang benar | Header + URL |
| DSK-FND01-005 | Tujuan | P1 | Dusk | Buyer | Sesi bersih | URL /po | Buka /po → masuk melalui redirect | Kembali ke tujuan yang diizinkan | URL akhir |
| DSK-FND01-006 | Validasi | P1 | Dusk | Seller | Akun aktif | Email huruf besar | Ketik email kapital → isi sandi → masuk | Normalisasi berhasil dan dashboard Seller tampil | Header |
| DSK-FND01-007 | Validasi | P1 | Dusk | Tamu | Form kosong | Email kosong | Isi sandi → kirim | Field email ditandai dan tetap tamu | Fokus input |
| DSK-FND01-008 | Validasi | P1 | Dusk | Tamu | Form kosong | abc@ | Isi email → isi sandi → kirim | Format email ditolak, tidak berpindah ke dashboard | Field |
| DSK-FND01-009 | Validasi | P1 | Dusk | Tamu | Form kosong | Sandi kosong | Isi email → kirim | Sandi wajib dan sesi belum dibuat | Field |
| DSK-FND01-010 | Validasi | P2 | PHPUnit | Tamu | LoginRequest | 256 karakter | Kirim nilai melewati batas 255 | Galat email, sesi kosong | Error bag |
| DSK-FND01-011 | Validasi | P0 | Dusk | Buyer | Akun aktif | Sandi salah | Kirim → periksa pesan → buka /dashboard | Email atau kata sandi salah, atau akun tidak aktif. Kembali ke login | Pesan |
| DSK-FND01-012 | Validasi | P0 | Dusk | Seller | Akun nonaktif | Sandi benar | Kirim → cek login | Pesan umum sama dengan sandi salah | Pesan |
| DSK-FND01-013 | Validasi | P1 | Dusk | Tamu | Akun tidak terdaftar | asing@example.test | Kirim kredensial → buka dashboard | Pesan umum, akses tetap ditolak | Pesan |
| DSK-FND01-014 | Limiter | P1 | Dusk | Buyer | Limiter kosong | 5 salah lalu 1 benar dalam semenit | Kirim lima kali → kirim benar | Percobaan keenam diblokir dengan sisa waktu | Banner |
| DSK-FND01-015 | Limiter | P2 | PHPUnit | Buyer | Lima gagal | Lewati waktu limiter | Majukan waktu uji → login valid | Sesi baru aktif dan penghitung bersih | Limiter |
| DSK-FND01-016 | Sesi | P1 | PHPUnit | Tamu | Token lama | Email valid | Kirim login dengan token lama → kirim dengan token baru | Kembali dengan email terjaga lalu berhasil | Redirect |
| DSK-FND01-017 | Demo | P2 | PHPUnit | Tamu | Demo mati | Role valid | POST login.demo | 404 tanpa sesi baru | Respons |
