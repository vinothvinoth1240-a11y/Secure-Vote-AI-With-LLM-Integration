# 🤖 SecureVote AI — Complete Setup Guide
## BCA Final Year Project | Tamil Nadu CM Election 2026

---

## 🔑 API KEY SETUP — ONE FILE, THREE FEATURES

> All 3 LLM features (Chatbot, Result Analysis, ID Scanner) read the API key
> from a **single file**: `backend/config.php`

### Step 1: Get Your FREE Gemini API Key
1. Go to → **https://aistudio.google.com/app/apikey**
2. Sign in with your Google account
3. Click **"Create API Key"**
4. Copy the key (starts with `AIza...`)

### Step 2: Paste Key in ONE Place
Open `backend/config.php` and find **line 21**:

```php
// BEFORE (line 21):
define('GEMINI_API_KEY', 'YOUR_GEMINI_API_KEY_HERE');

// AFTER — paste your key:
define('GEMINI_API_KEY', 'AIzaSyXXXXXXXXXXXXXXXXXXXXX');
```

**That's it.** All 3 features automatically use this key:
- ✅ `chatbot_api.php` reads `GEMINI_API_KEY` from config
- ✅ `result_analysis_api.php` reads `GEMINI_API_KEY` from config
- ✅ `id_scanner_api.php` passes it as environment variable to Python

> 💡 **FREE limits**: 15 requests/min, 1M tokens/day — perfect for demos!

---

## 🚀 Complete Setup in 4 Steps

### Step 1 — XAMPP Setup
1. Open **XAMPP Control Panel**
2. Start **Apache** and **MySQL**
3. Copy project folder to: `C:\xampp\htdocs\voting_project_tn\`

### Step 2 — Database Setup
1. Open browser → `http://localhost/phpmyadmin`
2. Click **New** → Create database: `ai_voting_system`
3. Click SQL tab, paste and run in order:
   - `database/create_voters_table.sql`
   - `database/create_votes_table.sql`
   - `database/sample_data.sql`
   - `database/llm_tables.sql`

### Step 3 — Gemini API Key
Paste your key in `backend/config.php` line 21 (see above).

### Step 4 — Python Libraries (for ID Scanner)
```bash
pip install opencv-python easyocr pytesseract requests Pillow
```
Test: `python ai_module/aadhaar_scanner.py --test`

---

## 📁 Project Structure

```
voting_project_tn/
├── backend/
│   ├── config.php               ← 🔑 PASTE API KEY HERE (line 21)
│   ├── voter_controller.php     ← Register, Login, Profile
│   ├── vote_controller.php      ← Submit vote, Results, Verify
│   ├── admin_controller.php     ← Admin stats, Reports
│   ├── digital_signature.php    ← RSA-2048 Sign/Verify
│   ├── chatbot_api.php          ← LLM Chatbot (reads config.php)
│   ├── result_analysis_api.php  ← RAG Analysis (reads config.php)
│   └── id_scanner_api.php       ← OCR Bridge (passes key to Python)
├── frontend/
│   ├── index.html               ← Login page
│   ├── registration.html        ← Voter registration + ID Scanner
│   ├── face_scan.html           ← Face recognition auth
│   ├── fingerprint_scan.html    ← Fingerprint auth
│   ├── voting_page.html         ← TN CM candidate grid
│   ├── voting_pm.html           ← PM India candidate grid
│   ├── result_dashboard.html    ← Live results + AI Analysis
│   ├── css/style.css            ← All styles including LLM UI
│   └── js/
│       ├── script.js            ← Core voting JS
│       └── llm_module.js        ← All 4 LLM features
├── ai_module/
│   ├── aadhaar_scanner.py       ← OCR + LLM pipeline
│   ├── face_recognition.py      ← OpenCV LBPH face auth
│   ├── fingerprint_matching.py  ← Minutiae matching
│   ├── train_faces.py           ← Train LBPH model
│   └── utils.py                 ← Shared utilities
├── database/
│   ├── create_voters_table.sql  ← Run first
│   ├── create_votes_table.sql   ← Run second
│   ├── sample_data.sql          ← Run third (adds test data)
│   └── llm_tables.sql           ← Run fourth (LLM log tables)
└── LLM_SETUP_GUIDE.md           ← This file
```

---

## 🧪 Demo Credentials

| Role  | Voter ID   | Password    |
|-------|------------|-------------|
| Voter | TN2026001  | password123 |
| Voter | TN2026002  | password123 |
| Admin | admin      | admin123    |

---

## 📚 LLM Feature Summary

### Feature 1: AI Chatbot (Every Page)
- Floating 🤖 button bottom-right of every page
- Answers questions about voting, registration, security
- Quick topic chips for fast navigation
- Shows typing animation while Gemini responds
- Works in **demo mode** without API key (pre-written answers)

### Feature 2: Auth Error Guidance (face_scan & fingerprint_scan)
- When face scan fails → chatbot opens automatically
- When fingerprint fails → chatbot opens with fix tips
- Call from your code: `svAuthError('face', 'detail message')`

### Feature 3: Aadhaar / ID Scanner (registration page)
- Blue camera button at top of registration form
- Shows camera with ID card alignment frame
- Python OCR pipeline: OpenCV → EasyOCR → Regex → Gemini
- Extracted fields fill the form automatically

### Feature 4: AI Result Analysis (result_dashboard)
- Panel above vote bars on result dashboard
- RAG: fetches MySQL data → Gemini writes factual analysis
- Refresh button to regenerate
- CM / PM election tabs

---

## 🎓 VIVA Quick Answers

**Q: What is an LLM?**
> Large Language Model — AI trained on billions of documents. We use Gemini 1.5 Flash (Google, free).

**Q: Why PHP calls Gemini instead of JavaScript?**
> API key security (never exposed in browser) + CORS restrictions.

**Q: What is Prompt Engineering?**
> Writing system instructions that restrict the AI to voting topics only, in a helpful concise style.

**Q: What is RAG?**
> Retrieval-Augmented Generation. Fetch real MySQL data → provide to LLM → prevents hallucination.

**Q: How does ID Scanner work?**
> 4 stages: OpenCV preprocess → EasyOCR extract text → Regex parse patterns → Gemini fill missing fields.

**Q: How is the chatbot secure?**
> API key only in PHP server (not browser). Input sanitized. Python uses escapeshellarg().

**Q: Does it work without API key?**
> Yes! Demo mode returns pre-written answers — works for offline demonstration and viva.

**Q: What is the cost?**
> ₹0. Gemini API free tier is sufficient for the entire project demo.
