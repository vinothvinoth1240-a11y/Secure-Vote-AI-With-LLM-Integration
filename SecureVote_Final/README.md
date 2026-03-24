# 🗳️ SecureVote AI – Full Voting System
## Tamil Nadu CM Election 2026 + India PM Election 2029
### AI-Powered Biometric Voting | Triple Authentication | No XAMPP Required

---

## 🚀 TWO WAYS TO RUN

### ✅ Option 1 – STANDALONE (Recommended, No Install)
**Just double-click the HTML file – works in any browser!**
```
SecureVote_Standalone.html   ← Double-click this file
```
- No server, no PHP, no database install needed
- All data stored in browser localStorage
- Fully functional: Register → Face → Fingerprint → Vote → Results

---

### 🔧 Option 2 – Full PHP + MySQL (XAMPP)
1. Install XAMPP → Start Apache + MySQL
2. Copy `voting_project_tn/` to `C:\xampp\htdocs\`
3. Open phpMyAdmin → Create database: `ai_voting_system`
4. Run SQL files in order:
   - `database/create_voters_table.sql`
   - `database/create_votes_table.sql`
   - `database/sample_data.sql`
5. Open: `http://localhost/voting_project_tn/frontend/home.html`

---

## 🔑 CREDENTIALS

| Role     | ID / Username | Password     |
|----------|---------------|-------------|
| **ADMIN**| `AZY2079770`  | `Vinoth@2005`|
| Voter 1  | TN2026001     | password123  |
| Voter 2  | TN2026002     | password123  |
| Voter 3  | TN2026003     | password123  |
| Voter 4  | TN2026004     | password123  |
| Voter 5  | TN2026005     | password123  |

> ⚠️ Admin panel only opens with ID `AZY2079770` and password `Vinoth@2005`

---

## 🏛️ CM ELECTION – Tamil Nadu 2026 (10 Parties)

| # | Party | Symbol | Candidate |
|---|-------|--------|-----------|
| 1 | DMK   | 🌅 | M.K. Stalin |
| 2 | TVK   | ✊ | Thalapathi Vijay |
| 3 | NTK   | 🐯 | Seeman |
| 4 | ADMK  | 🌿 | Edappadi K. Palaniswami |
| 5 | BJP   | 🪷 | Annamalai K. |
| 6 | INC   | ✋ | K. Selvaperunthagai |
| 7 | VCK   | ⭐ | Thol. Thirumavalavan |
| 8 | PMK   | 💊 | Dr. Anbumani Ramadoss |
| 9 | DMDK  | 🎬 | Premalatha Vijayakanth |
| 10| NOTA  | 🚫 | None of the Above |

## 🇮🇳 PM ELECTION – India 2029 (10 Parties)

| # | Party   | Symbol | Candidate |
|---|---------|--------|-----------|
| 1 | BJP     | 🪷 | Narendra Modi |
| 2 | INC     | ✋ | Rahul Gandhi |
| 3 | AAP     | 🫁 | Arvind Kejriwal |
| 4 | DMK     | 🌅 | M.K. Stalin |
| 5 | SP      | 🚲 | Akhilesh Yadav |
| 6 | TMC     | 🌺 | Mamata Banerjee |
| 7 | BSP     | 🐘 | Mayawati |
| 8 | CPI(M)  | ⭐ | Sitaram Yechury |
| 9 | NCP     | 🕰️ | Sharad Pawar |
| 10| NOTA    | 🚫 | None of the Above |

---

## 📂 PROJECT STRUCTURE

```
SecureVote_AI/
│
├── SecureVote_Standalone.html     ← RUN THIS (no server needed)
│
├── voting_project_tn/             ← PHP+MySQL version
│   ├── frontend/
│   │   ├── home.html              Main homepage (CM + PM portal selector)
│   │   ├── registration.html      Voter registration with duplicate check
│   │   ├── face_scan.html         AI face recognition auth
│   │   ├── fingerprint_scan.html  Fingerprint biometric auth
│   │   ├── voting_page.html       CM Election ballot (10 TN parties)
│   │   ├── voting_pm.html         PM Election ballot (10 national parties)
│   │   ├── result_dashboard.html  Live results with voter names
│   │   ├── css/style.css
│   │   └── js/script.js
│   │
│   ├── backend/
│   │   ├── config.php             DB connection, CORS, helpers
│   │   ├── voter_controller.php   Register (duplicate check) / Login
│   │   ├── vote_controller.php    Submit vote + store voter_name
│   │   ├── admin_controller.php   Admin dashboard (AZY2079770 only)
│   │   └── digital_signature.php  RSA-2048 signing
│   │
│   ├── database/
│   │   ├── create_voters_table.sql
│   │   ├── create_votes_table.sql  (includes voter_name, election_type cols)
│   │   └── sample_data.sql         CM + PM candidates, sample voters
│   │
│   └── ai_module/
│       ├── face_recognition.py    Haar Cascade + LBPH (OpenCV)
│       ├── fingerprint_matching.py Minutiae algorithm
│       ├── train_faces.py
│       └── utils.py
```

---

## 🔐 SECURITY FEATURES

- **Face Recognition** – OpenCV Haar Cascade + LBPH (92%+ accuracy)
- **Fingerprint Matching** – Minutiae-based biometric algorithm
- **Digital Signature** – RSA-2048 + SHA-256 hash per vote
- **Duplicate Voter ID** – Real-time check blocks re-registration
- **One vote per voter** – Database constraint prevents double voting
- **Voter name stored** – Every vote records `voter_name` + `election_type`
- **Admin locked** – Only `AZY2079770` / `Vinoth@2005` can access admin

---

## 📊 DATABASE TABLES (PHP version)

| Table | Purpose |
|-------|---------|
| `voters` | Name, DOB, Aadhaar, mobile, district, constituency, face_data, fingerprint_data |
| `candidates` | 10 TN CM candidates |
| `pm_candidates` | 10 national PM candidates |
| `votes` | vote_id, voter_id, **voter_name**, **election_type**, candidate, signature, hash |
| `audit_log` | Full security audit trail |
| `election_config` | Election settings |

---
*SecureVote AI © 2026 | Tamil Nadu & India Election Commission*
