# Threat model

## Aset

Identitas anggota, NIA/NIPP, struktur kepengurusan, surat, produk hukum, sertifikat, kredensial, dan audit log.

## Aktor dan trust boundary

- Pengunjung belum terautentikasi hanya dapat memakai alur autentikasi.
- Anggota mengakses data pribadi.
- Admin organisasi mengelola satu organisasi.
- BPH PC membaca seluruh badan dan menyetujui badan sendiri.
- Superadmin mengelola konfigurasi dan akses.
- Browser, aplikasi, queue, ClamAV, PostgreSQL, storage private, dan SMTP adalah boundary terpisah.

## Ancaman dan mitigasi

- IDOR dan privilege escalation: policy, organization scope, default deny, serta matrix test.
- Credential stuffing: rate limit, Argon2id, email verification, dan MFA akun istimewa.
- Session hijacking: cookie Secure/HttpOnly/SameSite, regenerasi, idle timeout, dan revocation.
- SQL injection dan XSS: query binding, Form Request allowlist, dan escaping Blade.
- Upload berbahaya: karantina, MIME/magic validation, nama UUID, ClamAV, dan download terotorisasi.
- CSRF: middleware CSRF pada seluruh mutasi.
- Supply-chain compromise: lockfile, audit dependency, image version pin, dan review perubahan.
- Penghapusan bukti: audit append-only dan backup terenkripsi.
- Exception fail-open: error generik dan workflow penting berjalan dalam transaksi.
