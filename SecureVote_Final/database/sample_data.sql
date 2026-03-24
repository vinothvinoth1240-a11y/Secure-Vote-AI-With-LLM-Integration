-- ============================================================
-- SAMPLE DATA – Tamil Nadu CM Election 2026
-- AI Voting System | VoteSecure AI
-- ============================================================

USE ai_voting_system;

-- Election Config
DELETE FROM election_config;
INSERT INTO election_config (config_key, config_value) VALUES
('election_name',        'Tamil Nadu Assembly Election 2026'),
('election_active',      '1'),
('election_start_date',  '2026-01-01'),
('election_end_date',    '2026-12-31'),
('total_seats',          '234'),
('state',                'Tamil Nadu');

-- Candidates (TN CM Election)
DELETE FROM candidates;
INSERT INTO candidates (candidate_id, name, party, party_symbol, constituency, manifesto, display_order, is_active) VALUES
(1,  'M.K. Stalin',            'Dravida Munnetra Kazhagam (DMK)',           'DMK',   'Kolathur',          'Dravidian Model – Inclusive Development, Welfare, Education for All',          1, 1),
(2,  'Thalapathi Vijay',  'Tamil Voices for Kalam (TVK)',              'TVK',   'Vilavancode',       'Makkal Neethi, Corruption-Free Governance, Youth Power',                       2, 1),
(3,  'Seeman',                 'Naam Tamilar Katchi (NTK)',                 'NTK',   'Anna Nagar',        'Tamil Nationalism, Farmers Rights, Eelam, Anti-Corruption',                   3, 1),
(4,  'Edappadi K. Palaniswami','AIADMK',                                   'ADMK',  'Edappadi',          'Economic Development, Infrastructure, AIADMK Welfare Schemes',                4, 1),
(5,  'Annamalai K.',           'Bharatiya Janata Party (BJP)',              'BJP',   'Coimbatore South',  'Development, Anti-Corruption, National Integration',                           5, 1),
(6,  'K. Selvaperunthagai',    'Indian National Congress (INC)',            'INC',   'Tiruvallur',        'Nehru-Gandhi Legacy, Secular Democracy, NYAY Scheme',                         6, 1),
(7,  'Thol. Thirumavalavan',   'Viduthalai Chiruthaigal Katchi (VCK)',     'VCK',   'Chidambaram',       'Dalit Rights, Social Justice, Anti-Caste, Education',                         7, 1),
(8,  'Dr. Anbumani Ramadoss',  'Pattali Makkal Katchi (PMK)',              'PMK',   'Dharmapuri',        'BC/MBC Rights, Rural Development, Anti-Liquor',                               8, 1),
(9,  'Premalatha Vijayakanth', 'Desiya Murpokku Dravida Kazhagam (DMDK)', 'DMDK',  'Rishivandiyam',     'Captain Legacy, Anti-Corruption, Rural Welfare',                               9, 1),
(10, 'NOTA',                   'None of the Above',                        'NOTA',  'General',           'None of the above candidates',                                                10, 1);

-- Admin Account (Password: admin123)
INSERT IGNORE INTO admins (username, name, email, password_hash) VALUES
('admin', 'Election Commissioner TN', 'admin@tnelection2026.in',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Sample Voters (Password: password123)
INSERT IGNORE INTO voters (voter_id, name, aadhaar_no, dob, mobile, address, constituency, password_hash) VALUES
('TN2026001', 'Murugan Selvam',      '111122223333', '1990-05-14', '9876501001', '12, Anna Nagar, Chennai',          'Chennai Central',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('TN2026002', 'Kavitha Rajan',       '222233334444', '1985-11-22', '9876501002', '45, T.Nagar, Chennai',             'Chennai South',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('TN2026003', 'Arumugam Pillai',     '333344445555', '1978-03-08', '9876501003', '78, RS Puram, Coimbatore',         'Coimbatore South',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('TN2026004', 'Sangeetha Devi',      '444455556666', '1995-07-30', '9876501004', '23, Madurai Main Road, Madurai',   'Madurai Central',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('TN2026005', 'Karthikeyan S.',      '555566667777', '1988-12-15', '9876501005', '56, Nehru Street, Trichy',         'Tiruchirappalli',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('TN2026006', 'Meenakshi Sundaram',  '666677778888', '1992-04-19', '9876501006', '90, Beach Road, Cuddalore',        'Cuddalore',         '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('TN2026007', 'Palanivel Kumar',     '777788889999', '1983-09-27', '9876501007', '34, Old Bazaar, Salem',            'Salem',             '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('TN2026008', 'Rajalakshmi Raj',     '888899990000', '1997-01-10', '9876501008', '67, VOC Street, Tirunelveli',      'Tirunelveli',       '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Audit Log
INSERT INTO audit_log (event_type, voter_id, ip_address, details) VALUES
('SYSTEM_START',   NULL,        '127.0.0.1', 'TN CM Election 2026 System Started'),
('ELECTION_INIT',  NULL,        '127.0.0.1', '10 candidates loaded: DMK, TVK, NTK, ADMK, BJP, INC, VCK, PMK, DMDK, NOTA'),
('VOTER_REGISTER', 'TN2026001', '127.0.0.1', 'Voter Murugan Selvam registered'),
('VOTER_REGISTER', 'TN2026002', '127.0.0.1', 'Voter Kavitha Rajan registered'),
('SYSTEM_READY',   NULL,        '127.0.0.1', 'System ready. TN CM Election 2026');

SELECT 'TN CM 2026 data loaded' AS status;

-- PM Election Candidates (India 2029)
DELETE FROM pm_candidates;
INSERT INTO pm_candidates (candidate_id, name, party, party_symbol, constituency, manifesto, display_order, is_active) VALUES
(101, 'Narendra Modi',   'Bharatiya Janata Party (BJP)',        'BJP',    'Vadodara',   'Viksit Bharat, National Security, Economic Growth',     1, 1),
(102, 'Rahul Gandhi',    'Indian National Congress (INC)',      'INC',    'Wayanad',    'NYAY Scheme, Secular Democracy, Social Justice',        2, 1),
(103, 'Arvind Kejriwal', 'Aam Aadmi Party (AAP)',               'AAP',    'New Delhi',  'Free Education, Healthcare, Anti-Corruption',           3, 1),
(104, 'M.K. Stalin',     'Dravida Munnetra Kazhagam (DMK)',    'DMK',    'Kolathur',   'Dravidian Model, Tamil Rights, Federal Governance',     4, 1),
(105, 'Akhilesh Yadav',  'Samajwadi Party (SP)',                'SP',     'Karhal',     'PDA Alliance, Youth, Farmers, BC Rights',               5, 1),
(106, 'Mamata Banerjee', 'All India Trinamool Congress (TMC)',  'TMC',    'Bhawanipore','Federal Structure, Anti-BJP, Bengal Development',       6, 1),
(107, 'Mayawati',        'Bahujan Samaj Party (BSP)',           'BSP',    'Lucknow',    'Ambedkarite Vision, Dalit Upliftment, Social Equality', 7, 1),
(108, 'Sitaram Yechury', 'Communist Party of India (Marxist)', 'CPI(M)', 'Rajya Sabha','Workers Rights, Land Reform, Secular India',           8, 1),
(109, 'Sharad Pawar',    'Nationalist Congress Party (NCP)',    'NCP',    'Baramati',   'Agricultural Development, Regional Identity',           9, 1),
(110, 'NOTA',            'None of the Above',                   'NOTA',   'General',    'None of the above candidates',                         10, 1);
