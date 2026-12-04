# Kebijakan keamanan

Laporkan kerentanan secara privat kepada alamat pada `SECURITY_CONTACT_EMAIL`. Jangan menaruh laporan berisi data sensitif pada issue publik.

## Baseline

- OWASP ASVS 5.0.0 Level 2 menjadi target verifikasi.
- Produksi wajib HTTPS, `APP_DEBUG=false`, secret eksternal, dan database tanpa port publik.
- Jalankan `composer audit`, `npm audit --audit-level=high`, test, build, dan ZAP baseline sebelum rilis.
- Update dependency keamanan diprioritaskan. Lockfile harus direview.
- Jangan mencatat password, token, cookie, session ID, secret MFA, recovery code, atau isi dokumen.

## Respons insiden

Cabut session terdampak, nonaktifkan akun, pertahankan audit log, rotasi secret yang relevan, pulihkan dari backup terverifikasi bila diperlukan, lalu dokumentasikan akar masalah dan perbaikannya.
