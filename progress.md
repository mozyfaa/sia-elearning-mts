# Progress Proyek SIA & E-Learning MTs

- **Tahap Selesai**: Tahap 1/18 - Skema Database & Migrasi (16 Tabel Domain Bisnis)
- **Status**: SELESAI
- **File Kunci**:
  - `database/migrations/0001_01_01_000000_create_users_table.php` (update langsung role enum, is_active, avatar)
  - `database/migrations/2026_10_15_030001_create_school_profiles_table.php` (23 kolom profil resmi MTsS)
  - `database/migrations/2026_10_15_030002_create_teachers_table.php` s.d. `...030015_create_gallery_items_table.php`
- **Keputusan Teknis**:
  - Menghapus migrasi alter (`add_role_to_users_table`, `add_identity_columns_to_school_profiles_table`) untuk mencegah duplikasi.
  - Penamaan indeks eksplisit pada tabel majemuk (`idx_announcements_pub_cat`) mencegah batas panjang 64 karakter MySQL.
  - Relasi FK disusun berurutan sesuai DDL MySQL Bagian 4B (`spp_payments` dibuat sebelum `spp_bills`).
