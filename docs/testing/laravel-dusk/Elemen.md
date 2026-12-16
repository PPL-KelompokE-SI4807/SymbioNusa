# Peta antarmuka dan validasi

Inventaris statis staging untuk penelusuran. Setiap nama field statis menjadi kandidat selector melalui name atau id. Cocokkan DOM hasil render sebelum dipakai. Untuk komponen dinamis pilih atribut dusk berawalan modul dan kunci objek. Abaikan atribut ikon. Nomor baris berlaku di ddabd60.

## Route dan middleware

### routes/auth.php

```text
13  Route::middleware('guest')->group(function () use ($noStore) {
14  Route::get('/login', [AuthenticatedSessionController::class, 'create'])->middleware($noStore)->name('login');
15  Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
19  Route::post('/login/demo/{role}', DemoLoginController::class)
25  Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->middleware($noStore)->name('password.request');
26  Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
29  Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->middleware($noStore)->name('password.reset');
30  Route::post('/reset-password', [NewPasswordController::class, 'store'])
36  Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
```

### routes/web.php

```text
28  Route::get('/', function () {
32  Route::middleware(['auth'])->group(function () {
33  Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
35  Route::prefix('perusahaan')->name('companies.')->group(function () {
36  Route::get('/profil', [CompanyController::class, 'edit'])->name('edit');
37  Route::put('/profil', [CompanyController::class, 'update'])->name('update');
38  Route::post('/ganti-peran', [CompanyController::class, 'switchRole'])->name('switch-role');
40  Route::post('/dokumen', [CompanyDocumentController::class, 'store'])->name('documents.store');
41  Route::delete('/dokumen/{document}', [CompanyDocumentController::class, 'destroy'])->name('documents.destroy');
44  Route::prefix('admin/verifikasi-perusahaan')->name('admin.companies.')->group(function () {
45  Route::get('/', [CompanyVerificationController::class, 'index'])->name('index');
46  Route::get('/{company}', [CompanyVerificationController::class, 'show'])->name('show');
47  Route::post('/{company}/setujui', [CompanyVerificationController::class, 'approve'])->name('approve');
48  Route::post('/{company}/tolak', [CompanyVerificationController::class, 'reject'])->name('reject');
51  Route::prefix('admin/kategori')->name('admin.categories.')->group(function () {
52  Route::get('/', [CategoryController::class, 'index'])->name('index');
53  Route::get('/create', [CategoryController::class, 'create'])->name('create');
54  Route::post('/', [CategoryController::class, 'store'])->name('store');
55  Route::get('/{category}', [CategoryController::class, 'show'])->name('show');
56  Route::get('/{category}/edit', [CategoryController::class, 'edit'])->name('edit');
57  Route::put('/{category}', [CategoryController::class, 'update'])->name('update');
58  Route::patch('/{category}', [CategoryController::class, 'update']);
59  Route::post('/{category}/arsip', [CategoryController::class, 'archive'])->name('archive');
60  Route::post('/{category}/pulihkan', [CategoryController::class, 'unarchive'])->name('unarchive');
63  Route::prefix('admin/parameter-dampak')->name('admin.impact-factors.')->group(function () {
64  Route::get('/', [ImpactFactorController::class, 'index'])->name('index');
65  Route::get('/versi-baru', [ImpactFactorController::class, 'create'])->name('create');
66  Route::post('/', [ImpactFactorController::class, 'store'])->name('store');
67  Route::get('/{impactFactor}', [ImpactFactorController::class, 'show'])->name('show');
68  Route::post('/{impactFactor}/aktifkan', [ImpactFactorController::class, 'activate'])->name('activate');
72  Route::prefix('admin/inspector')->name('admin.inspectors.')->group(function () {
73  Route::get('/', [InspectorProfileController::class, 'index'])->name('index');
74  Route::get('/daftarkan', [InspectorProfileController::class, 'create'])->name('create');
75  Route::post('/', [InspectorProfileController::class, 'store'])->name('store');
76  Route::get('/{inspector}', [InspectorProfileController::class, 'show'])->name('show');
77  Route::get('/{inspector}/ubah', [InspectorProfileController::class, 'edit'])->name('edit');
78  Route::put('/{inspector}', [InspectorProfileController::class, 'update'])->name('update');
79  Route::get('/{inspector}/perpanjang', [InspectorProfileController::class, 'renewForm'])->name('renew.form');
80  Route::post('/{inspector}/perpanjang', [InspectorProfileController::class, 'renew'])->name('renew');
81  Route::post('/{inspector}/keluarkan', [InspectorProfileController::class, 'deactivate'])->name('deactivate');
83  Route::get('/inspector/{inspector}/sertifikat', [InspectorProfileController::class, 'certificate'])->name('inspectors.certificate');
84  Route::get('/profil-kompetensi', [InspectorProfileController::class, 'mine'])->name('inspector.profile');
85  Route::post('/profil-kompetensi/sertifikat', [InspectorProfileController::class, 'uploadMine'])->name('inspector.profile.certificate');
88  Route::prefix('rfq')->name('rfq.')->group(function () {
89  Route::get('/', [RfqController::class, 'index'])->name('index');
90  Route::get('/create', [RfqController::class, 'create'])->name('create')->middleware('company.verified');
91  Route::post('/', [RfqController::class, 'store'])->name('store')->middleware('company.verified');
92  Route::get('/{rfq}', [RfqController::class, 'show'])->name('show');
93  Route::post('/{rfq}/counter', [RfqController::class, 'counter'])->name('counter')->middleware('company.verified');
94  Route::post('/{rfq}/accept', [RfqController::class, 'accept'])->name('accept')->middleware('company.verified');
95  Route::post('/{rfq}/reject', [RfqController::class, 'reject'])->name('reject');
96  Route::post('/{rfq}/withdraw', [RfqController::class, 'withdraw'])->name('withdraw');
99  Route::prefix('po')->name('po.')->group(function () {
100  Route::get('/', [PurchaseOrderController::class, 'index'])->name('index');
101  Route::get('/create', [PurchaseOrderController::class, 'create'])->name('create')->middleware('company.verified');
102  Route::post('/', [PurchaseOrderController::class, 'store'])->name('store')->middleware('company.verified');
103  Route::get('/{po}', [PurchaseOrderController::class, 'show'])->name('show');
104  Route::delete('/{po}', [PurchaseOrderController::class, 'destroy'])->name('destroy');
105  Route::post('/{po}/send', [PurchaseOrderController::class, 'send'])->name('send')->middleware('company.verified');
106  Route::post('/{po}/confirm', [PurchaseOrderController::class, 'confirm'])->name('confirm')->middleware('company.verified');
107  Route::post('/{po}/reject', [PurchaseOrderController::class, 'reject'])->name('reject');
108  Route::post('/{po}/cancel', [PurchaseOrderController::class, 'cancel'])->name('cancel');
112  Route::prefix('seller/invoices')->name('seller.invoices.')->group(function () {
113  Route::get('/daftar', [InvoiceController::class, 'sellerIndex'])->name('manage');
114  Route::get('/terbitkan', [InvoiceController::class, 'create'])->name('create');
115  Route::post('/terbitkan', [InvoiceController::class, 'store'])->name('store');
116  Route::post('/{invoice}/void', [InvoiceController::class, 'void'])->name('void');
119  Route::prefix('invoices')->name('invoices.')->group(function () {
120  Route::get('/{invoice}', [InvoiceController::class, 'show'])->name('show');
121  Route::get('/{invoice}/pdf', [InvoiceController::class, 'download'])->name('download');
124  Route::prefix('buyer/invoices')->name('buyer.invoices.')->group(function () {
125  Route::get('/daftar', [InvoiceController::class, 'buyerIndex'])->name('manage');
129  Route::prefix('buyer/invoices')->name('buyer.invoices.')->group(function () {
130  Route::get('/', [PaymentController::class, 'buyerInvoices'])->name('index');
131  Route::get('/{invoice}/bayar', [PaymentController::class, 'create'])->name('pay');
132  Route::post('/{invoice}/bayar', [PaymentController::class, 'store'])->name('store');
135  Route::prefix('seller/invoices')->name('seller.invoices.')->group(function () {
136  Route::get('/', [PaymentController::class, 'sellerInvoices'])->name('index');
139  Route::prefix('seller/payments')->name('seller.payments.')->group(function () {
140  Route::get('/{payment}/verifikasi', [PaymentController::class, 'showVerify'])->name('verify');
141  Route::post('/{payment}/verifikasi', [PaymentController::class, 'processVerify'])->name('processVerify');
144  Route::get('/payments/{payment}/bukti', [PaymentController::class, 'streamProof'])->name('payments.proof');
147  Route::prefix('buyer/kebutuhan')->name('buyer.demands.')->group(function () {
148  Route::get('/', [DemandRequestController::class, 'buyerIndex'])->name('index');
149  Route::get('/buat', [DemandRequestController::class, 'create'])->name('create')->middleware('company.verified');
150  Route::post('/', [DemandRequestController::class, 'store'])->name('store')->middleware('company.verified');
151  Route::get('/{demand}/edit', [DemandRequestController::class, 'edit'])->name('edit')->middleware('company.verified');
152  Route::put('/{demand}', [DemandRequestController::class, 'update'])->name('update')->middleware('company.verified');
153  Route::patch('/{demand}/tutup', [DemandRequestController::class, 'close'])->name('close');
154  Route::delete('/{demand}', [DemandRequestController::class, 'destroy'])->name('destroy');
157  Route::prefix('seller/papan-kebutuhan')->name('seller.demands.')->group(function () {
158  Route::get('/', [DemandRequestController::class, 'sellerIndex'])->name('index');
159  Route::get('/{demand}', [DemandRequestController::class, 'sellerShow'])->name('show');
163  Route::prefix('inspector/verifikasi-dokumen')->name('inspector.verifications.')->group(function () {
164  Route::get('/', [DocumentVerificationController::class, 'index'])->name('index');
165  Route::get('/{verification}', [DocumentVerificationController::class, 'show'])->name('show');
166  Route::post('/{verification}', [DocumentVerificationController::class, 'verify'])->name('verify');
170  Route::prefix('admin/penugasan-inspeksi')->name('admin.inspections.')->group(function () {
171  Route::get('/', [InspectionAssignmentController::class, 'index'])->name('index');
172  Route::get('/{order}/tugaskan', [InspectionAssignmentController::class, 'create'])->name('create');
173  Route::post('/{order}/tugaskan', [InspectionAssignmentController::class, 'store'])->name('store');
174  Route::get('/{inspection}', [InspectionAssignmentController::class, 'show'])->name('show');
175  Route::post('/{inspection}/batalkan', [InspectionAssignmentController::class, 'cancel'])->name('cancel');
179  Route::get('/inspector/tugas-inspeksi', [InspectionAssignmentController::class, 'inspectorTasks'])->name('inspector.tasks.index');
182  Route::prefix('seller/listings')->name('seller.listings.')->group(function () {
183  Route::get('/', [ListingController::class, 'index'])->name('index');
184  Route::get('/buat', [ListingController::class, 'create'])->name('create');
185  Route::post('/', [ListingController::class, 'store'])->name('store');
186  Route::get('/{listing}', [ListingController::class, 'show'])->name('show');
187  Route::get('/{listing}/edit', [ListingController::class, 'edit'])->name('edit');
188  Route::put('/{listing}', [ListingController::class, 'update'])->name('update');
189  Route::post('/{listing}/arsip', [ListingController::class, 'archive'])->name('archive');
193  Route::prefix('admin/moderasi-listing')->name('admin.listings.')->group(function () {
194  Route::get('/', [ListingModerationController::class, 'index'])->name('index');
195  Route::post('/{listing}/turunkan', [ListingModerationController::class, 'archive'])->name('archive');
198  Route::prefix('admin/moderasi-ulasan')->name('admin.reviews.')->group(function () {
199  Route::get('/', [ReviewModerationController::class, 'index'])->name('index');
200  Route::delete('/{review}', [ReviewModerationController::class, 'destroy'])->name('destroy');
203  Route::name('reviews.')->group(function () {
204  Route::get('/ulasan', [ReviewController::class, 'index'])->name('index');
205  Route::get('/ulasan/{review}', [ReviewController::class, 'show'])->name('show');
206  Route::put('/ulasan/{review}', [ReviewController::class, 'update'])->name('update');
207  Route::get('/po/{purchaseOrder}/ulasan', [ReviewController::class, 'create'])->name('create');
208  Route::post('/po/{purchaseOrder}/ulasan', [ReviewController::class, 'store'])->name('store');
212  Route::prefix('pengiriman')->name('shipments.')->group(function () {
213  Route::get('/', [ShipmentController::class, 'index'])->name('index');
214  Route::get('/buat', [ShipmentController::class, 'create'])->name('create')->middleware('company.verified');
215  Route::post('/', [ShipmentController::class, 'store'])->name('store')->middleware('company.verified');
216  Route::get('/{shipment}', [ShipmentController::class, 'show'])->name('show');
217  Route::get('/{shipment}/ubah', [ShipmentController::class, 'edit'])->name('edit')->middleware('company.verified');
218  Route::put('/{shipment}', [ShipmentController::class, 'update'])->name('update')->middleware('company.verified');
219  Route::post('/{shipment}/terbitkan', [ShipmentController::class, 'issue'])->name('issue')->middleware('company.verified');
220  Route::post('/{shipment}/tiba', [ShipmentController::class, 'arrive'])->name('arrive');
221  Route::post('/{shipment}/batalkan', [ShipmentController::class, 'cancel'])->name('cancel');
222  Route::get('/{shipment}/manifes', [ShipmentController::class, 'manifest'])->name('manifest');
223  Route::get('/{shipment}/dokumen/{document}', [ShipmentDocumentController::class, 'download'])->name('documents.download');
224  Route::delete('/{shipment}/dokumen/{document}', [ShipmentDocumentController::class, 'destroy'])->name('documents.destroy');
228  Route::prefix('penerimaan')->name('goods-receipts.')->group(function () {
229  Route::get('/', [GoodsReceiptController::class, 'index'])->name('index');
230  Route::get('/catat', [GoodsReceiptController::class, 'create'])->name('create');
231  Route::post('/', [GoodsReceiptController::class, 'store'])->name('store');
232  Route::get('/{goodsReceipt}', [GoodsReceiptController::class, 'show'])->name('show');
233  Route::get('/{goodsReceipt}/koreksi', [GoodsReceiptController::class, 'edit'])->name('edit');
234  Route::put('/{goodsReceipt}', [GoodsReceiptController::class, 'update'])->name('update');
238  Route::prefix('sengketa')->name('disputes.')->group(function () {
239  Route::get('/', [DisputeController::class, 'index'])->name('index');
240  Route::get('/buat', [DisputeController::class, 'create'])->name('create');
241  Route::post('/', [DisputeController::class, 'store'])->name('store');
242  Route::get('/{dispute}', [DisputeController::class, 'show'])->name('show');
243  Route::post('/{dispute}/tanggapi', [DisputeController::class, 'respond'])->name('respond');
244  Route::post('/{dispute}/putusan', [DisputeController::class, 'resolve'])->name('resolve');
245  Route::delete('/{dispute}', [DisputeController::class, 'withdraw'])->name('withdraw');
246  Route::get('/{dispute}/bukti', [DisputeController::class, 'downloadEvidence'])->name('evidence');
247  Route::get('/{dispute}/tanggapan/{auditLogId}/bukti', [DisputeController::class, 'downloadResponseEvidence'])->name('response-evidence');
251  Route::prefix('katalog')->name('catalog.')->group(function () {
252  Route::get('/', [CatalogController::class, 'index'])->name('index');
253  Route::get('/{listing}', [CatalogController::class, 'show'])->name('show');
```
## Aturan input

