-- ============================================================
-- CREATE VOTES & CANDIDATES TABLES – TN CM Election 2026
-- AI Voting System
-- ============================================================

USE ai_voting_system;

-- ── CANDIDATES TABLE ──────────────────────────────────────────
DROP TABLE IF EXISTS votes;
DROP TABLE IF EXISTS candidates;
CREATE TABLE candidates (
    candidate_id  INT AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100) NOT NULL,
    party         VARCHAR(150) NOT NULL,
    party_symbol  VARCHAR(10),
    constituency  VARCHAR(100),
    manifesto     TEXT,
    photo_url     VARCHAR(255),
    is_active     TINYINT(1) DEFAULT 1,
    display_order INT DEFAULT 0,
    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_display_order (display_order),
    INDEX idx_is_active     (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── VOTES TABLE ───────────────────────────────────────────────
-- PM Election candidates (national)
CREATE TABLE IF NOT EXISTS pm_candidates (
    candidate_id  INT AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(120) NOT NULL,
    party         VARCHAR(100) NOT NULL,
    party_symbol  VARCHAR(20)  NOT NULL,
    constituency  VARCHAR(100),
    manifesto     TEXT,
    display_order INT DEFAULT 0,
    is_active     TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE votes (
    vote_id           INT AUTO_INCREMENT PRIMARY KEY,
    voter_id          VARCHAR(20)  NOT NULL UNIQUE,   -- UNIQUE: one vote per voter
    voter_name        VARCHAR(120) NOT NULL DEFAULT '', -- Voter name stored with vote
    election_type     VARCHAR(10)  NOT NULL DEFAULT 'cm', -- 'cm' or 'pm'
    candidate_id      INT NOT NULL,
    digital_signature TEXT,
    vote_hash         VARCHAR(64),
    voted_at          DATETIME DEFAULT CURRENT_TIMESTAMP,
    ip_address        VARCHAR(45),
    is_verified       TINYINT(1) DEFAULT 0,
    FOREIGN KEY (voter_id)     REFERENCES voters(voter_id)     ON DELETE RESTRICT,
    FOREIGN KEY (candidate_id) REFERENCES candidates(candidate_id) ON DELETE RESTRICT,
    INDEX idx_candidate_id (candidate_id),
    INDEX idx_voted_at     (voted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── ELECTION CONFIG TABLE ─────────────────────────────────────
DROP TABLE IF EXISTS election_config;
CREATE TABLE election_config (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    config_key   VARCHAR(100) NOT NULL UNIQUE,
    config_value TEXT,
    updated_at   DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── VIEWS ─────────────────────────────────────────────────────
CREATE OR REPLACE VIEW v_vote_counts AS
SELECT
    c.candidate_id,
    c.name,
    c.party,
    c.party_symbol,
    COUNT(v.vote_id)                                              AS vote_count,
    ROUND(COUNT(v.vote_id) * 100.0 / NULLIF((SELECT COUNT(*) FROM votes),0), 2) AS percentage
FROM candidates c
LEFT JOIN votes v ON c.candidate_id = v.candidate_id
WHERE c.is_active = 1
GROUP BY c.candidate_id, c.name, c.party, c.party_symbol
ORDER BY vote_count DESC;

CREATE OR REPLACE VIEW v_election_summary AS
SELECT
    (SELECT COUNT(*) FROM voters)             AS total_registered,
    (SELECT COUNT(*) FROM voters WHERE has_voted=1) AS total_voted,
    (SELECT COUNT(*) FROM votes)              AS total_votes_cast,
    ROUND((SELECT COUNT(*) FROM voters WHERE has_voted=1) * 100.0 /
          NULLIF((SELECT COUNT(*) FROM voters),0), 2) AS turnout_percent;

SELECT 'Votes & Candidates tables created successfully' AS status;
