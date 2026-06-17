-- =============================================================================
--  Migration v2  -  add sandbox payment_ref, dispute_reason and id_number
--
--  Run this once on an EXISTING unibooks database (XAMPP locally + InfinityFree
--  live) to add the new columns without losing any data. Open phpMyAdmin,
--  select the `unibooks` database, click the SQL tab, paste this in, click Go.
-- =============================================================================

ALTER TABLE orders
    ADD COLUMN payment_ref    VARCHAR(40)  DEFAULT NULL AFTER amount,
    ADD COLUMN dispute_reason TEXT         DEFAULT NULL AFTER escrow_status;

ALTER TABLE users
    ADD COLUMN id_number      VARCHAR(20)  DEFAULT NULL AFTER phone;
