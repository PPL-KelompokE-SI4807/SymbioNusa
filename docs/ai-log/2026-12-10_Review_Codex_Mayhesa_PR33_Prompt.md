# Log AI: 2026-12-10 | Review | Codex | Mayhesa

- **PBI terkait:** PBI-15 / SYM-19
- **Tujuan sesi:** Periksa kesesuaian prompt tindak lanjut dari Dhafi untuk Zacky dengan review GitHub dan pola handoff tim.
- **Konteks yang diberikan ke agent (berkas/halaman):** PR #33, komentar review Dhafi, panduan tim §6.4, §8 dan §10.10, dokumen desain layar 30–31, serta handoff PR #29.

## Prompt

```
Periksa apakah prompt tindak lanjut review Dhafi untuk Zacky sudah sesuai dan mirip dengan prompt yang biasa kita buat. Cocokkan dengan PR #33.
```

## Ringkasan hasil

- GitHub mencatat Changes requested oleh AchmadDhafi dan empat thread terbuka: tiga perbaikan wajib dan satu saran opsional. Head PR `7771b84659748530f5b3060cb0ee66cd00c1d82a` sama dengan SHA dalam prompt.
- Struktur prompt mengikuti pola handoff tim. Revisi yang diusulkan mencakup §10.10 untuk alur pemilik PR, rujukan UI wajib, database MySQL uji, izin sebelum push, serta draf pembaruan deskripsi PR.

## Penilaian

- Dipakai: Temuan, prioritas, skenario Buyer/Seller/Admin, dan kebutuhan verifikasi yang ditulis Dhafi.
- Diperbaiki: Rujukan panduan, alur persetujuan dan balasan review, serta format Markdown untuk versi yang diteruskan. Panduan anggota dikecualikan secara lokal dari Git, sehingga akses Zacky ke salinannya belum terverifikasi.
- Kesalahan AI yang ditemukan: Rujukan §6.4 ditujukan untuk reviewer. §10.10 secara khusus mengatur revisi oleh pemilik PR.

## Bukti

- Commit/PR: [PR #33](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/pull/33), [review Dhafi](https://github.com/PPL-KelompokE-SI4807/SymbioNusa/pull/33#pullrequestreview-6275861851).
- Test: Pencocokan review dan inspeksi sumber pada SHA di atas. Sesi ini berfokus pada evaluasi prompt.