### app/Http/Requests/AssignInspectionRequest.php

```text
28  'users_id_user' => ['required', 'integer', 'exists:users,id_user'],
29  'mode_verifikasi' => [
34  'is_override' => ['nullable', 'boolean'],
35  'alasan_mode' => [
42  'jadwal' => ['required', 'date', 'after_or_equal:now'],
54  'users_id_user.required' => 'Pilih salah satu Inspector yang memenuhi syarat.',
55  'users_id_user.exists' => 'Inspector yang dipilih tidak terdaftar.',
56  'mode_verifikasi.required' => 'Mode verifikasi wajib ditentukan.',
57  'mode_verifikasi.in' => 'Mode verifikasi harus berupa Desk atau Lapangan.',
58  'alasan_mode.required_if' => 'Alasan wajib diisi jika mode verifikasi diubah dari rekomendasi sistem.',
59  'alasan_mode.max' => 'Alasan penyesuaian mode tidak boleh lebih dari 255 karakter.',
60  'jadwal.required' => 'Jadwal pelaksanaan inspeksi wajib ditentukan.',
61  'jadwal.date' => 'Format tanggal dan jam jadwal inspeksi tidak valid.',
62  'jadwal.after_or_equal' => 'Jadwal inspeksi tidak boleh ditentukan di masa lampau.',
```

### app/Http/Requests/Auth/ForgotPasswordRequest.php

```text
23  'email' => ['required', 'string', 'email', 'max:255'],
33  'email.required' => 'Email wajib diisi.',
34  'email.email' => 'Format email tidak valid.',
```

### app/Http/Requests/Auth/LoginRequest.php

```text
33  'email' => ['required', 'string', 'email', 'max:255'],
34  'password' => ['required', 'string'],
44  'email.required' => 'Email wajib diisi.',
45  'email.email' => 'Format email tidak valid.',
46  'password.required' => 'Kata sandi wajib diisi.',
60  'email' => $this->string('email')->lower()->toString(),
61  'password' => $this->string('password')->toString(),
62  'status' => 'AKTIF',
70  'email' => 'Email atau kata sandi salah, atau akun tidak aktif.',
91  'email' => 'Terlalu banyak percobaan masuk. Coba lagi dalam '.ceil($seconds / 60).' menit.',
```

### app/Http/Requests/Auth/ResetPasswordRequest.php

```text
24  'token' => ['required', 'string'],
25  'email' => ['required', 'string', 'email', 'max:255'],
26  'password' => ['required', 'string', 'confirmed', Password::min(8)],
36  'token.required' => 'Tautan reset tidak lengkap. Minta tautan baru.',
37  'email.required' => 'Email wajib diisi.',
38  'email.email' => 'Format email tidak valid.',
39  'password.required' => 'Kata sandi baru wajib diisi.',
40  'password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
41  'password.min' => 'Kata sandi minimal :min karakter.',
```

### app/Http/Requests/CancelPurchaseOrderRequest.php

```text
25  'alasan' => ['nullable', 'string', 'max:500'],
35  'alasan.max' => 'Alasan pembatalan maksimal 500 karakter.',
```

### app/Http/Requests/CounterOfferRfqRequest.php

```text
27  'volume_kg' => ['required', 'numeric', 'gt:0'],
28  'harga_per_kg' => ['required', 'numeric', 'gt:0'],
29  'catatan' => ['nullable', 'string', 'max:255'],
58  'volume_kg.required' => 'Volume penawaran balik (kg) wajib diisi.',
59  'volume_kg.numeric' => 'Volume penawaran balik harus berupa angka.',
60  'volume_kg.gt' => 'Volume penawaran balik harus lebih besar dari 0.',
61  'harga_per_kg.required' => 'Harga penawaran balik per kg wajib diisi.',
62  'harga_per_kg.numeric' => 'Harga penawaran balik harus berupa angka.',
63  'harga_per_kg.gt' => 'Harga penawaran balik harus lebih besar dari 0.',
64  'catatan.max' => 'Catatan penawaran balik maksimal 255 karakter.',
```

### app/Http/Requests/DeleteReviewRequest.php

```text
22  'alasan' => ['required', 'string', 'max:512'],
30  'alasan.required' => 'Alasan penghapusan wajib diisi.',
31  'alasan.string' => 'Alasan penghapusan harus berupa teks.',
32  'alasan.max' => 'Alasan penghapusan maksimal :max karakter.',
```

### app/Http/Requests/GoodsReceiptRequest.php

```text
28  'berat_diterima_kg' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
29  'berat_ditolak_kg' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
30  'kadar_air_persen' => ['nullable', 'numeric', 'min:0', 'max:100'],
31  'kondisi' => ['required', 'string', 'max:255'],
32  'catatan' => ['nullable', 'string', 'max:255'],
52  'shipments_manifests_id_shipment_manifest.required' => 'Pilih pengiriman yang akan dicatat penerimaannya.',
53  'shipments_manifests_id_shipment_manifest.exists' => 'Pengiriman yang dipilih tidak ditemukan.',
54  'berat_diterima_kg.required' => 'Berat diterima wajib diisi.',
55  'berat_diterima_kg.numeric' => 'Berat diterima harus berupa angka.',
56  'berat_diterima_kg.min' => 'Berat diterima tidak boleh negatif.',
57  'berat_ditolak_kg.numeric' => 'Berat ditolak harus berupa angka.',
58  'berat_ditolak_kg.min' => 'Berat ditolak tidak boleh negatif.',
59  'kadar_air_persen.numeric' => 'Kadar air harus berupa angka.',
60  'kadar_air_persen.min' => 'Kadar air minimal 0%.',
61  'kadar_air_persen.max' => 'Kadar air maksimal 100%.',
62  'kondisi.required' => 'Kondisi material wajib dipilih atau diisi.',
63  'kondisi.max' => 'Kondisi material maksimal 255 karakter.',
64  'catatan.max' => 'Catatan penerimaan maksimal 255 karakter.',
```

### app/Http/Requests/ImpactFactorRules.php

```text
14  'ef_buang' => $emissionFactor,
15  'ef_virgin' => $emissionFactor,
16  'ef_proses' => $emissionFactor,
17  'ef_trans' => $emissionFactor,
18  'substitution_rate' => ['bail', 'required', 'numeric', 'decimal:0,2', 'min:0', 'max:1'],
19  'harga_virgin_ref' => $referencePrice,
20  'biaya_buang_ref' => $referencePrice,
28  'required' => 'Isi :attribute.',
29  'numeric' => 'Nilai :attribute harus berupa angka.',
30  'decimal' => 'Jumlah desimal untuk :attribute harus :decimal digit.',
31  'min' => 'Nilai :attribute tidak boleh kurang dari :min.',
32  'max' => 'Nilai :attribute tidak boleh lebih dari :max.',
33  'substitution_rate.min' => 'Substitution rate harus antara 0 dan 1.',
34  'substitution_rate.max' => 'Substitution rate harus antara 0 dan 1.',
42  'ef_buang' => 'faktor emisi pembuangan awal',
43  'ef_virgin' => 'faktor emisi bahan primer',
44  'ef_proses' => 'faktor emisi pemrosesan',
45  'ef_trans' => 'faktor emisi angkutan',
46  'substitution_rate' => 'substitution rate',
47  'harga_virgin_ref' => 'harga bahan primer pembanding',
48  'biaya_buang_ref' => 'biaya buang',
```

### app/Http/Requests/IndexSellerInvoiceRequest.php

```text
22  'q' => ['nullable', 'string', 'max:100'],
23  'status' => ['nullable', Rule::enum(InvoiceStatus::class)],
24  'buyer' => ['nullable', 'integer', 'min:1', 'max:2147483647'],
25  'period' => ['nullable', 'date_format:Y-m'],
33  'q.string' => 'Kata kunci harus berupa teks.',
34  'q.max' => 'Kata kunci maksimal 100 karakter.',
35  'status.enum' => 'Status invoice yang dipilih tidak valid.',
36  'buyer.integer' => 'Buyer yang dipilih tidak valid.',
37  'buyer.min' => 'Buyer yang dipilih tidak valid.',
38  'buyer.max' => 'Buyer yang dipilih tidak valid.',
39  'period.date_format' => 'Periode harus berupa bulan dan tahun yang valid.',
```

### app/Http/Requests/Inspector/DeactivateInspectorRequest.php

```text
24  'alasan' => ['required', 'string', 'min:10', 'max:500'],
```

### app/Http/Requests/Inspector/InspectorRules.php

```text
20  'bidang_keahlian' => ['required', 'array', 'min:1'],
21  'bidang_keahlian.*' => [
29  'wilayah_tugas' => ['required', 'string', Rule::in(Wilayah::PROVINSI)],
59  'id_user.required' => 'Pilih akun pengguna Inspector.',
60  'id_user.integer' => 'Akun pengguna tidak valid.',
61  'id_user.exists' => 'Akun harus berperan Inspector dan berstatus aktif.',
62  'id_user.unique' => 'Akun ini sudah terdaftar di registri Inspector.',
63  'bidang_keahlian.required' => 'Pilih minimal satu bidang keahlian.',
64  'bidang_keahlian.array' => 'Bidang keahlian tidak valid.',
65  'bidang_keahlian.min' => 'Pilih minimal satu bidang keahlian.',
66  'bidang_keahlian.*.integer' => 'Bidang keahlian tidak valid.',
67  'bidang_keahlian.*.distinct' => 'Bidang keahlian tidak boleh dipilih dua kali.',
68  'bidang_keahlian.*.exists' => 'Bidang keahlian harus kategori material aktif dan bukan B3.',
69  'wilayah_tugas.required' => 'Pilih wilayah tugas.',
70  'wilayah_tugas.in' => 'Pilih wilayah tugas dari daftar provinsi.',
71  'no_sertifikat.required' => 'Isi nomor sertifikat.',
72  'no_sertifikat.max' => 'Nomor sertifikat maksimal 100 karakter.',
73  'no_sertifikat.unique' => 'Nomor sertifikat ini sudah dipakai Inspector lain.',
74  'berlaku_sampai.required' => 'Isi tanggal berlaku sampai.',
75  'berlaku_sampai.date' => 'Tanggal berlaku sampai tidak valid.',
76  'berlaku_sampai.after' => 'Tanggal berlaku sampai harus setelah hari ini.',
77  'sertifikat.required' => 'Unggah berkas sertifikat.',
78  'sertifikat.file' => 'Berkas sertifikat gagal diunggah. Coba lagi.',
79  'sertifikat.uploaded' => 'Berkas sertifikat gagal diunggah. Ukuran maksimal '.$maxMb.' MB.',
80  'sertifikat.mimes' => 'Berkas sertifikat harus PDF, JPG, atau PNG.',
81  'sertifikat.max' => 'Ukuran berkas sertifikat maksimal '.$maxMb.' MB.',
82  'alasan.required' => 'Tuliskan alasan mengeluarkan Inspector.',
83  'alasan.min' => 'Alasan minimal 10 karakter.',
84  'alasan.max' => 'Alasan maksimal 500 karakter.',
```

### app/Http/Requests/Inspector/RenewInspectorCertificateRequest.php

```text
31  'berlaku_sampai' => ['required', 'date', 'after:'.InspectorProfile::today()->toDateString()],
32  'no_sertifikat' => [
36  'sertifikat' => InspectorRules::certificateFile(required: false),
```

### app/Http/Requests/Inspector/StoreInspectorProfileRequest.php

```text
22  'id_user' => [
29  'no_sertifikat' => ['required', 'string', 'max:100', Rule::unique('inspector_profiles', 'no_sertifikat')],
30  'berlaku_sampai' => ['required', 'date', 'after:'.InspectorProfile::today()->toDateString()],
31  'sertifikat' => InspectorRules::certificateFile(required: true),
```

### app/Http/Requests/Inspector/UpdateInspectorProfileRequest.php

