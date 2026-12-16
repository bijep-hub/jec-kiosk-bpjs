# MASTER DESIGN SYSTEM – JEC SELF SERVICE KIOSK

Bertindaklah sebagai Senior UI/UX Designer dan Frontend Engineer yang berpengalaman membangun aplikasi self-service kiosk untuk rumah sakit modern.

## 1. OBJECTIVE
Standarisasi seluruh tampilan aplikasi Kiosk Anjungan Pendaftaran Mandiri JEC Eye Hospitals and Clinics agar memiliki satu identitas visual yang konsisten, elegan, modern, profesional, dan nyaman digunakan pasien.

Gunakan seluruh gambar referensi yang saya berikan sebagai acuan utama:
- Gambar pertama: referensi desain halaman utama kiosk.
- Gambar kedua: referensi desain halaman verifikasi BPJS.

Jangan sekadar meniru gambar. Bangun sistem desain yang dapat diterapkan secara konsisten ke seluruh halaman aplikasi.

## 2. VISUAL DESIGN STANDARD

**Brand Identity**
- Gunakan logo resmi JEC yang tersedia dalam project.
- Warna utama: JEC Navy Blue dan Corporate Blue.
- Warna pendukung: White, Ice Blue, Cyan, dan Turquoise.
- Gunakan gradasi secara elegan dan tidak berlebihan.
- Hindari warna yang terlalu mencolok atau melelahkan mata.

**UI Style**
- Premium Healthcare + Modern Digital Experience.
- Soft Glassmorphism.
- Rounded corners yang konsisten.
- Soft shadows dan subtle gradients.
- Clean typography dengan hierarki yang jelas.
- Ikon modern dengan satu gaya visual.
- Spacing dan alignment konsisten.

**Interaction**
- Smooth hover dan touch animation.
- Subtle scale effect pada tombol.
- Soft glow ketika tombol aktif.
- Transisi antarhalaman yang halus.
- Feedback visual ketika pengguna memilih menu.

## 3. GLOBAL COMPONENTS

Buat komponen reusable untuk:
- Sidebar dan branding JEC.
- Header dan language switcher (ID/EN).
- Jam dan tanggal.
- Navigation button.
- Primary dan secondary button.
- Input field.
- Numeric keypad.
- Selection card.
- Progress indicator.
- Information panel.
- Footer dan bantuan pasien.
- Loading, success, error, dan empty state.

Seluruh komponen harus menggunakan standar warna, ukuran, radius, typography, spacing, dan animasi yang sama.

## 4. PAGE CONSISTENCY

Terapkan desain yang sama untuk seluruh halaman:

1. Homepage / Menu Utama.
2. Pendaftaran BPJS.
3. Pendaftaran Umum / Asuransi.
4. Janji Temu.
5. Pasien Baru.
6. Verifikasi identitas.
7. Konfirmasi data pasien.
8. Halaman keberhasilan dan kegagalan transaksi.

Setiap halaman boleh memiliki layout dan kebutuhan konten berbeda, tetapi harus tetap terlihat sebagai satu aplikasi JEC yang sama.

## 5. TECHNICAL REQUIREMENTS

- Gunakan reusable components dan centralized design tokens.
- Hindari duplikasi CSS.
- Pertahankan seluruh fungsi, API, routing, dan business logic yang sudah berjalan.
- Jangan mengubah endpoint atau integrasi backend tanpa instruksi.
- Optimalkan untuk touchscreen kiosk.
- Prioritaskan resolusi 1920 × 1080 (16:9).
- Pastikan tombol mudah disentuh dan teks mudah dibaca.
- Pastikan seluruh halaman mendukung bahasa Indonesia dan Inggris.

## 6. IMPLEMENTATION RULES

Sebelum melakukan perubahan:

1. Audit struktur project dan seluruh halaman yang sudah tersedia.
2. Identifikasi framework, styling system, reusable components, dan routing.
3. Tentukan global design tokens berdasarkan referensi.
4. Implementasikan shared design system.
5. Terapkan secara bertahap ke seluruh halaman.

Jangan menghapus atau merombak business logic yang sudah berjalan.

Jangan membuat ulang halaman yang sebenarnya sudah berfungsi hanya untuk mengubah tampilannya.

## 7. FINAL EXPECTATION

Saya ingin ketika pasien berpindah dari Homepage ke BPJS, Umum/Asuransi, Janji Temu, atau Pasien Baru, seluruh halaman terasa memiliki satu identitas visual yang sama.

Hasil akhirnya harus menyerupai satu produk digital rumah sakit premium, bukan kumpulan halaman yang dibuat dengan desain berbeda-beda.

**PRIORITY: VISUAL CONSISTENCY > DECORATIVE EFFECTS.**

Utamakan konsistensi, kenyamanan pasien, kemudahan penggunaan, dan stabilitas sistem daripada animasi atau dekorasi berlebihan.

Lakukan implementasi berdasarkan struktur project yang sudah ada. Jangan hanya memberikan rekomendasi atau mockup; implementasikan langsung pada project.