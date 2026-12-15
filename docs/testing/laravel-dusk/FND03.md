# FND-03 • Pemulihan akses

routes/auth.php, app/Http/Controllers/Auth/{PasswordResetLink,NewPassword}Controller.php, tests/Feature/Auth/PasswordResetTest.php. ResetPage memakai #email, #password dan name=password_confirmation. Usulkan @reset-request dan @reset-save. Setiap kasus positif mendapat inbox lokal dan token baru. Hapus pesan dan akun sintetis setelah kasus. Jangan merekam URL bertoken. AC Tautan mencakup privasi, Ubah memeriksa penggantian kredensial.
| ID | AC | Prioritas | Layer | Aktor | Prasyarat | Data | Langkah | Ekspektasi | Bukti |
|---|---|---|---|---|---|---|---|---|---|
| DSK-FND03-001 | Tautan | P0 | Dusk | Buyer | Aktif | buyer1@example.test | Login → lupa sandi → isi email → kirim → buka inbox lokal | Pesan umum dan tepat satu email ke Buyer | Jumlah email |
| DSK-FND03-002 | Tautan | P1 | Dusk | Tamu | Tidak terdaftar | asing@example.test | Buka /forgot-password → kirim email → cek inbox | Pesan identik dengan akun aktif dan nol email | Banner |
| DSK-FND03-003 | Tautan | P1 | Dusk | Seller | Nonaktif | seller2@example.test | Ajukan tautan → cek inbox | Pesan identik dan nol email | Banner |
| DSK-FND03-004 | Tautan | P1 | Dusk | Tamu | Form tamu | Kosong | Kirim tanpa email | Wajib isi, nol email | Field |
| DSK-FND03-005 | Tautan | P2 | Dusk | Tamu | Form tamu | x@ | Kirim email salah format | Ditolak, nol email | Field |
| DSK-FND03-006 | Tautan | P2 | PHPUnit | Tamu | Limiter kosong | 7 permintaan satu menit | Kirim permintaan 1–7 pada endpoint lupa | Permintaan ketujuh dibatasi | Kode HTTP |
| DSK-FND03-007 | Ubah | P0 | Dusk | Buyer | Tautan segar | 8 karakter sama | Buka tautan → isi dua sandi sama → simpan → masuk dengan sandi baru | Login baru berhasil | Header |
| DSK-FND03-008 | Ubah | P1 | Dusk | Buyer | Reset sukses | Sandi lama | Buka login → isi kredensial lama → kirim | Login gagal | Banner |
| DSK-FND03-009 | Ubah | P1 | Dusk | Buyer | Tautan segar | 7 karakter sama | Isi kedua field → simpan | Minimal 8, sandi lama masih berlaku | Galat |
| DSK-FND03-010 | Ubah | P1 | Dusk | Buyer | Tautan segar | 8 dan 9 berbeda | Isi kedua field → simpan | Konfirmasi kata sandi tidak sama. Tidak disimpan | Galat |
| DSK-FND03-011 | Ubah | P1 | Dusk | Buyer | Tautan segar | Keduanya kosong | Kirim tanpa isi | Wajib mengisi kata sandi | Field |
| DSK-FND03-012 | Token | P1 | Dusk | Buyer | Tautan sudah digunakan | Sandi baru lain | Buka lagi → isi valid → simpan | Tautan ditolak, sandi terakhir tetap | Galat |
| DSK-FND03-013 | Token | P1 | PHPUnit | Buyer | Token valid | Usia melebihi konfigurasi broker | Majukan waktu → kirim reset | Ditolak dan hash tidak berubah | Respons |
| DSK-FND03-014 | Token | P1 | PHPUnit | Buyer | Token akun A | Email B | Ajukan perubahan akun B memakai token A | Keduanya tidak berubah | Perbandingan hash tersamarkan |
