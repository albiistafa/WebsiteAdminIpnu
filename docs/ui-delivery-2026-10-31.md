# Harden, adapt, clarify, polish: 31 Oktober 2026

Scope: enam temuan audit pada layout bersama, filter, komponen field, dan token CSS. Mode Operate; ENERGY 1 / RHYTHM 2 / MOTION 1 mengikuti DESIGN.md. Tidak ada perubahan backend, identitas organisasi, atau dependensi produksi.

## Perubahan

| Bagian | Perbaikan dan alasan |
| --- | --- |
| Fokus | Outline putih 3 px pada navigasi hijau; outline hijau pada permukaan terang, termasuk summary. Posisi keyboard terlihat di kedua permukaan. |
| Field | Seluruh 91 pemanggil x-form-field memakai aria-describedby ke feedback dan aria-invalid berdasarkan error server. Komponen menyatukan hint dan error dalam target ID yang stabil. |
| Catatan periode | Label terlihat dan nilai lama dipertahankan pada kolom catatan pemeriksaan. |
| Drawer | Tab dan Shift+Tab berputar di kontrol menu; backdrop tidak masuk urutan Tab. Escape mengembalikan fokus ke tombol Menu. Breakpoint desktop menutup drawer, melepas inert, dan memfokuskan navigasi desktop. Listener breakpoint dilepas saat komponen dihancurkan. |
| Filter | Instruksi terlihat menjelaskan pemilihan kategori langsung memperbarui hasil; grup radio mengacu pada instruksi itu. Perilaku otomatis sesuai DESIGN.md dipertahankan. Sudut permukaan bawah mengikuti sudut panel. |
| Submit | Status loading memiliki teks dan role=status; aria-busy menandai form. Submit berulang dibatalkan tanpa menonaktifkan tombol sehingga nama/nilai keputusan tetap terkirim. pageshow memulihkan state ketika kembali dari cache browser. |
| Token dan detail | Warna batas kontrol, placeholder, hover, disabled, dan permukaan sekunder menjadi token. Heading memakai balance, paragraf pretty dan pembungkusan kata panjang; angka tabel/pagination tabular. Kontrol mendapat pointer dan feedback tekan berbasis brightness. Reduced motion mematikan transisi tombol. |

## Bukti verifikasi

- `npm run build`: berhasil. CSS 44,10 kB / gzip 8,32 kB; JS 73,88 kB / gzip 24,01 kB. Ini ukuran bundle, bukan klaim performa runtime.
- `php artisan test`: 35 lulus, 497 assertion. Dua tes baru memeriksa target hint/error serta markup pendaftaran dengan input lama dan error. Tes workflow yang ada memeriksa role, izin, validasi, persetujuan, persuratan, dan penghapusan.
- `php artisan view:cache`: berhasil.
- `/Users/albi/.agents/skills/impeccable/scripts/impeccable detect --json resources`: `[]` setelah perubahan UI selesai.
- `node /tmp/ipnu-ui-qa/audit.mjs`: Playwright dengan Google Chrome headless; 26 halaman terautentikasi pada lebar 320, 768, dan 1280 px. Seluruh 78 respons HTTP 200; tidak ada overflow halaman, pageerror, atau pelanggaran axe pada tag wcag2a/wcag2aa/wcag21aa/wcag22aa. Detail route dan hasil ada di [routes.json](ui-evidence-2026-10-31/routes.json).
- Axe disisipkan oleh runner dengan bypassCSP khusus context pengujian. Smoke test login, drawer, dan perpindahan breakpoint juga dijalankan dengan CSP aplikasi aktif tanpa pageerror. Kebijakan CSP aplikasi tidak diubah.
- `node /tmp/ipnu-ui-qa/interactions.mjs`: drawer, fokus awal, perputaran Tab dua arah, Escape, pemulihan breakpoint, filter via Enter/Escape, pemilihan radio otomatis, reset, pencarian tanpa hasil, serta buka/batal dialog hapus lulus. Outline navigasi terukur putih 3 px. [interactions.json](ui-evidence-2026-10-31/interactions.json).
- Pengujian loading membatalkan navigasi lewat listener runner setelah handler aplikasi berjalan. Label Memuat hasil pencarian dan aria-busy hadir; submit kedua sudah defaultPrevented. Ini pengujian event submit, bukan simulasi jaringan offline.
- `node /tmp/ipnu-ui-qa/states.mjs`: login/register/lupa sandi 200; alamat tidak tersedia 404; pengguna MEMBER mendapat 403 untuk membuat organisasi, membuat anggota, dan persetujuan akun. Tautan Tambah periode tidak tampil untuk MEMBER. Logout lulus. Intersepsi request pemeriksaan periode memastikan decision=returned tetap terkirim. [states.json](ui-evidence-2026-10-31/states.json).
- `node /tmp/ipnu-ui-qa/validation.mjs`: pengiriman pendaftaran tidak valid melalui browser menampilkan error per field, mempertahankan email, dan menghasilkan aria-invalid=true serta feedback email yang terhubung.
- Contrast checker dari skill Anti Slop dipakai untuk 29 pasangan teks, placeholder, status, tombol, batas kontrol, dan fokus. Semua memenuhi ambangnya; rasio teks terendah 4,643:1. Putih pada hijau 9,111:1. [contrast.json](ui-evidence-2026-10-31/contrast.json).
- Inspeksi visual desktop 1280 px dan mobile 320 px serta form dengan nama panjang selesai. Simulasi zoom CSS 200% pada viewport 640 px menghasilkan scrollWidth=640 tanpa overflow. Ini simulasi pembesaran, bukan verifikasi zoom native pada semua browser.
- Database uji SQLite terpisah di /tmp; konten berlabel [UJI UI]. Tidak ada seed pengujian atau akun uji dimasukkan ke data aplikasi utama.

