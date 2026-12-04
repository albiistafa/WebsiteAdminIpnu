# ERD dan aturan data

Implementasi fisik berada di `database/migrations/2026_09_24_000100_create_administration_tables.php`. UUID dipakai sebagai identifier; otorisasi tetap ditentukan oleh akses organisasi.

```mermaid
erDiagram
    ORGANIZATIONS ||--o{ ORGANIZATIONS : membawahi
    ORGANIZATIONS ||--o{ ORGANIZATION_PERIODS : memiliki
    ORGANIZATIONS ||--o{ MEMBERSHIPS : menaungi
    ORGANIZATIONS ||--o{ USER_ORGANIZATION_ACCESS : memberi_akses
    ORGANIZATIONS ||--o{ TRAINING_EVENTS : menyelenggarakan
    ORGANIZATIONS ||--o{ LETTERS : mengelola
    ORGANIZATIONS ||--o{ DOCUMENTS : memiliki
    PEOPLE ||--o| USERS : mempunyai
    PEOPLE ||--o{ MEMBERSHIPS : terdaftar
    PEOPLE ||--o{ MANAGEMENT_ASSIGNMENTS : menjabat
    PEOPLE ||--o{ TRAINING_PARTICIPANTS : mengikuti
    PEOPLE ||--o{ LETTER_SIGNERS : menandatangani
    USERS ||--o{ USER_ORGANIZATION_ACCESS : memperoleh
    USERS ||--o{ AUDIT_LOGS : melakukan
    USERS ||--o{ SECURITY_EVENTS : memicu
    USERS ||--o{ DISPOSITIONS : menerima
    USERS ||--o{ DOCUMENTS : mengunggah
    ORGANIZATION_PERIODS ||--o{ MANAGEMENT_ASSIGNMENTS : berisi
    ORGANIZATION_PERIODS ||--o{ USER_ORGANIZATION_ACCESS : membatasi
    ORGANIZATION_PERIODS ||--o{ PERIOD_DOCUMENTS : mensyaratkan
    ORGANIZATION_PERIODS ||--o{ LETTERS : menerbitkan
    TRAINING_TYPES ||--o{ TRAINING_EVENTS : mengklasifikasi
    TRAINING_EVENTS ||--o{ TRAINING_PARTICIPANTS : memiliki
    TRAINING_EVENTS ||--o{ TRAINING_DOCUMENTS : dilengkapi
    LETTERS ||--o{ LETTER_SIGNERS : ditandatangani
    LETTERS ||--o{ DISPOSITIONS : didisposisikan
    DOCUMENTS ||--o{ PERIOD_DOCUMENTS : dilampirkan
    DOCUMENTS ||--o{ TRAINING_DOCUMENTS : dilampirkan
    DOCUMENTS ||--o{ TRAINING_PARTICIPANTS : menjadi_sertifikat
    DOCUMENTS ||--o{ LETTERS : menjadi_pdf_final
```

Constraint utama: nomor anggota unik per badan, nomor surat unik per organisasi, peserta unik per kegiatan, jabatan unik per orang/periode, rentang tanggal valid, foreign key historis `RESTRICT`, serta trigger PostgreSQL yang menolak perubahan dan penghapusan audit log.
