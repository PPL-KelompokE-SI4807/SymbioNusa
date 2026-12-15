# PBI-03 · Faktor dampak

Mayhesa · Rencana, belum dijalankan · origin/staging ddabd60 · SYM-7

## Dasar dan jalur uji

Sumber bisnis di docs/design/Proposal_SymbioNusa_lengkap.md baris PBI-03. Kode AC di bawah adalah pengelompokan kerja lokal. Cocokkan routes/web.php dengan /admin/parameter-dampak serta berkas berikut. Semua nama pengujian mengacu pada tests/Feature kecuali bila ditulis lain.

ImpactFactorController, ImpactFactorPolicy, StoreImpactFactorRequest, ImpactFactorRules, app/Livewire/ImpactFactorVersionForm.php dan Services/Impact/ImpactCalculator. Bandingkan ImpactFactor*Test.php, OrderImpactRecordingTest dan tests/Unit/ImpactCalculatorTest. Kontrol #categories_id_categories, #berlaku_dari dan wire:model parameters.* serta sample.*. Usulan @impact-preview-result dan @impact-activate.

**Data dasar** — Kain D, ef_buang 1, ef_virgin 2, ef_proses 0.5, ef_trans 0.1, substitution_rate 0.75, harga_virgin_ref 1000, biaya_buang_ref 100. Simulasi 5000 kg, 120 km, Rp600/kg. D adalah tanggal lokal Asia/Jakarta. N×A berarti teks A berulang N karakter. Setiap variasi memakai salinan data bersih.

1. Buka daftar Admin dan pilih /versi-baru
2. Pilih Kain dan tanggal, isi empat faktor lalu rasio serta dua referensi
3. Isi contoh dan tekan simulasi, tunggu hasil Livewire
4. Simpan, cari V2, buka detail dan periksa status
5. Aktifkan dan filter kategori Kain, buka kembali V1

Untuk variasi field, jalankan urutan utama sampai form terkait, ganti satu nilai, lanjutkan aksi pada baris. Untuk penolakan periksa pesan di field atau validitas HTML, lalu pastikan jumlah dan isi rekaman tetap. Untuk sukses cocokkan identitas, angka dan status di detail atau daftar setelah refresh. Jika masukan tidak dapat diwakili kontrol browser, pisahkan bukti pembatasan UI dan uji server lewat PHPUnit. Verifikasi database, waktu terkontrol dan transaksi bersamaan selalu memakai pengujian pendamping. Simpan bukti dengan ID kasus, bersihkan sesi, berkas dan data sintetis setelah setiap kasus.

## Risiko dan keputusan

Simulasi tidak menyimpan data. Acuan manual 5 ton, penghematan Seller 5000×700 = Rp3.500.000, Buyer 5000×400 = Rp2.000.000, emisi bersih 5000×(1+0,75×2−0,5)−5×120×0,1 = 9940 kg CO₂e. Verifikasi satuan tampilan dan pembulatan sebelum membandingkan teks.

## Peta cakupan

- Simulasi — 001
- Versi — 002
- Aktivasi — 003
- Validasi categories_id_categories — 004 s.d. 007
- Validasi berlaku_dari — 008 s.d. 012
- Validasi ef_buang — 013 s.d. 019
- Validasi ef_virgin — 020 s.d. 026
- Validasi ef_proses — 027 s.d. 033
- Validasi ef_trans — 034 s.d. 040
- Validasi harga_virgin_ref — 041 s.d. 047
- Validasi biaya_buang_ref — 048 s.d. 054
- Validasi substitution_rate — 055 s.d. 061
- Simulasi sample_weight — 062 s.d. 068
- Simulasi sample_distance — 069 s.d. 075
- Simulasi sample_price — 076 s.d. 082
- Daftar kategori — 083
- Daftar status — 084
- Konsistensi — 085 s.d. 090
- Akses — 091 s.d. 094

## Kasus

