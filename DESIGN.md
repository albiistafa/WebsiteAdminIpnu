# Arah desain aplikasi administrasi

## Identitas

Ruang kerja internal PC IPNU IPPNU Kota Malang untuk pengurus, BPH, dan admin organisasi. Kesan yang dituju: tertib, modern, tenang, dan dapat dipercaya. Halaman membantu pengguna menemukan berkas, memeriksa status, dan menyelesaikan pekerjaan administratif tanpa elemen dekoratif yang mengalihkan perhatian.

Design Read: aplikasi administrasi institusional untuk pengurus yang bekerja dengan daftar, formulir, dan dokumen. ENERGY 1 / RHYTHM 2 / MOTION 1.

## Keputusan visual dan alasannya

| Keputusan | Alasan |
|---|---|
| Hijau tua untuk navigasi aktif dan tindakan utama | Menjaga identitas organisasi sekaligus membuat tindakan penting mudah ditemukan. |
| Permukaan putih di atas kertas hangat | Data panjang lebih mudah dibaca; panel cukup dibedakan dengan garis, bukan bayangan. |
| Biru tua hanya untuk informasi IPPNU atau konteks sekunder | Perbedaan konteks terlihat tanpa menciptakan palet yang ramai. |
| Amber dan merah hanya untuk status yang memerlukan perhatian | Warna tetap mempunyai arti operasional. |
| System font stack, judul tegas, teks isi 16 px | Cepat dimuat, akrab di perangkat pengguna, dan nyaman untuk membaca tabel. |
| Garis horizontal seperti pemisah dokumen | Mengikat antarmuka ke pekerjaan persuratan dan arsip, bukan motif dekoratif generik. |
| Sidebar desktop dan drawer berlabel Menu di mobile | Modul banyak, tetapi ruang layar kecil harus tetap dipakai untuk pekerjaan. |
| Bilah pencarian di atas, filter pada baris tersendiri | Pencarian adalah tindakan utama; kategori mempersempit hasil tanpa menyaingi kolom pencarian. |
| Filter berbentuk menu pilihan teks dengan tanda terpilih | Pilihan panjang tetap terbaca dan tidak terpotong seperti `select` sistem; pilihan aktif tampak sebelum menu dibuka. |
| Ikon garis 1,8 px bersudut tegas, selalu bersama teks | Selaras dengan ikon navigasi dan tidak menggantikan label yang dibutuhkan pengguna. |
| Bayangan hanya pada menu yang melayang dan drawer | Bayangan menandakan lapisan di atas konten, bukan hiasan pada tiap panel. |
| Sudut panel lebih bulat dari kontrol | Membuat ruang kerja terasa lebih ramah sambil mempertahankan bentuk dan hierarki yang jelas. |

## Pola kerja

- Satu fokus per layar: judul dan tindakan membuat data, lalu pencarian, filter, dan hasil.
- Cari berdasarkan teks dengan Enter atau tombol Cari. Pilihan kategori diterapkan saat dipilih; Hapus filter mengembalikan seluruh daftar yang boleh diakses.
- Teks hasil kosong membedakan daftar yang belum berisi data dari pencarian yang tidak menemukan hasil.
- Tabel bergulir di dalam areanya pada desktop. Mobile memakai daftar ringkas, bukan tabel yang dipaksa menyempit.
- Formulir tetap satu alur utama. Status disampaikan dengan teks serta warna.
- Bahasa antarmuka menjelaskan tindakan dan akibatnya, tanpa istilah teknis sistem.

## Ukuran dan perilaku

- Target sentuh sekurangnya 44 × 44 px, dengan jarak antar-kontrol.
- Fokus keyboard terlihat jelas. Menu filter dapat dibuka dengan Enter/Spasi, pilihan dipilih dengan keyboard, dan Escape menutupnya.
- Pada layar sempit, pencarian dan kategori tersusun ke bawah. Tidak ada scroll horizontal halaman.
- Zoom 200% harus mempertahankan isi dan tombol tanpa terpotong. Tinggi tetap hanya dipakai untuk area tabel pada viewport yang cukup luas.
- Tidak ada animasi berulang. Perubahan warna hover/fokus dan buka-tutup drawer hanya memberi umpan balik.

## Palet

| Peran | Warna |
|---|---|
| Teks utama | `#17211B` |
| Teks sekunder | `#5F6B64` |
| Kertas | `#FBFAF6` |
| Permukaan | `#FFFFFF` |
| Hijau utama | `#14532D` |
| Hijau lembut | `#E9F4EC` |
| Biru konteks | `#183B66` |
| Amber peringatan | `#7A4B00` |
| Merah kesalahan | `#9F2731` |
| Garis | `#D9DED9` |
| Batas kontrol | `#6B786F` |

Kontras pasangan teks dan kontrol diperiksa dengan WCAG AA setiap kali warna diubah. Tema terang dipertahankan karena tugas utama adalah membaca dan memeriksa dokumen.

## Detail ketahanan antarmuka

- Fokus pada sidebar hijau memakai outline putih agar posisi keyboard tetap terlihat; permukaan terang memakai outline hijau.
- Setiap field bersama menghubungkan input ke hint dan error melalui target feedback yang stabil; nilai tidak valid ditandai dengan teks dan `aria-invalid`.
- Drawer mempertahankan fokus di dalam menu, menutup dengan Escape, dan melepas `inert` saat masuk breakpoint desktop.
- Instruksi filter menjelaskan bahwa pilihan kategori langsung memperbarui hasil, sebelum pengguna memilih.
- Warna hover, batas kontrol, placeholder, dan permukaan sekunder memakai token agar seluruh state tetap konsisten.
- Status pengiriman menjelaskan permintaan sedang diproses dan mencegah pengiriman ganda tanpa menghilangkan nilai tombol keputusan.

## Batas aset dan konten

Tidak membuat logo, avatar, ilustrasi, statistik, atau data organisasi yang terlihat resmi tanpa sumber. Identitas sementara tetap berupa teks. Tidak memakai gradient, glow, glassmorphism, card statistik palsu, pola grid latar, ikon dekoratif, atau animasi yang tidak membantu pekerjaan.
