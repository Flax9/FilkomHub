-- Dijalankan sekali saat volume PostgreSQL baru dibuat (docker-entrypoint-initdb.d).
--
-- PLT-NF-09: setiap modul memakai role database sendiri yang hanya punya hak pada
-- schema miliknya, sehingga pelanggaran batas modul gagal di level database.
-- Schema, ekstensi, dan GRANT dibuat oleh migrasi Laravel pertama
-- (database/migrations/0001_01_01_000000_create_module_schemas.php) supaya
-- berlaku sama di database development, testing, dan CI.
--
-- Kata sandi di bawah hanya untuk development lokal dan harus sama dengan
-- DB_MODULE_PASSWORD di .env. Ganti untuk staging dan production.

CREATE ROLE fh_auth       LOGIN PASSWORD 'filkomhub';
CREATE ROLE fh_notifikasi LOGIN PASSWORD 'filkomhub';
CREATE ROLE fh_portal     LOGIN PASSWORD 'filkomhub';
CREATE ROLE fh_facility   LOGIN PASSWORD 'filkomhub';
CREATE ROLE fh_advisor    LOGIN PASSWORD 'filkomhub';

-- Database terpisah untuk Pest, supaya pengujian tidak menghapus data demo.
CREATE DATABASE filkomhub_test OWNER filkomhub;
