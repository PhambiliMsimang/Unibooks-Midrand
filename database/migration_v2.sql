-- =============================================================================
--  Migration v2  -  add sandbox payment_ref, dispute_reason and id_number
-- =============================================================================

ALTER TABLE orders
    ADD COLUMN payment_ref    VARCHAR(40)  DEFAULT NULL AFTER amount,
    ADD COLUMN dispute_reason TEXT         DEFAULT NULL AFTER escrow_status;

ALTER TABLE users
    ADD COLUMN id_number      VARCHAR(20)  DEFAULT NULL AFTER phone;
