# Checklist OWASP ASVS 5.0.0 Level 2

Status memakai tiga nilai: `implemented`, `verified`, atau `not-applicable`. Klaim kepatuhan formal hanya boleh dibuat setelah seluruh kontrol Level 2 dipetakan per ID dan diverifikasi independen.

| Area | Status | Bukti di repositori | Verifikasi rilis |
|---|---|---|---|
| Encoding dan sanitization | verified | Blade escaping, CSP middleware, header test | ZAP baseline |
| Validation dan business logic | verified | Form Request allowlist, enum, constraint, transaksi, workflow test | PostgreSQL CI |
| File handling | implemented | `DocumentRequest`, karantina, `ScanDocument`, private storage | ClamAV/EICAR dan polyglot test |
| Authentication | implemented | Fortify, Argon2id, verifikasi email, TOTP | MFA click-through penuh |
| Session | verified | database session, `EnforceSessionLifetime`, session test | cookie flags pada HTTPS staging |
| Authorization | verified | organization scope dan negative IDOR/body tests | matriks per peran diperluas |
| Cryptography | implemented | Laravel encryption untuk secret TOTP | review rotasi APP_KEY |
| Logging | verified | append-only trigger, redaction observer, test redaction | alert email staging |
| Data protection | implemented | tanpa NIK, private download, status scan | uji restore backup terenkripsi |
| Configuration | implemented | headers, debug env, container non-root | review staging dan TLS |
| API | not-applicable | tidak ada route API publik | inventaris route |

Tes lokal terakhir: 12 tes, 37 assertion. `composer audit` dan `npm audit --audit-level=high` tidak menemukan advisori. Build Vite berhasil. Docker Compose tervalidasi; build image menunggu Docker daemon aktif. ZAP dan uji ClamAV dijalankan di staging setelah seluruh service hidup.
