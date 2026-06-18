-- =============================================================================
--  UniBooks Midrand  -  MySQL Database Schema
--  C2C textbook marketplace for Midrand campuses (Eduvos, Stadio, etc.)
--
--  HOW TO USE
--  1. In phpMyAdmin (XAMPP locally, or InfinityFree control panel) create a
--     database called  unibooks , then Import this file (SQL tab).
--  2. Open  setup.php  in your browser ONCE to create the demo accounts and
--     sample listings (passwords are hashed by PHP). Then delete setup.php.
--
--  Engine: InnoDB (so we get foreign keys + referential integrity).
-- =============================================================================

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS listings;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS roles;
SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------------------------------
--  roles  -  drives Role-Based Access Control (RBAC)
-- -----------------------------------------------------------------------------
CREATE TABLE roles (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(20)  NOT NULL UNIQUE,
    description VARCHAR(120) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO roles (name, description) VALUES
    ('admin',   'Platform administrator - manages users, listings and escrow'),
    ('student', 'Marketplace user - can list (sell) and purchase (buy) textbooks');

-- -----------------------------------------------------------------------------
--  users
--    id_number                  : 13-digit SA ID captured at registration
--    payout_method / _details   : where a seller is paid when escrow releases
-- -----------------------------------------------------------------------------
CREATE TABLE users (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    full_name      VARCHAR(120) NOT NULL,
    email          VARCHAR(160) NOT NULL UNIQUE,
    password_hash  VARCHAR(255) NOT NULL,
    role_id        INT          NOT NULL,
    campus         VARCHAR(60)  DEFAULT NULL,
    phone          VARCHAR(20)  DEFAULT NULL,
    id_number      VARCHAR(20)  DEFAULT NULL,
    payout_method  VARCHAR(40)  DEFAULT NULL,
    payout_details VARCHAR(120) DEFAULT NULL,
    status         ENUM('active','suspended') NOT NULL DEFAULT 'active',
    created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------------------------------
--  listings  -  a textbook a student is selling
-- -----------------------------------------------------------------------------
CREATE TABLE listings (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    seller_id       INT          NOT NULL,
    title           VARCHAR(180) NOT NULL,
    author          VARCHAR(120) DEFAULT NULL,
    isbn            VARCHAR(20)  DEFAULT NULL,
    course_code     VARCHAR(30)  DEFAULT NULL,
    edition         VARCHAR(30)  DEFAULT NULL,
    condition_grade ENUM('new','like_new','good','fair') NOT NULL DEFAULT 'good',
    price           DECIMAL(10,2) NOT NULL,
    description     TEXT          DEFAULT NULL,
    image           VARCHAR(160)  DEFAULT NULL,
    status          ENUM('available','pending','sold','removed') NOT NULL DEFAULT 'available',
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_listings_seller FOREIGN KEY (seller_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------------------------------
--  orders  -  the escrow record for a purchase
--
--  escrow_status state machine:
--     held      buyer paid; the platform is holding the money in escrow
--     released  buyer confirmed receipt -> seller is paid out
--     refunded  admin refunded the buyer (failed/disputed deal)
--     disputed  buyer raised a dispute, awaiting admin decision
--
--  payment_ref    : sandbox gateway reference captured at checkout (SBX-...)
--  payout_ref     : simulated payout reference generated on release (PAYOUT-...)
--  dispute_reason : the buyer's written reason when an order is disputed
-- -----------------------------------------------------------------------------
CREATE TABLE orders (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    listing_id     INT           NOT NULL,
    buyer_id       INT           NOT NULL,
    seller_id      INT           NOT NULL,
    amount         DECIMAL(10,2) NOT NULL,
    payment_ref    VARCHAR(40)   DEFAULT NULL,
    payout_ref     VARCHAR(40)   DEFAULT NULL,
    escrow_status  ENUM('held','released','refunded','disputed') NOT NULL DEFAULT 'held',
    dispute_reason TEXT          DEFAULT NULL,
    created_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_orders_listing FOREIGN KEY (listing_id) REFERENCES listings(id),
    CONSTRAINT fk_orders_buyer   FOREIGN KEY (buyer_id)   REFERENCES users(id),
    CONSTRAINT fk_orders_seller  FOREIGN KEY (seller_id)  REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =============================================================================
--  Demo accounts and sample listings are inserted by setup.php (run it once
--  in the browser) so all passwords are hashed properly by PHP.
-- =============================================================================