## Delivery Gate perubahan

Status berikut berlaku untuk lingkup dan mesin uji di atas, bukan sertifikasi seluruh aplikasi.

- R-02 PASS: copy baru tidak mengandung em dash.
- R-03 PASS: 78 kunjungan pada 320/768/1280 px tanpa overflow; inspeksi mobile dan nama panjang selesai.
- R-17, R-18, R-23, R-36, R-38 PASS: tidak menambah logo, avatar, statistik, testimoni, atau klaim organisasi. Fixture terisolasi berlabel pengujian.
- R-24 PASS: route list aplikasi diperiksa; navigasi modul terkait dikunjungi, semuanya 200 pada akun pengujian berwenang.
- R-25 PASS: 29 pasangan warna lulus checker; axe tidak menemukan pelanggaran kontras pada halaman yang diperiksa.
- R-26 PASS: kontrol bersama diuji lewat interaksi browser; workflow mutasi yang ada diuji oleh suite feature. Nilai tombol keputusan dipertahankan.
- R-27 PASS: daftar kosong dan tanpa hasil tersedia, status submit baru diverifikasi, error validasi/404/403 dan tampilan read-only diperiksa.
- R-28 PASS: tidak menambah FAQ.
- R-32 PASS: fokus putih terukur, Tab/Shift+Tab, Enter, Escape, serta pemulihan fokus drawer lulus.
- R-33 PASS: perubahan ditulis pada source melalui patch; tidak memakai runtime overlay untuk mengganti fitur aplikasi.
- R-34 PASS: tema terang tunggal mengikuti alasan DESIGN.md; tidak menambah toggle tema.
- R-35 PASS: build, suite feature, cache view, kunjungan route, dan interaksi kontrol bersama tercatat pada bukti di atas. Tidak mengklaim semua kombinasi data/mutasi sudah diklik di browser.
- R-37 PASS: arah desain dan alasan perubahan dicatat sebelum penyerahan.
- R-39 PASS: komponen terkait memakai elemen native, label, focus indicator, feedback submit, dan alternatif reduced motion; backdrop tidak dapat ditab.
- R-40 PASS: tidak menambah media atau skrip pihak ketiga ke aplikasi; angka bundle berasal dari build aktual.
- Purpose Gate PASS: tidak menambah gradient, glow, ilustrasi, kartu statistik, ikon dekoratif, atau entrance animation. Token dan feedback memperjelas pekerjaan administratif.
- Liveliness PASS: dials tetap 1/2/1; judul/tindakan halaman sebagai fokus, whitespace dan garis sebagai struktur, hijau sebagai aksen operasional.
- C-1 sampai C-5 dan Quality Locks PASS untuk perubahan: komponen bersama dan alasan desain dipertahankan; tidak ada fitur mati atau konten rekaan baru.

## Batas verifikasi

Belum mencakup Safari/Firefox, perangkat fisik, pembaca layar nyata, keyboard layar ponsel, zoom native lintas browser, atau gangguan jaringan nyata. Hasil axe tidak membuktikan kepatuhan WCAG penuh. Route dan mutasi di luar inventaris bukti memakai cakupan tes feature dan inspeksi source; tidak dinyatakan sudah seluruhnya diuji melalui klik browser. Runner sementara dan cookie sesi berada di /tmp, bukan artefak produksi; hanya hasil JSON tanpa cookie disimpan di repositori.