```text
32  'no_sertifikat' => [
36  'sertifikat' => InspectorRules::certificateFile(required: false),
```

### app/Http/Requests/Inspector/UploadOwnCertificateRequest.php

```text
28  'sertifikat' => InspectorRules::certificateFile(required: true),
```

### app/Http/Requests/RejectPurchaseOrderRequest.php

```text
25  'alasan_penolakan' => ['required', 'string', 'min:3', 'max:500'],
35  'alasan_penolakan.required' => 'Alasan penolakan wajib diisi.',
36  'alasan_penolakan.min' => 'Alasan penolakan minimal 3 karakter.',
37  'alasan_penolakan.max' => 'Alasan penolakan maksimal 500 karakter.',
```

### app/Http/Requests/RejectRfqRequest.php

```text
25  'alasan_penolakan' => ['required', 'string', 'min:3', 'max:255'],
35  'alasan_penolakan.required' => 'Alasan penolakan wajib diisi.',
36  'alasan_penolakan.min' => 'Alasan penolakan minimal 3 karakter.',
37  'alasan_penolakan.max' => 'Alasan penolakan maksimal 255 karakter.',
```

### app/Http/Requests/ResolveDisputeRequest.php

```text
25  'keputusan' => ['required', 'string', Rule::in(DisputeService::ACTIVE_DECISIONS)],
26  'nilai_penyesuaian_rp' => [
33  'dasar_putusan' => ['required', 'string', 'max:400'],
47  'keputusan.required' => 'Jenis putusan wajib dipilih.',
48  'keputusan.in' => $inMessage,
49  'nilai_penyesuaian_rp.required' => 'Nilai penyesuaian wajib diisi untuk putusan penyesuaian harga.',
50  'nilai_penyesuaian_rp.numeric' => 'Nilai penyesuaian harus berupa angka.',
51  'nilai_penyesuaian_rp.min' => 'Nilai penyesuaian tidak boleh negatif.',
52  'dasar_putusan.required' => 'Dasar putusan wajib diisi.',
53  'dasar_putusan.max' => 'Dasar putusan maksimal 400 karakter.',
```

### app/Http/Requests/RespondDisputeRequest.php

```text
25  'tanggapan' => ['required', 'string', 'max:1000'],
26  'bukti' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', "max:{$maxKb}"],
38  'tanggapan.required' => 'Tanggapan wajib diisi.',
39  'tanggapan.max' => 'Tanggapan maksimal 1.000 karakter.',
40  'bukti.file' => 'Lampiran tanggapan harus berupa berkas yang valid.',
41  'bukti.mimes' => 'Lampiran tanggapan harus berformat PDF, JPG, atau PNG.',
42  'bukti.max' => "Ukuran lampiran tanggapan maksimal {$maxMb} MB.",
```

### app/Http/Requests/ReviewRatingRequest.php

```text
13  'rating_mutu' => ['required', 'integer', 'between:1,5'],
14  'rating_ketepatan' => ['required', 'integer', 'between:1,5'],
15  'rating_komunikasi' => ['required', 'integer', 'between:1,5'],
16  'komentar' => ['nullable', 'string', 'max:512'],
24  'required' => ':attribute wajib diisi.',
25  'integer' => ':attribute harus berupa bilangan bulat.',
26  'between' => ':attribute harus antara :min dan :max.',
27  'komentar.string' => 'Komentar harus berupa teks.',
28  'komentar.max' => 'Komentar maksimal :max karakter.',
36  'rating_mutu' => 'Rating mutu',
37  'rating_ketepatan' => 'Rating ketepatan',
38  'rating_komunikasi' => 'Rating komunikasi',
```

### app/Http/Requests/ShipmentRequest.php

```text
32  'purchase_orders_id_purchase_order' => [Rule::requiredIf($isCreate), 'nullable', 'integer', 'exists:purchase_orders,id_purchase_order'],
33  'armada' => ['required', 'string', 'max:100'],
34  'plat' => ['required', 'string', 'max:20', 'regex:/^[A-Z]{1,2}\s?\d{1,4}\s?[A-Z]{0,3}$/'],
35  'sopir' => ['required', 'string', 'max:100'],
36  'jadwal' => ['required', 'date'],
37  'rute' => ['required', 'string', 'max:255'],
38  'berat_dikirim_kg' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
39  'alasan_berat' => ['nullable', 'string', 'max:500'],
40  'aksi' => ['nullable', Rule::in(['draf', 'terbitkan'])],
41  'dokumen' => ['nullable', 'array', 'max:'.ShipmentService::MAX_DOCUMENTS],
42  'dokumen.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:'.ShipmentService::MAX_UPLOAD_KB],
52  'purchase_orders_id_purchase_order' => 'order',
53  'plat' => 'nomor pelat',
54  'sopir' => 'nama sopir',
55  'jadwal' => 'jadwal berangkat',
56  'berat_dikirim_kg' => 'berat dikirim',
57  'alasan_berat' => 'alasan berat kurang',
58  'dokumen.*' => 'surat jalan',
68  'plat.regex' => 'Format nomor pelat tidak valid (contoh: D 1234 ABC).',
69  'dokumen.max' => 'Maksimal '.ShipmentService::MAX_DOCUMENTS.' surat jalan per pengiriman.',
70  'dokumen.*.mimes' => 'Surat jalan harus berformat PDF, JPG, atau PNG.',
71  'dokumen.*.max' => 'Ukuran tiap surat jalan maksimal 5 MB.',
```

### app/Http/Requests/StoreCategoryRequest.php

```text
45  'is_b3_prohibited' => $this->boolean('is_b3_prohibited'),
46  'wajib_sertifikat_lab' => $this->boolean('wajib_sertifikat_lab'),
58  'nama' => ['required', 'string', 'max:100'],
59  'categories_id_categories' => ['nullable', 'integer', 'exists:categories,id_categories'],
60  'is_b3_prohibited' => ['boolean'],
61  'toleransi_susut_persen' => ['required', 'numeric', 'min:0', 'max:100'],
62  'kadar_air_maks_persen' => ['nullable', 'numeric', 'min:0', 'max:100'],
63  'toleransi_kadar_air_poin' => ['nullable', 'numeric', 'min:0', 'max:100'],
64  'tingkat_risiko' => ['required', 'in:RENDAH,TINGGI'],
65  'wajib_sertifikat_lab' => ['boolean'],
66  'status' => ['nullable', 'in:AKTIF,ARSIP'],
67  'spec_schema' => ['nullable', 'array'],
68  'spec_schema.*.nama' => ['required_with:spec_schema', 'string', 'max:100'],
69  'spec_schema.*.tipe' => ['required_with:spec_schema', 'string', 'max:50'],
70  'spec_schema.*.satuan' => ['nullable', 'string', 'max:50'],
71  'spec_schema.*.wajib' => ['nullable', 'boolean'],
83  'nama.required' => 'Nama kategori wajib diisi.',
84  'nama.max' => 'Nama kategori maksimal 100 karakter.',
85  'categories_id_categories.exists' => 'Kategori induk yang dipilih tidak valid.',
86  'toleransi_susut_persen.required' => 'Toleransi susut tonase wajib diisi.',
87  'toleransi_susut_persen.numeric' => 'Toleransi susut harus berupa angka.',
88  'toleransi_susut_persen.min' => 'Toleransi susut minimal 0%.',
89  'toleransi_susut_persen.max' => 'Toleransi susut maksimal 100%.',
90  'kadar_air_maks_persen.numeric' => 'Kadar air maksimum harus berupa angka.',
91  'kadar_air_maks_persen.min' => 'Kadar air maksimum minimal 0%.',
92  'kadar_air_maks_persen.max' => 'Kadar air maksimum maksimal 100%.',
93  'toleransi_kadar_air_poin.numeric' => 'Toleransi poin kadar air harus berupa angka.',
94  'toleransi_kadar_air_poin.min' => 'Toleransi poin kadar air minimal 0.',
95  'toleransi_kadar_air_poin.max' => 'Toleransi poin kadar air maksimal 100.',
96  'tingkat_risiko.required' => 'Tingkat risiko wajib dipilih.',
97  'tingkat_risiko.in' => 'Tingkat risiko harus bernilai RENDAH atau TINGGI.',
98  'spec_schema.array' => 'Format templat spesifikasi harus berupa array atau JSON valid.',
99  'spec_schema.*.nama.required_with' => 'Nama parameter spesifikasi wajib diisi.',
100  'spec_schema.*.tipe.required_with' => 'Tipe parameter spesifikasi wajib diisi.',
```

### app/Http/Requests/StoreCompanyDocumentRequest.php

```text
19  'jenis' => ['required', 'string', 'max:45', Rule::in(array_keys(CompanyVerificationService::DOCUMENT_TYPES))],
20  'berlaku_sampai' => ['nullable', 'date', 'after:today'],
21  'dokumen' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
28  'jenis.required' => 'Jenis dokumen legalitas wajib dipilih.',
29  'dokumen.mimes' => 'Format berkas wajib PDF, JPG, JPEG, atau PNG.',
30  'dokumen.max' => 'Ukuran berkas maksimal adalah 5 MB.',
31  'berlaku_sampai.after' => 'Tanggal masa berlaku dokumen harus lebih dari hari ini.',
```

### app/Http/Requests/StoreDemandRequestRequest.php

```text
30  'categories_id_categories' => ['required', 'integer', 'exists:categories,id_categories'],
31  'volume_kg' => ['required', 'numeric', 'min:0.01'],
32  'harga_maks' => ['nullable', 'numeric', 'min:0'],
33  'berlaku_sampai' => ['nullable', 'date', 'after_or_equal:today'],
34  'frekuensi' => ['required', Rule::in(['SEKALI', 'MINGGUAN', 'BULANAN'])],
35  'action' => ['nullable', 'string', Rule::in(['draft', 'publish'])],
36  'spesifikasi_min' => ['nullable', 'array'],
90  'categories_id_categories.required' => 'Kategori material wajib dipilih.',
91  'categories_id_categories.exists' => 'Kategori material yang dipilih tidak valid.',
92  'volume_kg.required' => 'Volume kebutuhan wajib diisi.',
93  'volume_kg.min' => 'Volume kebutuhan minimal 0.01 kg.',
94  'harga_maks.min' => 'Harga maksimal tidak boleh bernilai negatif.',
95  'berlaku_sampai.after_or_equal' => 'Tanggal batas berlaku tidak boleh di masa lampau.',
96  'frekuensi.required' => 'Frekuensi pasokan wajib dipilih.',
97  'frekuensi.in' => 'Pilihan frekuensi tidak valid.',
```

### app/Http/Requests/StoreDisputeRequest.php

```text
27  'purchase_orders_id_purchase_order' => ['required', 'integer', 'exists:purchase_orders,id_purchase_order'],
28  'jenis' => ['required', Rule::enum(DisputeType::class)],
29  'deskripsi' => ['required', 'string', 'max:512'],
30  'bukti' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', "max:{$maxKb}"],
42  'purchase_orders_id_purchase_order.required' => 'Pilih Purchase Order yang disengketakan.',
43  'purchase_orders_id_purchase_order.exists' => 'Purchase Order yang dipilih tidak ditemukan.',
44  'jenis.required' => 'Jenis sengketa wajib dipilih.',
45  'jenis.enum' => 'Jenis sengketa tidak valid.',
46  'deskripsi.required' => 'Uraian ketidaksesuaian wajib diisi.',
47  'deskripsi.max' => 'Uraian ketidaksesuaian maksimal 512 karakter.',
48  'bukti.file' => 'Lampiran bukti harus berupa berkas yang valid.',
49  'bukti.mimes' => 'Lampiran bukti harus berformat PDF, JPG, atau PNG.',
50  'bukti.max' => "Ukuran lampiran bukti maksimal {$maxMb} MB.",
```

### app/Http/Requests/StoreImpactFactorRequest.php

```text
20  'categories_id_categories' => [
27  'berlaku_dari' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:1000-01-01'],
36  'categories_id_categories.integer' => 'Kategori material yang dipilih tidak valid.',
37  'categories_id_categories.exists' => 'Pilih kategori material aktif dan non-B3.',
38  'berlaku_dari.date_format' => 'Tanggal berlaku tidak valid.',
39  'berlaku_dari.after_or_equal' => 'Tanggal berlaku tidak valid.',
47  'categories_id_categories' => 'kategori material',
49  'berlaku_dari' => 'tanggal berlaku',
```

### app/Http/Requests/StoreInvoiceRequest.php

```text
22  'purchase_orders_id_purchase_order' => [
47  'purchase_orders_id_purchase_order.required' => 'Purchase Order wajib dipilih.',
48  'purchase_orders_id_purchase_order.integer' => 'Purchase Order yang dipilih tidak valid.',
```

### app/Http/Requests/StoreListingRequest.php