| ID | AC | Prioritas | Layer | Aktor | Prasyarat | Data | Langkah | Ekspektasi | Bukti |
|---|---|---|---|---|---|---|---|---|---|
| DSK-PBI03-001 | Simulasi | P0 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | Data dasar | Jalankan 1–3 tanpa simpan | Hasil sesuai hitung manual, faktor dan log tidak bertambah | Tangkapan + detail setelah muat ulang |
| DSK-PBI03-002 | Versi | P0 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | V2 berlaku D | Jalankan 1–4 | V2 nonaktif, V1 tetap aktif | Tangkapan + detail setelah muat ulang |
| DSK-PBI03-003 | Aktivasi | P0 | Dusk | Admin | V2 tersimpan | V2 berlaku D | Jalankan 5 lalu periksa kategori lain | Hanya V2 aktif, kategori lain tetap | Tangkapan + detail setelah muat ulang |
| DSK-PBI03-004 | Validasi categories_id_categories | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | categories_id_categories = kosong | Kirim formulir utama dengan satu perubahan, cek categories_id_categories dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-005 | Validasi categories_id_categories | P1 | PHPUnit | Admin | Kain aktif non-B3, versi V1 aktif | categories_id_categories = arsip | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI03-006 | Validasi categories_id_categories | P1 | PHPUnit | Admin | Kain aktif non-B3, versi V1 aktif | categories_id_categories = B3 | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI03-007 | Validasi categories_id_categories | P1 | PHPUnit | Admin | Kain aktif non-B3, versi V1 aktif | categories_id_categories = ID hilang | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI03-008 | Validasi berlaku_dari | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | berlaku_dari = 1000-01-01 | Kirim formulir utama dengan satu perubahan, cek berlaku_dari dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI03-009 | Validasi berlaku_dari | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | berlaku_dari = D+1 | Kirim formulir utama dengan satu perubahan, cek berlaku_dari dan muat ulang | Lolos validasi dan tersimpan satu kali | Hasil aksi + nilai tersimpan |
| DSK-PBI03-010 | Validasi berlaku_dari | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | berlaku_dari = kosong | Kirim formulir utama dengan satu perubahan, cek berlaku_dari dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-011 | Validasi berlaku_dari | P1 | PHPUnit | Admin | Kain aktif non-B3, versi V1 aktif | berlaku_dari = 0999-12-31 | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI03-012 | Validasi berlaku_dari | P1 | PHPUnit | Admin | Kain aktif non-B3, versi V1 aktif | berlaku_dari = 2026-02-29 | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI03-013 | Validasi ef_buang | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | ef_buang = 0 | Simpan versi dengan satu perubahan, cek ef_buang dan muat ulang | Versi nonaktif tersimpan | Hasil aksi + nilai tersimpan |
| DSK-PBI03-014 | Validasi ef_buang | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | ef_buang = 9999.9999 | Simpan versi dengan satu perubahan, cek ef_buang dan muat ulang | Versi nonaktif tersimpan | Hasil aksi + nilai tersimpan |
| DSK-PBI03-015 | Validasi ef_buang | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | ef_buang = -1 | Simpan versi dengan satu perubahan, cek ef_buang dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-016 | Validasi ef_buang | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | ef_buang = kosong | Simpan versi dengan satu perubahan, cek ef_buang dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-017 | Validasi ef_buang | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | ef_buang = 10000 | Simpan versi dengan satu perubahan, cek ef_buang dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-018 | Validasi ef_buang | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | ef_buang = 0.00001 | Simpan versi dengan satu perubahan, cek ef_buang dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-019 | Validasi ef_buang | P1 | PHPUnit | Admin | Kain aktif non-B3, versi V1 aktif | ef_buang = abc | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI03-020 | Validasi ef_virgin | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | ef_virgin = 0 | Simpan versi dengan satu perubahan, cek ef_virgin dan muat ulang | Versi nonaktif tersimpan | Hasil aksi + nilai tersimpan |
| DSK-PBI03-021 | Validasi ef_virgin | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | ef_virgin = 9999.9999 | Simpan versi dengan satu perubahan, cek ef_virgin dan muat ulang | Versi nonaktif tersimpan | Hasil aksi + nilai tersimpan |
| DSK-PBI03-022 | Validasi ef_virgin | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | ef_virgin = -1 | Simpan versi dengan satu perubahan, cek ef_virgin dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-023 | Validasi ef_virgin | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | ef_virgin = kosong | Simpan versi dengan satu perubahan, cek ef_virgin dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-024 | Validasi ef_virgin | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | ef_virgin = 10000 | Simpan versi dengan satu perubahan, cek ef_virgin dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-025 | Validasi ef_virgin | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | ef_virgin = 0.00001 | Simpan versi dengan satu perubahan, cek ef_virgin dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-026 | Validasi ef_virgin | P1 | PHPUnit | Admin | Kain aktif non-B3, versi V1 aktif | ef_virgin = abc | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI03-027 | Validasi ef_proses | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | ef_proses = 0 | Simpan versi dengan satu perubahan, cek ef_proses dan muat ulang | Versi nonaktif tersimpan | Hasil aksi + nilai tersimpan |
| DSK-PBI03-028 | Validasi ef_proses | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | ef_proses = 9999.9999 | Simpan versi dengan satu perubahan, cek ef_proses dan muat ulang | Versi nonaktif tersimpan | Hasil aksi + nilai tersimpan |
| DSK-PBI03-029 | Validasi ef_proses | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | ef_proses = -1 | Simpan versi dengan satu perubahan, cek ef_proses dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-030 | Validasi ef_proses | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | ef_proses = kosong | Simpan versi dengan satu perubahan, cek ef_proses dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-031 | Validasi ef_proses | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | ef_proses = 10000 | Simpan versi dengan satu perubahan, cek ef_proses dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-032 | Validasi ef_proses | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | ef_proses = 0.00001 | Simpan versi dengan satu perubahan, cek ef_proses dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-033 | Validasi ef_proses | P1 | PHPUnit | Admin | Kain aktif non-B3, versi V1 aktif | ef_proses = abc | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI03-034 | Validasi ef_trans | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | ef_trans = 0 | Simpan versi dengan satu perubahan, cek ef_trans dan muat ulang | Versi nonaktif tersimpan | Hasil aksi + nilai tersimpan |
| DSK-PBI03-035 | Validasi ef_trans | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | ef_trans = 9999.9999 | Simpan versi dengan satu perubahan, cek ef_trans dan muat ulang | Versi nonaktif tersimpan | Hasil aksi + nilai tersimpan |
| DSK-PBI03-036 | Validasi ef_trans | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | ef_trans = -1 | Simpan versi dengan satu perubahan, cek ef_trans dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-037 | Validasi ef_trans | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | ef_trans = kosong | Simpan versi dengan satu perubahan, cek ef_trans dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-038 | Validasi ef_trans | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | ef_trans = 10000 | Simpan versi dengan satu perubahan, cek ef_trans dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-039 | Validasi ef_trans | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | ef_trans = 0.00001 | Simpan versi dengan satu perubahan, cek ef_trans dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-040 | Validasi ef_trans | P1 | PHPUnit | Admin | Kain aktif non-B3, versi V1 aktif | ef_trans = abc | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI03-041 | Validasi harga_virgin_ref | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | harga_virgin_ref = 0 | Simpan versi dengan satu perubahan, cek harga_virgin_ref dan muat ulang | Versi nonaktif tersimpan | Hasil aksi + nilai tersimpan |
| DSK-PBI03-042 | Validasi harga_virgin_ref | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | harga_virgin_ref = 9999999999.99 | Simpan versi dengan satu perubahan, cek harga_virgin_ref dan muat ulang | Versi nonaktif tersimpan | Hasil aksi + nilai tersimpan |
| DSK-PBI03-043 | Validasi harga_virgin_ref | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | harga_virgin_ref = -1 | Simpan versi dengan satu perubahan, cek harga_virgin_ref dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-044 | Validasi harga_virgin_ref | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | harga_virgin_ref = kosong | Simpan versi dengan satu perubahan, cek harga_virgin_ref dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-045 | Validasi harga_virgin_ref | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | harga_virgin_ref = 10000000000 | Simpan versi dengan satu perubahan, cek harga_virgin_ref dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-046 | Validasi harga_virgin_ref | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | harga_virgin_ref = 0.001 | Simpan versi dengan satu perubahan, cek harga_virgin_ref dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-047 | Validasi harga_virgin_ref | P1 | PHPUnit | Admin | Kain aktif non-B3, versi V1 aktif | harga_virgin_ref = abc | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI03-048 | Validasi biaya_buang_ref | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | biaya_buang_ref = 0 | Simpan versi dengan satu perubahan, cek biaya_buang_ref dan muat ulang | Versi nonaktif tersimpan | Hasil aksi + nilai tersimpan |
| DSK-PBI03-049 | Validasi biaya_buang_ref | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | biaya_buang_ref = 9999999999.99 | Simpan versi dengan satu perubahan, cek biaya_buang_ref dan muat ulang | Versi nonaktif tersimpan | Hasil aksi + nilai tersimpan |
| DSK-PBI03-050 | Validasi biaya_buang_ref | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | biaya_buang_ref = -1 | Simpan versi dengan satu perubahan, cek biaya_buang_ref dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-051 | Validasi biaya_buang_ref | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | biaya_buang_ref = kosong | Simpan versi dengan satu perubahan, cek biaya_buang_ref dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-052 | Validasi biaya_buang_ref | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | biaya_buang_ref = 10000000000 | Simpan versi dengan satu perubahan, cek biaya_buang_ref dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-053 | Validasi biaya_buang_ref | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | biaya_buang_ref = 0.001 | Simpan versi dengan satu perubahan, cek biaya_buang_ref dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-054 | Validasi biaya_buang_ref | P1 | PHPUnit | Admin | Kain aktif non-B3, versi V1 aktif | biaya_buang_ref = abc | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI03-055 | Validasi substitution_rate | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | substitution_rate = 0 | Simpan versi dengan satu perubahan, cek substitution_rate dan muat ulang | Versi nonaktif tersimpan | Hasil aksi + nilai tersimpan |
| DSK-PBI03-056 | Validasi substitution_rate | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | substitution_rate = 1 | Simpan versi dengan satu perubahan, cek substitution_rate dan muat ulang | Versi nonaktif tersimpan | Hasil aksi + nilai tersimpan |
| DSK-PBI03-057 | Validasi substitution_rate | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | substitution_rate = -1 | Simpan versi dengan satu perubahan, cek substitution_rate dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-058 | Validasi substitution_rate | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | substitution_rate = kosong | Simpan versi dengan satu perubahan, cek substitution_rate dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-059 | Validasi substitution_rate | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | substitution_rate = 2 | Simpan versi dengan satu perubahan, cek substitution_rate dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-060 | Validasi substitution_rate | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | substitution_rate = 0.001 | Simpan versi dengan satu perubahan, cek substitution_rate dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-061 | Validasi substitution_rate | P1 | PHPUnit | Admin | Kain aktif non-B3, versi V1 aktif | substitution_rate = abc | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI03-062 | Simulasi sample_weight | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | sample_weight = 0.01 | Tekan simulasi dengan satu perubahan, cek sample_weight dan muat ulang | Hasil dihitung ulang tanpa menyimpan versi | Hasil aksi + nilai tersimpan |
| DSK-PBI03-063 | Simulasi sample_weight | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | sample_weight = 9999999999.99 | Tekan simulasi dengan satu perubahan, cek sample_weight dan muat ulang | Hasil dihitung ulang tanpa menyimpan versi | Hasil aksi + nilai tersimpan |
| DSK-PBI03-064 | Simulasi sample_weight | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | sample_weight = 0 | Tekan simulasi dengan satu perubahan, cek sample_weight dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-065 | Simulasi sample_weight | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | sample_weight = kosong | Tekan simulasi dengan satu perubahan, cek sample_weight dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-066 | Simulasi sample_weight | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | sample_weight = 10000000000 | Tekan simulasi dengan satu perubahan, cek sample_weight dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-067 | Simulasi sample_weight | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | sample_weight = 0.001 | Tekan simulasi dengan satu perubahan, cek sample_weight dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-068 | Simulasi sample_weight | P1 | PHPUnit | Admin | Kain aktif non-B3, versi V1 aktif | sample_weight = abc | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI03-069 | Simulasi sample_distance | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | sample_distance = 0 | Tekan simulasi dengan satu perubahan, cek sample_distance dan muat ulang | Hasil dihitung ulang tanpa menyimpan versi | Hasil aksi + nilai tersimpan |
| DSK-PBI03-070 | Simulasi sample_distance | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | sample_distance = 999999.99 | Tekan simulasi dengan satu perubahan, cek sample_distance dan muat ulang | Hasil dihitung ulang tanpa menyimpan versi | Hasil aksi + nilai tersimpan |
| DSK-PBI03-071 | Simulasi sample_distance | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | sample_distance = -1 | Tekan simulasi dengan satu perubahan, cek sample_distance dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-072 | Simulasi sample_distance | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | sample_distance = kosong | Tekan simulasi dengan satu perubahan, cek sample_distance dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-073 | Simulasi sample_distance | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | sample_distance = 1000000 | Tekan simulasi dengan satu perubahan, cek sample_distance dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-074 | Simulasi sample_distance | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | sample_distance = 0.001 | Tekan simulasi dengan satu perubahan, cek sample_distance dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-075 | Simulasi sample_distance | P1 | PHPUnit | Admin | Kain aktif non-B3, versi V1 aktif | sample_distance = abc | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI03-076 | Simulasi sample_price | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | sample_price = 0 | Tekan simulasi dengan satu perubahan, cek sample_price dan muat ulang | Hasil dihitung ulang tanpa menyimpan versi | Hasil aksi + nilai tersimpan |
| DSK-PBI03-077 | Simulasi sample_price | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | sample_price = 9999999999.99 | Tekan simulasi dengan satu perubahan, cek sample_price dan muat ulang | Hasil dihitung ulang tanpa menyimpan versi | Hasil aksi + nilai tersimpan |
| DSK-PBI03-078 | Simulasi sample_price | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | sample_price = -1 | Tekan simulasi dengan satu perubahan, cek sample_price dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-079 | Simulasi sample_price | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | sample_price = kosong | Tekan simulasi dengan satu perubahan, cek sample_price dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-080 | Simulasi sample_price | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | sample_price = 10000000000 | Tekan simulasi dengan satu perubahan, cek sample_price dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-081 | Simulasi sample_price | P1 | Dusk | Admin | Kain aktif non-B3, versi V1 aktif | sample_price = 0.001 | Tekan simulasi dengan satu perubahan, cek sample_price dan muat ulang | Tolak tanpa perubahan data | Pesan field atau validitas native + data awal |
| DSK-PBI03-082 | Simulasi sample_price | P1 | PHPUnit | Admin | Kain aktif non-B3, versi V1 aktif | sample_price = abc | Uji permintaan terisolasi dengan variasi ini, baca ulang data | Tolak tanpa perubahan data | Respons + selisih basis data |
| DSK-PBI03-083 | Daftar kategori | P2 | Dusk | Admin | Dua kategori dengan beberapa versi | kategori = Kain | Buka daftar, terapkan filter, periksa baris, bersihkan filter | Hanya baris cocok lalu seluruh baris berizin kembali | Daftar sebelum dan sesudah |
| DSK-PBI03-084 | Daftar status | P2 | Dusk | Admin | Dua kategori dengan beberapa versi | status = Aktif | Buka daftar, terapkan filter, periksa baris, bersihkan filter | Hanya baris cocok lalu seluruh baris berizin kembali | Daftar sebelum dan sesudah |
| DSK-PBI03-085 | Konsistensi | P0 | Dusk | Admin | Versi sesuai kasus | V3 D+1 | Buka detail | Aktivasi tidak tersedia dengan alasan | Tangkapan + detail setelah muat ulang |
| DSK-PBI03-086 | Konsistensi | P0 | PHPUnit | Admin | Versi sesuai kasus | V3 D+1 | Ajukan aktivasi pada layanan | Ditolak, V1 tetap aktif | Respons + selisih basis data |
| DSK-PBI03-087 | Konsistensi | P0 | PHPUnit | Admin | Versi sesuai kasus | V2 dan V3 | Aktifkan bersamaan dari dua koneksi | Tepat satu versi aktif | Respons + selisih basis data |
| DSK-PBI03-088 | Konsistensi | P0 | PHPUnit | Admin | Versi sesuai kasus | Log PO selesai V1 | Aktifkan V2, baca log lama | Versi dan nominal lama tetap | Respons + selisih basis data |
| DSK-PBI03-089 | Konsistensi | P0 | PHPUnit | Admin | Versi sesuai kasus | PO selesai dua kali | Kirim ulang peristiwa selesai | Satu log per PO | Respons + selisih basis data |
| DSK-PBI03-090 | Konsistensi | P0 | Dusk | Admin | Versi sesuai kasus | Jarak 0 | Ulangi simulasi dengan jarak 0 | Emisi bersih 10000 kg CO₂e | Tangkapan + detail setelah muat ulang |
| DSK-PBI03-091 | Akses | P0 | Dusk | Tamu | ID sah, sesi sesuai aktor | /admin/parameter-dampak | Buka langsung, periksa tujuan dan isi | Diarahkan ke login tanpa data | Tujuan akhir dan halaman penolakan |
| DSK-PBI03-092 | Akses | P0 | Dusk | Seller | ID sah, sesi sesuai aktor | /admin/parameter-dampak | Buka langsung, periksa tujuan dan isi | Akses ditolak tanpa detail atau tombol mutasi | Tujuan akhir dan halaman penolakan |
| DSK-PBI03-093 | Akses | P0 | Dusk | Buyer | ID sah, sesi sesuai aktor | /admin/parameter-dampak | Buka langsung, periksa tujuan dan isi | Akses ditolak tanpa detail atau tombol mutasi | Tujuan akhir dan halaman penolakan |
| DSK-PBI03-094 | Akses | P0 | Dusk | Inspector | ID sah, sesi sesuai aktor | /admin/parameter-dampak | Buka langsung, periksa tujuan dan isi | Akses ditolak tanpa detail atau tombol mutasi | Tujuan akhir dan halaman penolakan |

## Arahan implementasi untuk Mayhesa

> Baca AGENTS.md dan ulangi pemeriksaan sumber PBI-03 pada SHA yang akan diuji. Siapkan tests/Browser/PBI03/PBI03Test.php dan Pages/PBI03Page.php sebagai usulan. Gunakan test_pbi03_NNN sesuai nomor kasus. Dahulukan P0 lalu P1, perluas P2 setelah stabil. Kaitkan tiap hasil dengan ID dan bukti, gunakan akun terpisah dan tunggu perubahan DOM yang spesifik. Jangan membuat ulang pengujian server yang sudah memadai. Catat ketidaksesuaian untuk PM sebelum menetapkan ekspektasi baru.
