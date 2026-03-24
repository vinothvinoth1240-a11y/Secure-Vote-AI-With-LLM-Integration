-- ============================================================
-- CREATE VOTERS TABLE – Tamil Nadu CM Election 2026
-- AI Voting System
-- ============================================================

CREATE DATABASE IF NOT EXISTS ai_voting_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ai_voting_system;

-- ── VOTERS TABLE ──────────────────────────────────────────────
DROP TABLE IF EXISTS voters;
CREATE TABLE voters (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    voter_id          VARCHAR(20)   NOT NULL UNIQUE,
    name              VARCHAR(100)  NOT NULL,
    dob               DATE,
    aadhaar_no        VARCHAR(12)   NOT NULL UNIQUE,
    mobile            VARCHAR(15)   NOT NULL,
    address           TEXT,
    district          VARCHAR(50),
    constituency      VARCHAR(100),
    password_hash     VARCHAR(255)  NOT NULL,
    face_data         LONGTEXT,
    fingerprint_data  TEXT,
    public_key        TEXT,
    has_voted         TINYINT(1)    DEFAULT 0,
    face_enrolled     TINYINT(1)    DEFAULT 0,
    fp_enrolled       TINYINT(1)    DEFAULT 0,
    is_active         TINYINT(1)    DEFAULT 1,
    registered_at     DATETIME      DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_voter_id    (voter_id),
    INDEX idx_aadhaar     (aadhaar_no),
    INDEX idx_constituency(constituency),
    INDEX idx_has_voted   (has_voted)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── ADMINS TABLE ──────────────────────────────────────────────
DROP TABLE IF EXISTS admins;
CREATE TABLE admins (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    name          VARCHAR(100) NOT NULL,
    email         VARCHAR(100),
    password_hash VARCHAR(255) NOT NULL,
    last_login    DATETIME,
    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── AUDIT LOG TABLE ───────────────────────────────────────────
DROP TABLE IF EXISTS audit_log;
CREATE TABLE audit_log (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    event_type  VARCHAR(50)  NOT NULL,
    voter_id    VARCHAR(20),
    ip_address  VARCHAR(45),
    user_agent  VARCHAR(255),
    details     TEXT,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_event_type (event_type),
    INDEX idx_voter_id   (voter_id),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SELECT 'Voters tables created successfully' AS status;