```text
26  'judul' => ['required', 'string', 'max:255'],
27  'categories_id_categories' => ['required', 'integer', 'exists:categories,id_categories'],
28  'volume_kg' => ['required', 'numeric', 'min:0.01'],
29  'harga_per_kg' => ['required', 'numeric', 'min:0'],
30  'biaya_buang_per_kg' => ['nullable', 'numeric', 'min:0'],
31  'metode_buang_sebelumnya' => ['nullable', 'string', 'max:100'],
32  'lokasi' => ['required', 'string', 'max:255'],
33  'status' => ['required', 'in:DRAF,PUBLISHED'],
34  'spesifikasi' => ['nullable', 'array'],
35  'surat_non_b3' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
36  'foto_sampel' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
37  'tanggal_pengambilan_sampel' => ['nullable', 'date'],
38  'sertifikat_lab' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
48  'judul.required' => 'Judul listing wajib diisi.',
49  'categories_id_categories.required' => 'Kategori material wajib dipilih.',
50  'categories_id_categories.exists' => 'Kategori material yang dipilih tidak valid.',
51  'volume_kg.required' => 'Volume material wajib diisi.',
52  'volume_kg.min' => 'Volume minimal 0.01 kg.',
53  'harga_per_kg.required' => 'Harga per kg wajib diisi.',
54  'harga_per_kg.min' => 'Harga tidak boleh negatif.',
55  'lokasi.required' => 'Lokasi asal material wajib diisi.',
56  'status.required' => 'Status listing wajib dipilih.',
57  'surat_non_b3.max' => 'Ukuran berkas surat pernyataan non-B3 maksimal 5 MB.',
58  'surat_non_b3.mimes' => 'Format surat pernyataan non-B3 harus PDF, JPG, atau PNG.',
59  'foto_sampel.max' => 'Ukuran berkas foto sampel maksimal 5 MB.',
60  'foto_sampel.mimes' => 'Format foto sampel harus JPG atau PNG.',
61  'sertifikat_lab.max' => 'Ukuran berkas sertifikat lab maksimal 5 MB.',
62  'sertifikat_lab.mimes' => 'Format sertifikat lab harus PDF, JPG, atau PNG.',
```

### app/Http/Requests/StorePaymentRequest.php

```text
37  'tgl_transfer' => ['required', 'date'],
38  'nominal' => ['required', 'numeric', 'min:0'],
39  'bank_asal' => ['required', 'string', 'max:50'],
40  'nomor_rekening_asal' => ['required', 'string', 'max:50'],
41  'nama_rekening_asal' => ['required', 'string', 'max:100'],
42  'bukti' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', "max:{$maxKb}"],
52  'tgl_transfer.required' => 'Tanggal transfer wajib diisi.',
53  'tgl_transfer.date' => 'Format tanggal transfer tidak valid.',
54  'nominal.required' => 'Nominal transfer wajib diisi.',
55  'nominal.numeric' => 'Nominal transfer harus berupa angka.',
56  'nominal.min' => 'Nominal transfer tidak boleh kurang dari 0.',
57  'bank_asal.required' => 'Nama bank asal wajib diisi.',
58  'nomor_rekening_asal.required' => 'Nomor rekening asal wajib diisi.',
59  'nama_rekening_asal.required' => 'Nama pemilik rekening asal wajib diisi.',
60  'bukti.required' => 'Berkas bukti transfer wajib diunggah.',
61  'bukti.file' => 'Bukti transfer harus berupa berkas.',
62  'bukti.mimes' => 'Bukti transfer harus berformat PDF, JPG, JPEG, atau PNG.',
63  'bukti.max' => 'Ukuran berkas bukti transfer maksimal 5 MB.',
```

### app/Http/Requests/StorePurchaseOrderRequest.php

```text
22  'rfq_contracts_id_rfq_contract' => ['required', 'integer', 'exists:rfq_contracts,id_rfq_contract', 'unique:purchase_orders,rfq_contracts_id_rfq_contract'],
23  'jarak_km' => ['nullable', 'numeric', 'min:0', 'max:999999'],
24  'action' => ['required', 'in:draft,send'],
34  'rfq_contracts_id_rfq_contract.required' => 'Kontrak RFQ wajib dipilih.',
35  'rfq_contracts_id_rfq_contract.exists' => 'Kontrak RFQ yang dipilih tidak valid.',
36  'rfq_contracts_id_rfq_contract.unique' => 'Purchase Order untuk kontrak RFQ ini sudah pernah dibuat sebelumnya.',
37  'jarak_km.numeric' => 'Jarak pengiriman harus berupa angka.',
38  'jarak_km.min' => 'Jarak pengiriman tidak boleh bernilai negatif.',
39  'action.required' => 'Aksi simpan draf atau kirim wajib ditentukan.',
40  'action.in' => 'Aksi harus berupa simpan draf atau kirim ke seller.',
```

### app/Http/Requests/StoreRfqRequest.php

```text
24  'listings_id_listings' => ['required', 'integer', 'exists:listings,id_listings'],
25  'volume_kg' => ['required', 'numeric', 'gt:0'],
26  'harga_per_kg' => ['required', 'numeric', 'gt:0'],
27  'tenggat_hari' => ['nullable', 'integer', 'min:1', 'max:7'],
28  'catatan' => ['nullable', 'string', 'max:255'],
72  'listings_id_listings.required' => 'Listing material wajib dipilih.',
73  'listings_id_listings.exists' => 'Listing material tidak ditemukan di katalog.',
74  'volume_kg.required' => 'Volume pengajuan (kg) wajib diisi.',
75  'volume_kg.numeric' => 'Volume pengajuan harus berupa angka.',
76  'volume_kg.gt' => 'Volume pengajuan harus lebih besar dari 0.',
77  'harga_per_kg.required' => 'Harga penawaran per kg wajib diisi.',
78  'harga_per_kg.numeric' => 'Harga penawaran harus berupa angka.',
79  'harga_per_kg.gt' => 'Harga penawaran harus lebih besar dari 0.',
80  'tenggat_hari.integer' => 'Tenggat hari harus berupa bilangan bulat.',
81  'tenggat_hari.min' => 'Tenggat negosiasi minimal 1 hari.',
82  'tenggat_hari.max' => 'Tenggat negosiasi maksimal 7 hari.',
83  'catatan.max' => 'Catatan penawaran maksimal 255 karakter.',
```

### app/Http/Requests/UpdateCategoryRequest.php

```text
51  'is_b3_prohibited' => $this->boolean('is_b3_prohibited'),
52  'wajib_sertifikat_lab' => $this->boolean('wajib_sertifikat_lab'),
67  'nama' => ['required', 'string', 'max:100'],
68  'categories_id_categories' => [
78  'is_b3_prohibited' => ['boolean'],
79  'toleransi_susut_persen' => ['required', 'numeric', 'min:0', 'max:100'],
80  'kadar_air_maks_persen' => ['nullable', 'numeric', 'min:0', 'max:100'],
81  'toleransi_kadar_air_poin' => ['nullable', 'numeric', 'min:0', 'max:100'],
82  'tingkat_risiko' => ['required', 'in:RENDAH,TINGGI'],
83  'wajib_sertifikat_lab' => ['boolean'],
84  'status' => ['nullable', 'in:AKTIF,ARSIP'],
85  'spec_schema' => ['nullable', 'array'],
86  'spec_schema.*.nama' => ['required_with:spec_schema', 'string', 'max:100'],
87  'spec_schema.*.tipe' => ['required_with:spec_schema', 'string', 'max:50'],
88  'spec_schema.*.satuan' => ['nullable', 'string', 'max:50'],
89  'spec_schema.*.wajib' => ['nullable', 'boolean'],
101  'nama.required' => 'Nama kategori wajib diisi.',
102  'nama.max' => 'Nama kategori maksimal 100 karakter.',
103  'categories_id_categories.exists' => 'Kategori induk yang dipilih tidak valid.',
104  'toleransi_susut_persen.required' => 'Toleransi susut tonase wajib diisi.',
105  'toleransi_susut_persen.numeric' => 'Toleransi susut harus berupa angka.',
106  'toleransi_susut_persen.min' => 'Toleransi susut minimal 0%.',
107  'toleransi_susut_persen.max' => 'Toleransi susut maksimal 100%.',
108  'kadar_air_maks_persen.numeric' => 'Kadar air maksimum harus berupa angka.',
109  'kadar_air_maks_persen.min' => 'Kadar air maksimum minimal 0%.',
110  'kadar_air_maks_persen.max' => 'Kadar air maksimum maksimal 100%.',
111  'toleransi_kadar_air_poin.numeric' => 'Toleransi poin kadar air harus berupa angka.',
112  'toleransi_kadar_air_poin.min' => 'Toleransi poin kadar air minimal 0.',
113  'toleransi_kadar_air_poin.max' => 'Toleransi poin kadar air maksimal 100.',
114  'tingkat_risiko.required' => 'Tingkat risiko wajib dipilih.',
115  'tingkat_risiko.in' => 'Tingkat risiko harus bernilai RENDAH atau TINGGI.',
116  'spec_schema.array' => 'Format templat spesifikasi harus berupa array atau JSON valid.',
117  'spec_schema.*.nama.required_with' => 'Nama parameter spesifikasi wajib diisi.',
118  'spec_schema.*.tipe.required_with' => 'Tipe parameter spesifikasi wajib diisi.',
```

### app/Http/Requests/UpdateCompanyProfileRequest.php

```text
21  'nama' => ['required', 'string', 'max:255'],
22  'tipe' => ['required', Rule::in([Company::TYPE_SELLER, Company::TYPE_BUYER, Company::TYPE_BOTH])],
23  'nib' => [
29  'alamat' => ['required', 'string', 'max:255'],
30  'kontak' => ['required', 'string', 'max:45'],
31  'lat' => ['nullable', 'numeric', 'between:-90,90'],
32  'lng' => ['nullable', 'numeric', 'between:-180,180'],
33  'tos_accepted' => ['accepted'],
40  'nib.unique' => 'Nomor Induk Berusaha (NIB) tersebut sudah terdaftar pada perusahaan lain.',
41  'tos_accepted.accepted' => 'Anda wajib menyetujui Syarat & Ketentuan SymbioNusa.',
```

### app/Http/Requests/UpdateListingRequest.php

```text
29  'judul' => ['required', 'string', 'max:255'],
30  'categories_id_categories' => ['required', 'integer', 'exists:categories,id_categories'],
31  'volume_kg' => ['required', 'numeric', 'min:0.01'],
32  'stok_kg' => ['required', 'numeric', 'min:0', 'lte:volume_kg'],
33  'harga_per_kg' => ['required', 'numeric', 'min:0'],
34  'biaya_buang_per_kg' => ['nullable', 'numeric', 'min:0'],
35  'metode_buang_sebelumnya' => ['nullable', 'string', 'max:100'],
36  'lokasi' => ['required', 'string', 'max:255'],
37  'status' => ['required', 'in:DRAF,PUBLISHED,DIARSIPKAN'],
38  'spesifikasi' => ['nullable', 'array'],
39  'surat_non_b3' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
40  'foto_sampel' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
41  'tanggal_pengambilan_sampel' => ['nullable', 'date'],
42  'sertifikat_lab' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
52  'judul.required' => 'Judul listing wajib diisi.',
53  'categories_id_categories.required' => 'Kategori material wajib dipilih.',
54  'categories_id_categories.exists' => 'Kategori material yang dipilih tidak valid.',
55  'volume_kg.required' => 'Volume material wajib diisi.',
56  'stok_kg.required' => 'Stok material wajib diisi.',
57  'stok_kg.lte' => 'Stok tersedia tidak boleh melebihi volume total.',
58  'harga_per_kg.required' => 'Harga per kg wajib diisi.',
59  'lokasi.required' => 'Lokasi asal material wajib diisi.',
60  'status.required' => 'Status listing wajib dipilih.',
```

### app/Http/Requests/VerifyDocumentRequest.php

```text
34  'status' => [
39  'checklist' => ['nullable', 'array'],
40  'checklist.*' => ['nullable', 'boolean'],
41  'alasan' => [
58  'status.required' => 'Keputusan verifikasi wajib ditentukan.',
59  'status.in' => 'Keputusan verifikasi harus berupa Setuju atau Tolak.',
60  'alasan.required_if' => 'Catatan penolakan wajib diisi jika verifikasi ditolak.',
61  'alasan.max' => 'Catatan penolakan tidak boleh melebihi 512 karakter.',
```

### app/Http/Requests/VerifyPaymentRequest.php

```text
29  'status' => ['required', 'in:VALID,DITOLAK'],
30  'alasan_tolak' => ['required_if:status,DITOLAK', 'nullable', 'string', 'max:512'],
40  'status.required' => 'Status verifikasi pembayaran wajib dipilih.',
41  'status.in' => 'Status verifikasi pembayaran hanya boleh VALID atau DITOLAK.',
42  'alasan_tolak.required_if' => 'Alasan penolakan wajib diisi jika pembayaran ditolak.',
43  'alasan_tolak.max' => 'Alasan penolakan tidak boleh lebih dari 512 karakter.',
```

### app/Http/Requests/VoidInvoiceRequest.php

```text
21  'alasan' => ['required', 'string', 'max:500'],
29  'alasan.required' => 'Alasan void wajib diisi.',
30  'alasan.string' => 'Alasan void harus berupa teks.',
31  'alasan.max' => 'Alasan void maksimal 500 karakter.',
```
## Elemen form

### resources/views/admin/companies/index.blade.php

```text
56  <x-ui.button href="{{ route('admin.companies.show', $item) }}" variant="secondary" size="lg"
89  <x-ui.button href="{{ route('admin.companies.show', $item) }}" variant="secondary"
```

### resources/views/admin/companies/show.blade.php

```text
29  <x-ui.button href="{{ route('admin.companies.index') }}" variant="secondary">
101  <x-ui.button href="{{ asset('storage/'.$doc->file_url) }}" target="_blank" variant="secondary"
123  <x-ui.button type="submit" :disabled="$approveBlocked" :aria-describedby="$approveBlocked ? 'approve-blocked' : null">
137  <x-ui.textarea id="alasan_penolakan" name="alasan_penolakan" rows="2" required
140  <x-ui.button type="submit" variant="danger">Tolak</x-ui.button>
```

### resources/views/admin/inspections/create.blade.php

```text
38  <input type="hidden" name="is_override" :value="isOverride ? '1' : '0'">
103  <input
120  <input
141  <x-ui.input
183  <input
254  <x-ui.input
277  <x-ui.button
284  <x-ui.button
```

### resources/views/admin/inspections/index.blade.php

```text
79  <x-ui.button
116  <x-ui.button
122  <x-ui.button
128  <x-ui.button
134  <x-ui.button
140  <x-ui.button
188  <x-ui.button
202  <x-ui.button variant="danger" type="submit">
```

