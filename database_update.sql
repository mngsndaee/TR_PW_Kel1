-- Jalankan query berikut pada database db_lab
ALTER TABLE peminjaman
    ADD COLUMN jumlah INT NOT NULL DEFAULT 1 AFTER ruangan_alat_id,
    ADD COLUMN catatan_admin TEXT NULL AFTER status,
    ADD COLUMN notif_dibaca TINYINT(1) NOT NULL DEFAULT 0 AFTER catatan_admin;
