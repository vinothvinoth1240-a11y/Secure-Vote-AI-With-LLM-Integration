-- ══════════════════════════════════════════════════════════════
-- llm_tables.sql — New tables for LLM features
-- Run this in phpMyAdmin after existing tables are created
-- ══════════════════════════════════════════════════════════════
USE ai_voting_system;

-- Chatbot conversation log (analytics)
CREATE TABLE IF NOT EXISTS chatbot_logs (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    session_id   VARCHAR(64),
    voter_id     VARCHAR(20),
    user_message TEXT NOT NULL,
    bot_response TEXT,
    context      VARCHAR(50) DEFAULT 'general',
    is_demo      TINYINT(1)  DEFAULT 0,
    ip_address   VARCHAR(45),
    created_at   DATETIME    DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_voter  (voter_id),
    INDEX idx_date   (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Aadhaar scanner audit log
CREATE TABLE IF NOT EXISTS ocr_scan_logs (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    voter_id     VARCHAR(20),
    confidence   INT         DEFAULT 0,
    aadhaar_last4 VARCHAR(4),
    ocr_engine   VARCHAR(20),
    error_msg    TEXT,
    ip_address   VARCHAR(45),
    created_at   DATETIME    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Cache LLM result analysis (5-min refresh)
CREATE TABLE IF NOT EXISTS ai_result_cache (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    election_type ENUM('cm','pm') NOT NULL,
    analysis_text TEXT NOT NULL,
    total_votes   INT DEFAULT 0,
    generated_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_type (election_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SELECT 'LLM tables created successfully' AS status;