### resources/views/admin/inspections/show.blade.php

```text
115  <x-ui.button
133  <x-ui.input id="alasan_batal" name="alasan_batal" placeholder="Tulis alasan jika dibatalkan..." />
136  <x-ui.button
```

### resources/views/admin/listings/index.blade.php

```text
28  <x-ui.input id="filter-q" name="q" placeholder="Contoh: Cacahan PP, Bandung..." :value="request('q')" />
32  <x-ui.select id="filter-kategori" name="kategori">
41  <x-ui.select id="filter-status" name="status">
49  <x-ui.button type="submit" variant="secondary" class="flex-1">Terapkan Filter</x-ui.button>
51  <x-ui.button href="{{ route('admin.listings.index') }}" variant="secondary">Reset</x-ui.button>
85  <x-ui.button href="{{ route('catalog.show', $listing) }}" variant="text">Lihat</x-ui.button>
90  <x-ui.button type="submit" variant="text-danger">Turunkan</x-ui.button>
```

### resources/views/admin/reviews/index.blade.php

```text
26  <x-ui.select id="rating" name="rating">
34  <x-ui.input id="mulai" name="mulai" type="date" :value="$filters['mulai'] ?? ''" />
37  <x-ui.input id="akhir" name="akhir" type="date" :value="$filters['akhir'] ?? ''" />
40  <x-ui.button type="submit">Terapkan</x-ui.button>
41  <x-ui.button variant="secondary" :href="route('admin.reviews.index')">Reset</x-ui.button>
82  <x-ui.button variant="text-danger" @click="$refs.confirmation.showModal()">Hapus</x-ui.button>
92  <x-ui.textarea :id="'alasan-'.$review->getKey()" name="alasan" maxlength="512" required autofocus />
95  <x-ui.button variant="secondary" @click="$refs.confirmation.close()">Batal</x-ui.button>
96  <x-ui.button type="submit" variant="danger">Hapus ulasan</x-ui.button>
```

### resources/views/auth/forgot-password.blade.php

```text
20  <x-ui.button variant="secondary" size="xl" :href="route('password.request')" class="mt-7 w-full">Kirim ulang tautan</x-ui.button>
33  <x-ui.input type="email" id="email" name="email" icon="mail" :value="old('email')" required autofocus
38  <x-ui.button type="submit" size="xl" class="w-full">Kirim tautan</x-ui.button>
```

### resources/views/auth/login.blade.php

```text
31  <x-ui.input type="email" id="email" name="email" icon="mail" :value="old('email')" required
44  <x-ui.password-input id="password" name="password" required autocomplete="current-password"
49  <x-ui.button type="submit" size="xl" class="w-full">Masuk</x-ui.button>
63  <button type="submit"
```

### resources/views/auth/reset-password.blade.php

```text
23  <input type="hidden" name="token" value="{{ $token }}">
26  <input type="hidden" name="email" value="{{ old('email', $email) }}">
29  <x-ui.input type="email" id="email" name="email" icon="mail" :value="old('email', $email)" required autocomplete="username"
35  <x-ui.password-input id="password" name="password" required :autofocus="! $mismatch" autocomplete="new-password"
41  <x-ui.password-input id="password_confirmation" name="password_confirmation" required autocomplete="new-password"
46  <x-ui.button type="submit" size="xl" class="w-full">Simpan kata sandi</x-ui.button>
```

### resources/views/catalog/index.blade.php

```text
24  <x-ui.input
33  <x-ui.select id="filter-kategori" name="kategori">
43  <x-ui.button type="submit" variant="secondary" class="flex-1">
47  <x-ui.button href="{{ route('catalog.index') }}" variant="secondary">
101  <x-ui.button href="{{ route('catalog.show', $listing) }}" variant="secondary" size="sm">
```

### resources/views/catalog/show.blade.php

```text
25  <x-ui.button href="{{ route('catalog.index') }}" variant="secondary">
29  <x-ui.button href="{{ route('rfq.create', ['listing' => $listing->id_listings]) }}" variant="primary">
```

### resources/views/categories/create.blade.php

```text
24  <x-ui.button variant="secondary" href="{{ route('admin.categories.index') }}">Batal</x-ui.button>
25  <x-ui.button type="submit">Simpan Kategori</x-ui.button>
```

### resources/views/categories/edit.blade.php

```text
19  <x-ui.button variant="secondary" href="{{ route('admin.categories.show', $category) }}">Lihat Detail</x-ui.button>
34  <x-ui.button variant="secondary" href="{{ route('admin.categories.show', $category) }}">Batal</x-ui.button>
35  <x-ui.button type="submit">Simpan Perubahan</x-ui.button>
```

### resources/views/categories/index.blade.php

```text
21  <x-ui.button href="{{ route('admin.categories.create') }}">
39  <x-ui.input id="search-input" name="q" type="search" :value="request('q')" placeholder="Cari nama kategori…" />
43  <x-ui.select id="status-filter" name="status">
51  <x-ui.select id="risiko-filter" name="tingkat_risiko">
59  <x-ui.button type="submit" variant="secondary">Terapkan</x-ui.button>
61  <x-ui.button variant="text" href="{{ route('admin.categories.index') }}" class="h-10 px-2">Reset</x-ui.button>
114  <x-ui.button variant="text" href="{{ route('admin.categories.edit', $cat) }}" class="min-h-10" aria-label="Edit {{ $cat->nama }}">Edit</x-ui.button>
119  <x-ui.button type="submit" variant="text-danger" class="min-h-10" aria-label="Arsipkan {{ $cat->nama }}">Arsipkan</x-ui.button>
124  <x-ui.button type="submit" variant="text" class="min-h-10" aria-label="Aktifkan kembali {{ $cat->nama }}">Aktifkan</x-ui.button>
196  <x-ui.button variant="text" href="{{ route('admin.categories.show', $cat) }}" aria-label="Lihat {{ $cat->nama }}">Lihat</x-ui.button>
197  <x-ui.button variant="text" href="{{ route('admin.categories.edit', $cat) }}" aria-label="Edit {{ $cat->nama }}">Edit</x-ui.button>
202  <x-ui.button type="submit" variant="text-danger" aria-label="Arsipkan {{ $cat->nama }}">Arsipkan</x-ui.button>
207  <x-ui.button type="submit" variant="text" aria-label="Aktifkan kembali {{ $cat->nama }}">Aktifkan</x-ui.button>
227  <x-ui.button variant="secondary" href="{{ route('admin.categories.index') }}">Tampilkan semua</x-ui.button>
233  <x-ui.button href="{{ route('admin.categories.create') }}">Tambah Kategori</x-ui.button>
```

### resources/views/categories/partials/form.blade.php

```text
21  <x-ui.input id="nama" name="nama" :value="$value('nama')" required maxlength="100"
27  <x-ui.select id="categories_id_categories" name="categories_id_categories" aria-describedby="categories_id_categories-helper">
40  <x-ui.select id="status" name="status" aria-describedby="status-helper">
54  <x-ui.input id="toleransi_susut_persen" name="toleransi_susut_persen" type="number" class="pr-10 tabular-nums"
64  <x-ui.input id="kadar_air_maks_persen" name="kadar_air_maks_persen" type="number" class="pr-10 tabular-nums"
74  <x-ui.input id="toleransi_kadar_air_poin" name="toleransi_kadar_air_poin" type="number" class="pr-12 tabular-nums"
87  <x-ui.select id="tingkat_risiko" name="tingkat_risiko" required aria-describedby="tingkat_risiko-helper">
95  <input type="checkbox" id="wajib_sertifikat_lab" name="wajib_sertifikat_lab" value="1"
104  <input type="checkbox" id="is_b3_prohibited" name="is_b3_prohibited" value="1"
117  <x-ui.button variant="secondary" id="btn-add-param">
136  <x-ui.input id="param-nama-__N__" class="param-nama" placeholder="Mis. Kebersihan" />
139  <x-ui.select id="param-tipe-__N__" class="param-tipe">
147  <x-ui.input id="param-satuan-__N__" class="param-satuan" placeholder="Mis. %" />
151  <input type="checkbox" class="param-wajib size-4 shrink-0 rounded-sm accent-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring">
156  <x-ui.button variant="text-danger" class="btn-remove-param">Hapus</x-ui.button>
167  <x-ui.textarea id="spec_schema_json" name="spec_schema_json" rows="6" class="font-mono text-body-sm"
```

### resources/views/categories/show.blade.php

```text
46  <x-ui.button variant="secondary" href="{{ route('admin.categories.index') }}">Kembali</x-ui.button>
47  <x-ui.button href="{{ route('admin.categories.edit', $category) }}">Edit Kategori</x-ui.button>
178  <x-ui.button type="submit" variant="danger">Arsipkan</x-ui.button>
199  <x-ui.button type="submit" variant="secondary">Aktifkan Kembali</x-ui.button>
```

### resources/views/companies/edit.blade.php

```text
36  <input type="hidden" name="role" value="{{ $nextRole }}">
37  <x-ui.button type="submit" variant="secondary">
58  <x-ui.input id="nama" name="nama" :value="old('nama', $company->nama ?? '')" required />
62  <x-ui.input id="nib" name="nib" :value="old('nib', $company->nib ?? '')" required class="tabular-nums" />
66  <x-ui.select id="tipe" name="tipe" required class="h-11">
74  <x-ui.input id="kontak" name="kontak" type="tel" :value="old('kontak', $company->kontak ?? '')" required />
78  <x-ui.input id="alamat" name="alamat" :value="old('alamat', $company->alamat ?? '')" required />
82  <x-ui.input id="lat" name="lat" :value="old('lat', $company->lat ?? '')" placeholder="-6.917464" class="tabular-nums" />
86  <x-ui.input id="lng" name="lng" :value="old('lng', $company->lng ?? '')" placeholder="107.619123" class="tabular-nums" />
92  <input type="checkbox" name="tos_accepted" value="1" @checked(old('tos_accepted', (bool) ($company?->tos_disetujui_pada)))
105  <x-ui.button type="submit">Simpan Profil Perusahaan</x-ui.button>
133  <x-ui.select id="jenis" name="jenis" required class="h-11">
141  <x-ui.input id="berlaku_sampai" name="berlaku_sampai" type="date" class="tabular-nums" />
145  <input type="file" id="dokumen" name="dokumen" accept=".pdf,.jpg,.jpeg,.png" required
157  <x-ui.button type="submit" variant="secondary">
177  <x-ui.button variant="text" href="{{ asset('storage/'.$doc->file_url) }}" target="_blank" class="min-h-11"
182  <x-ui.button type="submit" variant="text-danger" class="min-h-11"
208  <x-ui.button variant="text" href="{{ asset('storage/'.$doc->file_url) }}" target="_blank" class="min-h-10"
213  <x-ui.button type="submit" variant="text-danger" class="min-h-10"
```

### resources/views/components/app/kaca.blade.php

```text
33  <button type="button" class="kaca-still-toggle glass" @click="toggleStill()" x-bind:aria-pressed="still.toString()"
```

### resources/views/components/app/sidebar.blade.php

```text
158  <button type="button" @click="open = ! open" :aria-expanded="open.toString()" :aria-controls="$id('segera-hadir')"
186  <input type="hidden" name="role" value="{{ $nextRole }}">
187  <button type="submit" class="flex h-9 w-full items-center gap-2 rounded-sm px-2.5 text-label-md text-on-secondary hover:bg-secondary-hover {{ $ring }}">
195  <button type="submit" class="flex h-9 w-full items-center gap-2 rounded-sm bg-on-secondary/10 px-2.5 text-label-md text-on-secondary hover:bg-secondary-hover {{ $ring }}">
```

### resources/views/components/dash/todo-list.blade.php

```text
37  <x-ui.button :href="$item['url']" :variant="$primaryUsed ? 'secondary' : 'primary'" class="h-9!">{{ $item['action'] }}</x-ui.button>
```

### resources/views/components/ui/button.blade.php

```text
6  Dengan atribut href, dirender sebagai <a>; tanpa href sebagai <button>.
35  <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
```

### resources/views/components/ui/field.blade.php

```text
7  <x-ui.input id="nama" name="nama" :value="old('nama')" />
```

### resources/views/components/ui/input.blade.php

```text
23  <input type="{{ $type }}" @if ($name) name="{{ $name }}" @endif @if ($invalid) aria-invalid="true" @endif
27  <input type="{{ $type }}" @if ($name) name="{{ $name }}" @endif @if ($invalid) aria-invalid="true" @endif
```

### resources/views/components/ui/page-header.blade.php

```text
7  <x-slot:actions><x-ui.button>Daftarkan Inspector</x-ui.button></x-slot:actions>
```

### resources/views/components/ui/password-input.blade.php

```text
3  Atribut lain diteruskan ke <input>. Contoh:
4  <x-ui.password-input id="password" name="password" autocomplete="current-password" required />
14  <input :type="show ? 'text' : 'password'" type="password" @if ($name) name="{{ $name }}" @endif
21  <button type="button" @click="show = ! show"
```

### resources/views/components/ui/select.blade.php

```text
10  <select @if ($name) name="{{ $name }}" @endif
```

### resources/views/components/ui/textarea.blade.php

```text
10  <textarea @if ($name) name="{{ $name }}" @endif rows="{{ $rows }}"
```

### resources/views/demand/buyer/create.blade.php

```text
31  <x-ui.select id="categories_id_categories" name="categories_id_categories" required onchange="renderSpecs(this.value)">
58  <x-ui.input
72  <x-ui.select id="frekuensi" name="frekuensi" required>
83  <x-ui.input
96  <x-ui.input
109  <x-ui.button href="{{ route('buyer.demands.index') }}" variant="text" size="md">
112  <x-ui.button type="submit" name="action" value="draft" variant="secondary" size="md">
115  <x-ui.button type="submit" name="action" value="publish" variant="primary" size="md">
```

