# Pemeriksaan UI filter, 25 September 2026

Design Read: ruang kerja administrasi institusional; ENERGY 1 / RHYTHM 2 / MOTION 1. Arah dan alasan visual tercatat di `DESIGN.md`.

## Hasil

- Tujuh halaman daftar memakai komponen pencarian dan kategori yang sama. Kelembagaan memiliki dua kategori, Tingkat dan Badan.
- Label filter dan nilai terpilih terlihat tanpa membuka menu. Setiap opsi berupa radio berlabel; pilihan langsung mengirim pencarian. Escape dan klik di luar menutup menu.
- Mobile 320 px: pratinjau komponen dirender pada viewport CSS 320 px; `document.documentElement.scrollWidth` = 320 px. Kolom cari dan tombol disusun vertikal; menu kategori terbuka tanpa terpotong.
- Desktop 1280 px: pratinjau komponen dirender; pencarian, filter, dan tabel terbaca sebagai tiga tingkat hierarki.
- Kontras: teks sekunder pada latar filter 5,27:1; teks utama pada putih 16,54:1; hijau pada hijau lembut 8,08:1; batas kontrol pada putih 4,62:1.
- `php artisan test`: 30 tes lulus, 455 assertion. `npm run build` dan `php artisan view:cache` berhasil. Docker Compose dibangun ulang; halaman login dan CSS produksi HTTP 200.

## Delivery Gate

- R-02, R-17, R-18, R-23, R-24, R-28, R-33, R-34, R-36, R-38: PASS. Tidak ada copy, aset, statistik, navigasi, atau tema baru yang melanggar batas ini.
- R-03: PASS untuk pratinjau filter pada viewport 320 px, tanpa overflow horizontal. Halaman lengkap belum diuji pada setiap lebar.
- R-25: PASS untuk pasangan warna baru dan yang dipakai komponen filter; rasio tercatat di atas.
- R-26: PASS lewat inspeksi kode dan tes route; tombol Cari mengirim GET, radio kategori memanggil `requestSubmit`, dan Hapus filter menuju route daftar.
- R-27: PASS untuk kondisi daftar kosong dan filter tanpa hasil pada ketujuh halaman. Pemuatan halaman server-side dan halaman error memakai pola aplikasi yang sudah ada.
- R-32: PASS lewat elemen native `summary`, radio, tombol, tautan, dan fokus CSS; uji keyboard langsung pada aplikasi lengkap masih menunggu browser terhubung.
- R-35: PENDING. Build, tes, render pratinjau, dan smoke test HTTP selesai, tetapi click-through aplikasi terautentikasi pada browser pengguna belum tersedia.
- R-37: PASS. Desain mengikuti `DESIGN.md` yang diperbarui.
- R-01, R-04, R-06, R-07, R-08, R-09, R-10, R-12, R-13, R-14, R-19, R-22: PASS. Keputusan visual dan batas pemakaian dicatat di `DESIGN.md`.
- R-05, R-11, R-15, R-16, R-20, R-21, R-29, R-30, R-31: PASS. Komponen mengikuti struktur kerja aplikasi, palet institusional, dan teks tindakan spesifik.
- C-1 sampai C-5: PASS untuk perubahan komponen ini; pemeriksaan interaktif seluruh aplikasi tetap menunggu R-35.

Pemeriksaan visual memakai pratinjau komponen, bukan halaman akun nyata. Status PENDING tidak dihitung sebagai kelulusan Delivery Gate akhir.
