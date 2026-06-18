-- =============================================================================
--  Migration v3  -  seller payout details + simulated payout reference
--
--  Run this once on an EXISTING unibooks database (after migration_v2).
--  phpMyAdmin -> select `unibooks` -> SQL tab -> paste -> Go.
--
--  payout_method / payout_details : where the seller wants their money sent.
--  payout_ref                     : the simulated payout reference generated
--                                   when escrow is released to the seller.
-- =============================================================================

ALTER TABLE users
    ADD COLUMN payout_method  VARCHAR(40)  DEFAULT NULL AFTER id_number,
    ADD COLUMN payout_details VARCHAR(120) DEFAULT NULL AFTER payout_method;

ALTER TABLE orders
    ADD COLUMN payout_ref     VARCHAR(40)  DEFAULT NULL AFTER payment_ref;