### resources/views/demand/buyer/edit.blade.php

```text
32  <x-ui.select id="categories_id_categories" name="categories_id_categories" required onchange="renderSpecs(this.value)">
59  <x-ui.input
75  <x-ui.select id="frekuensi" name="frekuensi" required>
86  <x-ui.input
98  <x-ui.input
111  <x-ui.button href="{{ route('buyer.demands.index') }}" variant="text" size="md">
118  <x-ui.button type="submit" name="action" value="draft" variant="secondary" size="md">
121  <x-ui.button type="submit" name="action" value="publish" variant="primary" size="md">
125  <x-ui.button type="submit" name="action" value="publish" variant="primary" size="md">
```

### resources/views/demand/buyer/index.blade.php

```text
16  <x-ui.button href="{{ route('buyer.demands.create') }}">
37  <x-ui.select id="filter-category" name="category">
48  <x-ui.select id="filter-status" name="status">
57  <x-ui.button type="submit" variant="secondary" size="md" class="w-full">
61  <x-ui.button href="{{ route('buyer.demands.index') }}" variant="text" size="md">
93  <x-ui.button href="{{ route('buyer.demands.edit', $demand) }}" variant="secondary" size="lg">Ubah</x-ui.button>
98  <x-ui.button type="submit" variant="text-danger" class="min-h-11 px-1">Hapus</x-ui.button>
104  <x-ui.button type="submit" variant="text" class="min-h-11 px-1">Tutup</x-ui.button>
164  <x-ui.button href="{{ route('buyer.demands.edit', $demand) }}" variant="secondary">
170  <x-ui.button type="submit" variant="text-danger" class="min-h-10 px-1">
175  <x-ui.button href="{{ route('buyer.demands.edit', $demand) }}" variant="secondary">
181  <x-ui.button type="submit" variant="text" class="min-h-10 px-1">
```

### resources/views/demand/seller/index.blade.php

```text
23  <x-ui.select id="filter-category" name="category">
34  <x-ui.input
43  <x-ui.input
53  <x-ui.input
62  <x-ui.button type="submit" variant="secondary" size="md" class="w-full">
66  <x-ui.button href="{{ route('seller.demands.index') }}" variant="text" size="md">
148  <x-ui.button href="{{ route('seller.demands.show', $demand) }}" variant="text" class="min-h-10">
151  <x-ui.button href="{{ route('rfq.index') }}" variant="secondary">
```

### resources/views/demand/seller/show.blade.php

```text
19  <x-ui.button href="{{ route('seller.demands.index') }}" variant="secondary">
118  <x-ui.button href="{{ route('seller.demands.index') }}" variant="secondary">
122  <x-ui.button href="{{ route('rfq.index') }}">
```

### resources/views/disputes/create.blade.php

```text
29  <x-ui.button variant="secondary" :href="route('disputes.index')" class="mt-4">Kembali ke Sengketa &amp; Klaim</x-ui.button>
49  <x-ui.select id="purchase_orders_id_purchase_order" name="purchase_orders_id_purchase_order" required>
60  <x-ui.select id="jenis" name="jenis" required>
68  <x-ui.textarea id="deskripsi" name="deskripsi" rows="4" maxlength="512" required>{{ old('deskripsi') }}</x-ui.textarea>
72  <input id="bukti" name="bukti" type="file" accept=".pdf,.jpg,.jpeg,.png"
77  <x-ui.button variant="text" :href="route('disputes.index')">Batal</x-ui.button>
78  <x-ui.button type="submit">
```

### resources/views/disputes/index.blade.php

```text
32  <x-ui.button :href="route('disputes.create')">
65  <x-ui.input id="q" name="q" icon="search" :value="$search" placeholder="Cari nomor tiket, PO, pelapor, atau uraian" />
69  <x-ui.select id="status" name="status">
76  <x-ui.button type="submit" variant="secondary">Terapkan</x-ui.button>
90  <x-ui.button variant="secondary" :href="route('disputes.create')" class="mt-4">Buat tiket sengketa</x-ui.button>
184  <x-ui.button variant="secondary" size="md" :href="route('disputes.evidence', $selected)" class="max-w-full min-w-0">
208  <x-ui.button variant="secondary" size="md" :href="route('disputes.response-evidence', [$selected, $resp['id']])" class="max-w-full min-w-0">
243  <x-ui.textarea id="tanggapan" name="tanggapan" rows="3" maxlength="1000" required>{{ old('tanggapan') }}</x-ui.textarea>
247  <input id="bukti_tanggapan" name="bukti" type="file" accept=".pdf,.jpg,.jpeg,.png"
252  <x-ui.button type="submit">
268  <x-ui.button type="submit" variant="danger">
291  <x-ui.select id="keputusan" name="keputusan" x-model="keputusan" required>
302  <x-ui.input id="nilai_penyesuaian_rp" name="nilai_penyesuaian_rp" type="number" step="0.01" min="0" inputmode="decimal"
309  <x-ui.textarea id="dasar_putusan" name="dasar_putusan" rows="4" maxlength="400" required>{{ old('dasar_putusan') }}</x-ui.textarea>
322  <x-ui.button type="submit" class="w-full">
353  <x-ui.button variant="secondary" class="w-full" :href="route('po.show', $po)">
357  <x-ui.button variant="text" class="w-full" :href="route('goods-receipts.show', $receipt)">
```

### resources/views/goods-receipts/form.blade.php

```text
76  <x-ui.button variant="secondary" :href="route('goods-receipts.index')" class="mt-4">Kembali ke Penerimaan Barang</x-ui.button>
158  <x-ui.select id="shipments_manifests_id_shipment_manifest" name="shipments_manifests_id_shipment_manifest" x-model="shipmentId" required>
187  <x-ui.input id="berat_diterima_kg" name="berat_diterima_kg" type="number" step="0.01" min="0" inputmode="decimal"
192  <x-ui.input id="berat_ditolak_kg" name="berat_ditolak_kg" type="number" step="0.01" min="0" inputmode="decimal"
221  <x-ui.input id="kadar_air_persen" name="kadar_air_persen" type="number" step="0.01" min="0" max="100" inputmode="decimal"
226  <x-ui.select id="kondisi" name="kondisi" required>
235  <x-ui.textarea id="catatan" name="catatan" rows="3" maxlength="255">{{ old('catatan', $receipt?->catatan) }}</x-ui.textarea>
243  <x-ui.button variant="text" :href="$isEdit ? route('goods-receipts.show', $receipt) : route('goods-receipts.index')">Batal</x-ui.button>
244  <x-ui.button type="submit" x-bind:disabled="overShipped || completedOutOfTolerance">
```

### resources/views/goods-receipts/index.blade.php

```text
25  <x-ui.button :href="route('goods-receipts.create')">
62  <x-ui.button variant="secondary" :href="route('goods-receipts.create', ['shipment' => $s->id_shipment_manifest])">Catat penerimaan</x-ui.button>
73  <x-ui.input id="q" name="q" icon="search" :value="$search" placeholder="Cari nomor penerimaan, manifes, PO, atau kondisi" />
77  <x-ui.select id="toleransi" name="toleransi">
84  <x-ui.button type="submit" variant="secondary">Terapkan</x-ui.button>
141  <x-ui.button variant="text" :href="route('goods-receipts.show', $gr)">Lihat</x-ui.button>
```

### resources/views/goods-receipts/show.blade.php

```text
126  <x-ui.button class="w-full" :href="route('goods-receipts.edit', $receipt)">
134  <x-ui.button variant="secondary" class="w-full" :href="route('shipments.show', $shipment)">
137  <x-ui.button variant="text" class="w-full" :href="route('po.show', $order)">
```

### resources/views/impact-factors/index.blade.php

```text
32  <x-ui.button :href="route('admin.impact-factors.create')" size="lg">Versi Baru</x-ui.button>
39  <x-ui.select id="impact-category" name="kategori" class="min-h-11 lg:min-h-10">
47  <x-ui.select id="impact-status" name="status" class="min-h-11 lg:min-h-10">
54  <x-ui.button type="submit" variant="secondary" class="min-h-11 lg:min-h-10">Terapkan</x-ui.button>
56  <x-ui.button :href="route('admin.impact-factors.index')" variant="text" class="min-h-11 px-3 lg:min-h-10">Reset filter</x-ui.button>
65  <x-ui.button :href="$factors->url(1)" variant="text" class="mt-2 min-h-11 px-2">Kembali ke halaman pertama</x-ui.button>
106  <x-ui.button variant="text" class="min-h-9 px-2" :href="route('admin.impact-factors.show', $factor)"
137  <x-ui.button variant="text" class="mb-2 min-h-11 px-2" :href="route('admin.impact-factors.show', $factor)"
```

### resources/views/impact-factors/show.blade.php

```text
84  <x-ui.button type="submit" size="lg">Aktifkan Versi v{{ $factor->versi }}</x-ui.button>
```

### resources/views/inspector/tasks/index.blade.php

```text
20  <x-ui.button
26  <x-ui.button
32  <x-ui.button
38  <x-ui.button
87  <x-ui.button
```

### resources/views/inspector/verifications/index.blade.php

```text
32  <x-ui.button
38  <x-ui.button
44  <x-ui.button
50  <x-ui.button
86  <x-ui.button
```

### resources/views/inspector/verifications/show.blade.php

```text
71  <button
81  <button
91  <button
126  <x-ui.button
165  <x-ui.button
204  <x-ui.button
283  <input
304  <x-ui.textarea
317  <x-ui.button
326  <x-ui.button
```

### resources/views/inspectors/create.blade.php

```text
25  <x-ui.button variant="secondary" href="{{ route('admin.inspectors.index') }}">Batal</x-ui.button>
26  <x-ui.button type="submit" :disabled="$candidates->isEmpty()">Simpan Inspector</x-ui.button>
```

### resources/views/inspectors/edit.blade.php

```text
27  <x-ui.button variant="secondary" href="{{ route('admin.inspectors.show', $inspector) }}">Batal</x-ui.button>
28  <x-ui.button type="submit">Simpan Perubahan</x-ui.button>
```

### resources/views/inspectors/index.blade.php

```text
23  <x-ui.button href="{{ route('admin.inspectors.create') }}">
42  <x-ui.input id="search-input" name="q" type="search" :value="request('q')" placeholder="Nama atau nomor sertifikat…" />
46  <x-ui.select id="keahlian-filter" name="keahlian">
55  <x-ui.select id="wilayah-filter" name="wilayah">
64  <x-ui.select id="status-filter" name="status">
73  <x-ui.button type="submit" variant="secondary">Terapkan</x-ui.button>
75  <x-ui.button variant="text" href="{{ route('admin.inspectors.index') }}" class="h-10 px-2">Reset</x-ui.button>
176  <x-ui.button variant="secondary" href="{{ route('admin.inspectors.index') }}">Tampilkan semua</x-ui.button>
182  <x-ui.button href="{{ route('admin.inspectors.create') }}">Daftarkan Inspector</x-ui.button>
```

### resources/views/inspectors/mine.blade.php

```text
69  <x-ui.button type="submit">Kirim Berkas</x-ui.button>
```

### resources/views/inspectors/partials/file-field.blade.php

```text
10  <input type="file" id="sertifikat" name="sertifikat" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
```

### resources/views/inspectors/partials/form.blade.php

```text
39  <x-ui.select id="id_user" name="id_user" required aria-describedby="id_user-helper">
72  <input type="checkbox" name="bidang_keahlian[]" value="{{ $cat->id_categories }}"
96  <x-ui.select id="wilayah_tugas" name="wilayah_tugas" required aria-describedby="wilayah_tugas-helper">
110  <x-ui.input id="no_sertifikat" name="no_sertifikat" :value="old('no_sertifikat', $inspector?->no_sertifikat)"
126  <x-ui.input id="berlaku_sampai" name="berlaku_sampai" type="date" class="tabular-nums"
```

### resources/views/inspectors/partials/row-actions.blade.php

```text
13  <x-ui.button variant="text" href="{{ route('admin.inspectors.show', $ins) }}" class="{{ $size }}" aria-label="Lihat {{ $nama }}">Lihat</x-ui.button>
16  <x-ui.button variant="text" href="{{ route('admin.inspectors.edit', $ins) }}" class="{{ $size }}" aria-label="Ubah {{ $nama }}">Ubah</x-ui.button>
20  <x-ui.button variant="text-danger" href="{{ route('admin.inspectors.show', $ins) }}#keluarkan" class="{{ $size }}" aria-label="Keluarkan {{ $nama }}">Keluarkan</x-ui.button>
22  <x-ui.button variant="text" href="{{ route('admin.inspectors.renew.form', $ins) }}" class="{{ $size }}" aria-label="Perpanjang sertifikat {{ $nama }}">Perpanjang</x-ui.button>
```

### resources/views/inspectors/renew.blade.php

```text
41  <x-ui.input id="no_sertifikat" name="no_sertifikat" class="tabular-nums" required maxlength="100"
47  <x-ui.input id="berlaku_sampai" name="berlaku_sampai" type="date" class="tabular-nums" required
62  <x-ui.button variant="secondary" href="{{ route('admin.inspectors.show', $inspector) }}">Batal</x-ui.button>
63  <x-ui.button type="submit">Simpan & Aktifkan</x-ui.button>
```

### resources/views/inspectors/show.blade.php

```text
42  <x-ui.button variant="secondary" href="{{ route('admin.inspectors.index') }}">Kembali</x-ui.button>
44  <x-ui.button variant="secondary" href="{{ route('admin.inspectors.edit', $inspector) }}">Ubah</x-ui.button>
46  <x-ui.button href="{{ route('admin.inspectors.renew.form', $inspector) }}">Perpanjang Sertifikat</x-ui.button>
107  <x-ui.textarea id="alasan" name="alasan" rows="3" required minlength="10" maxlength="500"
111  <x-ui.button type="submit" variant="danger">Keluarkan Inspector</x-ui.button>
```

### resources/views/invoices/buyer-index.blade.php

```text
20  <x-ui.button :href="route('buyer.invoices.index')" variant="secondary">Riwayat Pembayaran</x-ui.button>
66  <x-ui.button :href="route('invoices.show', $invoice)" variant="text" :aria-label="'Lihat invoice '.$invoice->nomor">Lihat</x-ui.button>
69  <x-ui.button :href="route('buyer.invoices.pay', $invoice)" variant="secondary">{{ $paymentAction }}</x-ui.button>
```

### resources/views/invoices/create.blade.php

```text
36  <x-ui.select id="invoice-po" name="purchase_orders_id_purchase_order" x-model="selected" required
78  <x-ui.button :href="route('seller.invoices.manage')" variant="secondary">Batal</x-ui.button>
79  <x-ui.button type="submit" ::disabled="!selected">Terbitkan Invoice</x-ui.button>
```

### resources/views/invoices/download-link.blade.php

```text
2  <x-ui.button :href="route('invoices.download', $invoice)" variant="secondary" size="lg">Unduh PDF</x-ui.button>
```

### resources/views/invoices/seller-actions.blade.php

```text
2  <x-ui.button :href="route('invoices.show', $invoice)" variant="text" class="min-h-11"
7  <x-ui.button variant="danger" size="lg" aria-haspopup="dialog"
```

### resources/views/invoices/seller-index.blade.php

```text
19  <x-ui.button :href="route('seller.invoices.index')" variant="secondary">Verifikasi Pembayaran</x-ui.button>
21  <x-ui.button :href="route('seller.invoices.create')">+ Terbitkan Invoice</x-ui.button>
48  <x-ui.input id="invoice-search" name="q" :value="$query" maxlength="100" placeholder="Nomor invoice / PO" />
51  <x-ui.select id="invoice-status" name="status">
59  <x-ui.select id="invoice-buyer" name="buyer">
67  <x-ui.input id="invoice-period" type="month" name="period" :value="$periodFilter" />
70  <x-ui.button type="submit" variant="secondary">Terapkan</x-ui.button>
71  <x-ui.button :href="route('seller.invoices.manage')" variant="text">Reset</x-ui.button>
174  <x-ui.textarea id="invoice-void-reason" name="alasan" maxlength="500" required />
177  <x-ui.button variant="secondary" size="lg" autofocus @click="$refs.voidDialog.close()">Batal</x-ui.button>
178  <x-ui.button variant="danger" size="lg" type="submit">Void Invoice</x-ui.button>
```

### resources/views/layouts/app.blade.php

```text
47  <button type="button" @click="navOpen = false" x-ref="closeNav"
57  <button type="button" @click="navOpen = true; $nextTick(() => $refs.closeNav.focus())"
```

### resources/views/livewire/dashboard-overview.blade.php

```text
22  <x-ui.button size="lg" :href="route('buyer.demands.create')">
```

### resources/views/livewire/dashboard/buyer.blade.php

```text
83  <button type="button" class="ms-btn {{ $focusRing }}" :data-state="msState(i)" @click="pickMs(i)" :aria-pressed="(ms === i).toString()">
95  <button type="button" class="ship-pick flex items-center gap-4 px-2 py-3 {{ $focusRing }}" @click="pick({{ $i }})" :aria-pressed="(sel === {{ $i }}).toString()">
```

### resources/views/livewire/dashboard/inspector.blade.php

```text
52  <button type="button" role="tab" data-tab="{{ $d['date'] }}" aria-controls="tl-panel" @click="pickDay('{{ $d['date'] }}')"
82  <button type="button" class="tl-card {{ $focusRing }}" @click="toggle(e.id)" :aria-expanded="(open === e.id).toString()">
152  <x-ui.button variant="secondary" :href="$c['url']" data-press>{{ in_array($c['tone'], ['warning', 'error'], true) ? 'Perbarui sertifikat' : 'Buka profil' }}</x-ui.button>
```

### resources/views/livewire/dashboard/kaca/header.blade.php

```text
9  <button type="button" @click="openPalette()" aria-haspopup="dialog"
44  <button type="button" @click="setPeriod('{{ $p }}')" :aria-pressed="(period === '{{ $p }}').toString()"
48  <button type="button" disabled aria-label="Unduh rekap" title="Unduh rekap belum tersedia"
```

### resources/views/livewire/dashboard/kaca/hourly.blade.php

```text
22  <button type="button" @click="view = '{{ $k }}'" :aria-pressed="(view === '{{ $k }}').toString()"
```

### resources/views/livewire/dashboard/kaca/overlays.blade.php

```text
18  <button type="button" @click="nav(-1)" :disabled="index <= 0" class="grid size-9 place-items-center rounded-[9px] hover:bg-white/10 disabled:opacity-35" aria-label="Keputusan sebelumnya (K)"><x-ui.icon name="ch
20  <button type="button" @click="nav(1)" :disabled="index >= queue.length - 1" class="grid size-9 place-items-center rounded-[9px] hover:bg-white/10 disabled:opacity-35" aria-label="Keputusan berikutnya (J)"><x-ui
22  <button type="button" @click="closeDrawer()" class="grid size-11 place-items-center rounded-full bg-[#fef9c3]/90 text-[#1e2a08]" aria-label="Tutup panel"><x-ui.icon name="x" class="size-4" /></button>
97  <button type="button" @click="fullOpen = false" class="grid size-11 place-items-center rounded-full hover:bg-primary-soft" aria-label="Tutup"><x-ui.icon name="x" class="size-5" /></button>
103  <button type="button" @click="fullOpen = false; review(n)" class="grid w-full grid-cols-[40px_minmax(0,1fr)_auto] items-center gap-3 py-3 text-left">
124  <input x-ref="paletteInput" x-model="q" @input="active = 0" placeholder="Coba: sengketa, verifikasi mitra, plastik" aria-label="Cari" class="h-14 min-w-0 flex-1 bg-transparent text-[16px] outline-none placehold
141  <button type="button" @mouseenter="active = n" @click="active = n; runRow()" class="flex w-full items-center gap-3 rounded-[12px] px-3 py-2.5 text-left text-[14px]"
```

### resources/views/livewire/dashboard/kaca/panels.blade.php

```text
104  <button type="button" @mouseenter="hover = {{ $a['i'] }}" @mouseleave="hover = null" @focus="hover = {{ $a['i'] }}" @blur="hover = null"
```

### resources/views/livewire/dashboard/kaca/queue.blade.php

```text
17  <button type="button" @click="fullOpen = true" class="flex h-10 items-center gap-1.5 rounded-[11px] border border-line-strong px-3 text-[13px] font-bold hover:bg-primary-soft">
25  <button type="button" @click="setFilter('{{ $key }}')" :aria-pressed="(filter === '{{ $key }}').toString()"
75  <button type="button" tabindex="-1" @click="review({{ $i }})" class="h-11 flex-1 rounded-[11px] border border-line-strong px-3 text-[13px] font-bold text-ink hover:bg-primary-soft sm:h-9 sm:flex-none sm:border-
```

### resources/views/livewire/dashboard/kaca/region.blade.php

```text
36  <button type="button" role="option" :aria-selected="(sel === '{{ $r['code'] }}').toString()" @click="sel = '{{ $r['code'] }}'"
```

### resources/views/livewire/dashboard/kaca/river-stage.blade.php

```text
19  <button type="button" @click="openOrder = openOrder === '{{ $o['code'] }}' ? null : '{{ $o['code'] }}'" :aria-expanded="(openOrder === '{{ $o['code'] }}').toString()"
```

### resources/views/livewire/dashboard/kaca/river.blade.php

```text
41  <button type="button" @click="select('{{ $s['key'] }}')" :aria-pressed="(selected === '{{ $s['key'] }}').toString()"
95  <button type="button" @click="select('{{ $r['stuck']['key'] }}')" class="flex h-10 items-center gap-1.5 rounded-[12px] bg-accent px-3.5 text-[14px] font-bold text-accent-ink">
103  <button type="button" @click="select('{{ $r['busiest']['key'] }}')" class="flex h-10 items-center gap-1.5 rounded-[12px] bg-accent px-3.5 text-[14px] font-bold text-accent-ink">
```

### resources/views/livewire/dashboard/partials/queue.blade.php

```text
33  <button type="button" role="tab" id="queue-tab-{{ $key }}" data-tab="{{ $key }}" aria-controls="queue-panel"
93  <x-ui.button :href="$item['url']" :variant="$item['id'] === $primaryId ? 'primary' : 'secondary'" data-press>
102  <button type="button" @click="toggle('{{ $g['key'] }}')" :aria-expanded="(!!expanded['{{ $g['key'] }}']).toString()"
```

### resources/views/livewire/dashboard/partials/running.blade.php

```text
20  <button type="button" @click="pickDay('{{ $d['date'] }}')" :aria-pressed="(day === '{{ $d['date'] }}').toString()"
71  <button type="button" @click="toggle()" :aria-expanded="open.toString()"
```

### resources/views/livewire/dashboard/partials/stage-chart.blade.php

```text
15  <button type="button" role="tab" data-tab="{{ $key }}" @click="setMode('{{ $key }}')" aria-controls="chart-bars"
33  <button type="button" data-bar class="bar-col {{ $focusRing }}" @click="pick({{ $i }})"
52  <button type="button" @click="reset()" class="inline-flex h-10 items-center rounded-sm text-label-md font-bold text-primary hover:underline underline-offset-4 {{ $focusRing }}">Tampilkan semua</button>
```

### resources/views/livewire/dashboard/seller.blade.php

```text
118  <x-ui.button variant="secondary" :href="route('seller.demands.index')" data-press>Buka Papan Kebutuhan</x-ui.button>
```

### resources/views/livewire/impact-factor-version-form.blade.php

```text
35  <x-ui.select id="categories_id_categories" name="categories_id_categories" class="min-h-11" required
44  <x-ui.input id="berlaku_dari" name="berlaku_dari" type="date" min="1000-01-01" max="9999-12-31"
57  <x-ui.input :id="$name" :name="$name" type="number" min="0" :max="$max" :step="$step" required
58  :value="is_scalar($parameters[$name] ?? null) ? $parameters[$name] : ''" wire:model="parameters.{{ $name }}"
67  <x-ui.button :href="route('admin.impact-factors.index')" variant="secondary" size="lg">Batal</x-ui.button>
68  <x-ui.button type="submit" size="lg" :disabled="$categories->isEmpty()" wire:loading.attr="disabled" wire:target="preview">Simpan sebagai Versi Baru</x-ui.button>
78  <x-ui.input :id="$name" type="number" :min="$min" :max="$max" step="0.01"
79  :value="is_scalar($sample[$name] ?? null) ? $sample[$name] : ''" wire:model="sample.{{ $name }}"
83  <x-ui.button variant="secondary" size="lg" class="w-full" wire:click="preview" wire:loading.attr="disabled" wire:target="preview">
```

### resources/views/payments/buyer/create.blade.php

```text
39  <x-ui.input
56  <x-ui.input
72  <x-ui.input
83  <x-ui.input
94  <x-ui.input
113  <input
129  <x-ui.button href="{{ route('buyer.invoices.index') }}" variant="secondary">
132  <x-ui.button type="submit" variant="primary">
```

### resources/views/payments/buyer/index.blade.php

```text
50  <x-ui.button href="{{ route('buyer.invoices.pay', $invoice) }}" variant="secondary" size="lg">{{ $payment ? 'Unggah Ulang' : 'Bayar Sekarang' }}</x-ui.button>
52  <x-ui.button href="{{ route('buyer.invoices.pay', $invoice) }}" variant="secondary" size="lg">Ganti Bukti</x-ui.button>
53  <x-ui.button href="{{ route('payments.proof', $payment) }}" variant="text" target="_blank" class="min-h-11">Lihat Bukti</x-ui.button>
55  <x-ui.button href="{{ route('payments.proof', $payment) }}" variant="text" target="_blank" class="min-h-11">Lihat Bukti</x-ui.button>
109  <x-ui.button href="{{ route('buyer.invoices.pay', $invoice) }}" variant="secondary">
114  <x-ui.button href="{{ route('buyer.invoices.pay', $invoice) }}" variant="secondary">
117  <x-ui.button href="{{ route('payments.proof', $payment) }}" variant="text" target="_blank" class="min-h-10">
123  <x-ui.button href="{{ route('payments.proof', $payment) }}" variant="text" target="_blank" class="min-h-10">
```

### resources/views/payments/seller/index.blade.php

```text
59  <x-ui.button href="{{ route('seller.payments.verify', $payment) }}" variant="secondary" size="lg">Verifikasi</x-ui.button>
61  <x-ui.button href="{{ route('payments.proof', $payment) }}" variant="text" target="_blank" class="min-h-11">Lihat Bukti</x-ui.button>
114  <x-ui.button href="{{ route('seller.payments.verify', $payment) }}" variant="secondary">
118  <x-ui.button href="{{ route('payments.proof', $payment) }}" variant="text" target="_blank" class="min-h-10">
```

### resources/views/payments/seller/verify.blade.php

```text
63  <x-ui.button href="{{ route('payments.proof', $payment) }}" variant="secondary" target="_blank">
142  <input type="hidden" name="status" value="VALID" />
148  <x-ui.button type="submit" variant="primary" class="w-full justify-center">
163  <input type="hidden" name="status" value="DITOLAK" />
167  <x-ui.textarea
177  <x-ui.button type="submit" variant="danger" class="w-full justify-center">
184  <x-ui.button href="{{ route('seller.invoices.index') }}" variant="text" class="min-h-10 w-full">
```

### resources/views/po/_index-actions.blade.php

```text
2  <x-ui.button href="{{ route('po.show', $order) }}" variant="secondary" class="min-h-11 min-w-11 lg:min-h-0 lg:min-w-0">
9  <x-ui.button type="submit" variant="text-danger" class="min-h-11 min-w-11 px-2 lg:min-h-9 lg:min-w-0 lg:px-0">
16  <x-ui.button type="submit" variant="text-danger" class="min-h-11 min-w-11 px-2 lg:min-h-9 lg:min-w-0 lg:px-0">
```

### resources/views/po/create.blade.php

```text
16  <x-ui.button href="{{ route('po.index') }}" variant="secondary">
41  <x-ui.button href="{{ route('rfq.index') }}" variant="primary">
97  <x-ui.select id="rfq_contracts_id_rfq_contract" name="rfq_contracts_id_rfq_contract" x-model="selectedId" required>
178  <x-ui.input id="jarak_km" name="jarak_km" type="number" step="0.1" min="0" :value="old('jarak_km')" placeholder="Contoh: 25.5" />
187  <button type="submit" name="action" value="draft"
191  <button type="submit" name="action" value="send"
```

### resources/views/po/index.blade.php

```text
18  <x-ui.button href="{{ route('po.create') }}" variant="primary">
46  <x-ui.input id="q" name="q" :value="request('q')" placeholder="Cari No. PO (mis. PO-0001) atau material..." />
51  <x-ui.select id="status" name="status">
62  <x-ui.button type="submit" variant="primary" class="w-full justify-center">
66  <x-ui.button href="{{ route('po.index') }}" variant="secondary">Reset</x-ui.button>
```

### resources/views/po/show.blade.php

```text
51  <x-ui.button :href="route('reviews.create', $po)" variant="secondary">Ulasan</x-ui.button>
54  <x-ui.button :href="route('invoices.show', $po->invoice)">
58  <x-ui.button :href="route('seller.invoices.create', ['po' => $po->id_purchase_order])">
62  <x-ui.button href="{{ route('po.index') }}" variant="secondary">
344  <x-ui.button type="submit" variant="primary" class="w-full justify-center" :disabled="!$stokCukup" x-bind:disabled="confirming || {{ !$stokCukup ? 'true' : 'false' }}">
352  <button type="button" @click="openReject = !openReject" class="text-body-sm text-error hover:underline font-medium w-full text-center">
360  <x-ui.textarea id="alasan_penolakan" name="alasan_penolakan" rows="3" placeholder="Sebutkan alasan penolakan (wajib)..." required />
363  <button type="submit" class="w-full rounded-md border border-error bg-error/10 px-4 py-2 text-label-md font-semibold text-error hover:bg-error hover:text-white transition-colors">
385  <x-ui.button type="submit" variant="primary" class="w-full justify-center">
394  <x-ui.button type="submit" variant="danger" class="w-full justify-center">
404  <button type="button" @click="openCancel = !openCancel" class="text-body-sm text-error hover:underline font-medium w-full text-center">
417  <x-ui.textarea id="alasan" name="alasan" rows="2" placeholder="Alasan pembatalan..." />
420  <button type="submit" class="w-full rounded-md border border-outline bg-surface-container px-4 py-2 text-label-md font-semibold text-on-surface hover:bg-error hover:text-white transition-colors" onclick="return
```

### resources/views/reviews/index.blade.php

```text
26  <x-ui.button :href="route('reviews.create', $order)" variant="secondary">Buka ulasan</x-ui.button>
```

### resources/views/reviews/show.blade.php

```text
56  <input class="peer sr-only" type="radio" name="{{ $field }}" value="{{ $rating }}"
77  <x-ui.textarea id="komentar" name="komentar" maxlength="512" :aria-describedby="$errors->has('komentar') ? 'komentar-error' : 'komentar-helper'">{{ is_string($comment) ? $comment : '' }}</x-ui.textarea>
81  <x-ui.button :href="route('reviews.index')" variant="secondary">Batal</x-ui.button>
82  <x-ui.button type="submit">{{ $review ? 'Simpan Perubahan' : 'Kirim Ulasan' }}</x-ui.button>
```

### resources/views/rfq/create.blade.php

```text
26  <x-ui.select id="listings_id_listings" name="listings_id_listings" onchange="window.location.href = '{{ route('rfq.create') }}?listing_id=' + this.value">
43  <x-ui.input id="volume_kg" name="volume_kg" type="number" step="0.01" min="1" :value="old('volume_kg')" placeholder="Contoh: 1500" required />
49  <x-ui.input id="harga_per_kg" name="harga_per_kg" type="number" step="0.01" min="1" :value="old('harga_per_kg')" placeholder="Contoh: 3500" required />
56  <x-ui.select id="tenggat_hari" name="tenggat_hari">
68  <x-ui.textarea id="catatan" name="catatan" rows="3" placeholder="Tambahkan catatan untuk penjual...">{{ old('catatan') }}</x-ui.textarea>
74  <x-ui.button href="{{ route('rfq.index') }}" variant="secondary">
77  <x-ui.button type="submit" variant="primary">
```

### resources/views/rfq/index.blade.php

```text
15  <x-ui.button href="{{ route('rfq.create') }}">
37  <x-ui.input id="q" name="q" :value="request('q')" placeholder="Cari No. RFQ atau material..." />
42  <x-ui.select id="status" name="status">
54  <x-ui.select id="kategori" name="kategori">
65  <x-ui.button type="submit" variant="secondary">Saring</x-ui.button>
67  <x-ui.button href="{{ route('rfq.index') }}" variant="text" class="h-10 px-2">Reset</x-ui.button>
105  <x-ui.button href="{{ route('rfq.show', $rfq) }}" variant="secondary" size="lg">Lihat</x-ui.button>
167  <x-ui.button href="{{ route('rfq.show', $rfq) }}" variant="secondary" size="sm">
172  <x-ui.button href="{{ route('po.create', ['rfq_id' => $rfq->id_rfq_contract]) }}" variant="primary" size="sm">
176  <x-ui.button href="{{ route('po.show', $rfq->purchaseOrder) }}" variant="secondary" size="sm">
```

### resources/views/rfq/show.blade.php

```text
42  <x-ui.button href="{{ route('rfq.index') }}" variant="secondary">
69  <x-ui.button href="{{ route('po.show', $rfq->purchaseOrder) }}">Lihat PO</x-ui.button>
71  <x-ui.button href="{{ route('po.create', ['rfq_id' => $rfq->id_rfq_contract]) }}">Buat Purchase Order</x-ui.button>
201  <x-ui.button type="submit" variant="primary" class="w-full justify-center">
218  <x-ui.input id="counter_volume" name="volume_kg" type="number" step="0.01" min="1" :value="old('volume_kg', $latestOffer?->volume_kg)" required />
223  <x-ui.input id="counter_harga" name="harga_per_kg" type="number" step="0.01" min="1" :value="old('harga_per_kg', $latestOffer?->harga_per_kg)" required />
228  <x-ui.textarea id="counter_catatan" name="catatan" rows="2" placeholder="Alasan penyesuaian harga/volume...">{{ old('catatan') }}</x-ui.textarea>
231  <x-ui.button type="submit" variant="secondary" class="w-full justify-center">
247  <x-ui.input id="alasan_penolakan" name="alasan_penolakan" placeholder="Mengapa tawaran ditolak?" required />
249  <x-ui.button type="submit" variant="danger" class="w-full justify-center">
264  <x-ui.button type="submit" variant="danger" class="w-full justify-center" onclick="return confirm('Apakah Anda yakin ingin menarik pengajuan RFQ ini?')">
```

### resources/views/seller/listings/create.blade.php

```text
63  <x-ui.input
76  <x-ui.select
131  <input
147  <x-ui.input
156  <x-ui.input
179  <x-ui.input
194  <x-ui.input
209  <x-ui.input
222  <x-ui.input
234  <x-ui.input
257  <input
274  <input
286  <x-ui.input
299  <input
315  <x-ui.button href="{{ route('seller.listings.index') }}" variant="secondary">
319  <x-ui.button
328  <x-ui.button
```

### resources/views/seller/listings/edit.blade.php

```text
64  <x-ui.input
76  <x-ui.select
108  <x-ui.input
122  <x-ui.input
136  <x-ui.input
150  <x-ui.input
162  <x-ui.input
173  <x-ui.input
220  <input
234  <input
246  <x-ui.input
259  <input
272  <x-ui.button href="{{ route('seller.listings.index') }}" variant="secondary">
276  <x-ui.button
284  <x-ui.button
```

### resources/views/seller/listings/index.blade.php

```text
19  <x-ui.button href="{{ route('seller.listings.create') }}" variant="primary">
36  <x-ui.input
45  <x-ui.select id="filter-kategori" name="kategori">
56  <x-ui.select id="filter-status" name="status">
64  <x-ui.button type="submit" variant="secondary" class="flex-1">
68  <x-ui.button href="{{ route('seller.listings.index') }}" variant="secondary">
144  <x-ui.button href="{{ route('seller.listings.show', $listing) }}" variant="text">
148  <x-ui.button href="{{ route('seller.listings.edit', $listing) }}" variant="text">
153  <x-ui.button type="submit" variant="text-danger">
```

### resources/views/seller/listings/show.blade.php

```text
27  <x-ui.button href="{{ route('seller.listings.index') }}" variant="secondary">
31  <x-ui.button href="{{ route('seller.listings.edit', $listing) }}" variant="secondary">
```

### resources/views/shipments/form.blade.php

```text
49  <x-ui.button variant="secondary" :href="route('po.index')" class="mt-4">Lihat Purchase Order</x-ui.button>
92  <x-ui.select id="purchase_orders_id_purchase_order" name="purchase_orders_id_purchase_order" x-model="orderId" required>
104  <x-ui.input id="armada" name="armada" :value="old('armada', $shipment?->armada)" maxlength="100" required />
107  <x-ui.input id="plat" name="plat" :value="old('plat', $shipment?->plat)" maxlength="20" autocapitalize="characters" required />
110  <x-ui.input id="sopir" name="sopir" :value="old('sopir', $shipment?->sopir)" maxlength="100" autocomplete="off" required />
113  <x-ui.input id="jadwal" name="jadwal" type="datetime-local" :value="old('jadwal', $shipment?->jadwal?->format('Y-m-d\TH:i'))" required />
118  <x-ui.input id="rute" name="rute" :value="old('rute', $shipment?->rute)" maxlength="255" required />
125  <x-ui.input id="berat_dikirim_kg" name="berat_dikirim_kg" type="number" step="0.01" min="0.01" inputmode="decimal"
136  <x-ui.textarea id="alasan_berat" name="alasan_berat" rows="2" maxlength="500">{{ old('alasan_berat') }}</x-ui.textarea>
145  <input type="file" id="dokumen" name="dokumen[]" multiple accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
158  <x-ui.button variant="text" :href="$isEdit ? route('shipments.show', $shipment) : route('shipments.index')">Batal</x-ui.button>
159  <x-ui.button type="submit" variant="secondary" name="aksi" value="draf">Simpan draf</x-ui.button>
160  <x-ui.button type="submit" name="aksi" value="terbitkan" x-bind:disabled="state === 'over'"
207  <x-ui.button type="submit" variant="text-danger" aria-label="Hapus {{ $doc->fileName() }}">Hapus</x-ui.button>
```

### resources/views/shipments/index.blade.php

```text
25  <x-ui.button :href="route('shipments.create')">
64  <x-ui.button variant="secondary" :href="route('shipments.create', ['order' => $po->id_purchase_order])">Catat pengiriman</x-ui.button>
75  <x-ui.input id="q" name="q" icon="search" :value="$search" placeholder="Cari nomor manifes, PO, pelat, sopir, atau rute" />
79  <x-ui.select id="status" name="status">
86  <x-ui.button type="submit" variant="secondary">Terapkan</x-ui.button>
128  <x-ui.button variant="text" :href="route('shipments.show', $s)">Lihat</x-ui.button>
```

### resources/views/shipments/manifest.blade.php

```text
28  <x-ui.button onclick="window.print()">
```

### resources/views/shipments/show.blade.php

```text
113  <x-ui.button variant="secondary" :href="route('shipments.documents.download', [$shipment, $doc])" aria-label="Unduh {{ $doc->fileName() }}">
134  <x-ui.textarea id="alasan_berat" name="alasan_berat" rows="3" maxlength="500" required>{{ old('alasan_berat') }}</x-ui.textarea>
137  <x-ui.button type="submit" class="w-full" :disabled="$weightState === ShipmentService::WEIGHT_OVER"
146  <x-ui.button :variant="$canArrive ? 'secondary' : 'primary'" class="w-full" :href="route('shipments.manifest', $shipment)" target="_blank" rel="noopener">
155  <x-ui.button type="submit" class="w-full">
164  <x-ui.button variant="secondary" :href="route('shipments.edit', $shipment)">Ubah draf</x-ui.button>
167  <x-ui.button type="submit" variant="text-danger">Batalkan draf</x-ui.button>
```

### resources/views/welcome.blade.php

```text
66  <x-ui.button size="lg" :href="route('dashboard')">Ke dashboard</x-ui.button>
68  <x-ui.button size="lg" :href="route('login')">Masuk</x-ui.button>
70  <x-ui.button variant="secondary" size="lg" href="#akses">Ajukan verifikasi perusahaan</x-ui.button>
151  <button type="button" data-filter="{{ $value }}" aria-pressed="{{ $value === 'semua' ? 'true' : 'false' }}"
349  <x-ui.button size="lg" :href="route('dashboard')" class="mt-8">Ke dashboard</x-ui.button>
351  <x-ui.button size="lg" :href="route('login')" class="mt-8">Masuk dengan akun terbitan</x-ui.button>
```
