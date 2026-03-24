/**
 * ============================================================
 *  llm_module.js — SecureVote AI: All LLM Features
 *  SecureVote AI | BCA Final Year Project
 * ============================================================
 *
 *  This single file powers all 4 LLM features:
 *
 *  MODULE 1 — Floating AI Chatbot (every page)
 *    Floating bubble bottom-right, multi-turn conversation,
 *    quick-topic chips, typing animation, demo mode.
 *
 *  MODULE 2 — Auth Error Smart Guidance (every page)
 *    When face/fingerprint/login fails, chatbot opens
 *    automatically with error details and fix tips.
 *    Called via: svAuthError('face', 'detail message')
 *
 *  MODULE 3 — Aadhaar / Voter ID Smart Scanner (registration)
 *    Camera modal, OpenCV + OCR + LLM pipeline,
 *    auto-fills the registration form fields.
 *    Activated by: #sv-scan-trigger button
 *
 *  MODULE 4 — AI Election Result Analysis (result_dashboard)
 *    RAG-powered analysis panel above the vote bars.
 *    Activated by: #sv-ai-panel element on page.
 *
 *  API KEY: Set GEMINI_API_KEY in backend/config.php only.
 *           All PHP files read it from there automatically.
 * ============================================================
 */
'use strict';

// ════════════════════════════════════════════════════════════════
//  MODULE 1 & 2 — FLOATING AI CHATBOT + AUTH ERROR GUIDANCE
// ════════════════════════════════════════════════════════════════
(function initChatbot() {

  const CHAT_API = '../backend/chatbot_api.php';
  let isOpen  = false;
  let loading = false;
  let history = [];   // conversation history for context

  // ── Inject chatbot HTML into every page ─────────────────
  document.body.insertAdjacentHTML('beforeend', `
    <!-- Floating Chat Button -->
    <button id="sv-chat-btn" title="AI Voting Assistant">
      🤖
      <div id="sv-chat-badge">1</div>
    </button>

    <!-- Chat Window -->
    <div id="sv-chat-win" role="dialog" aria-label="VoteSecure AI Assistant">

      <!-- Header -->
      <div class="sv-ch">
        <div class="sv-ch-av">🤖</div>
        <div style="flex:1">
          <div class="sv-ch-name">VOTESECURE AI ASSISTANT</div>
          <div class="sv-ch-stat">● ONLINE · GEMINI POWERED</div>
        </div>
        <button class="sv-ch-x" id="sv-chat-x" title="Close">✕</button>
      </div>

      <!-- Quick Topic Chips -->
      <div class="sv-chips">
        <div class="sv-chip" onclick="svAsk('How do I register as a voter?')">📋 Register</div>
        <div class="sv-chip" onclick="svAsk('How do I cast my vote?')">🗳️ Vote</div>
        <div class="sv-chip" onclick="svAsk('How does face recognition work?')">👁️ Face Auth</div>
        <div class="sv-chip" onclick="svAsk('How does fingerprint authentication work?')">🖐️ Fingerprint</div>
        <div class="sv-chip" onclick="svAsk('How is my vote secured?')">🔒 Security</div>
        <div class="sv-chip" onclick="svAsk('How does the Aadhaar scanner work?')">🪪 ID Scan</div>
        <div class="sv-chip" onclick="svAsk('Who are the candidates in TN CM Election 2026?')">🏛️ Candidates</div>
        <div class="sv-chip" onclick="svAsk('How do I login as admin?')">👤 Admin</div>
      </div>

      <!-- Auth Error Banner (hidden by default) -->
      <div class="sv-err-banner" id="sv-err-ban">
        <div class="sv-err-title" id="sv-err-t">⚠️ Authentication Failed</div>
        <div class="sv-err-msg"  id="sv-err-m">Please try again.</div>
        <button class="sv-err-ask" onclick="svAskAuthError()">
          💬 Ask AI for Help
        </button>
      </div>

      <!-- Messages Area -->
      <div class="sv-msgs" id="sv-msgs"></div>

      <!-- Input Bar -->
      <div class="sv-inp-bar">
        <textarea id="sv-inp"
          placeholder="Ask anything about voting, registration, security..."
          rows="1"
          aria-label="Chat input"
        ></textarea>
        <button id="sv-send" title="Send message">➤</button>
      </div>

    </div>
  `);

  // ── Element references ───────────────────────────────────
  const btn   = document.getElementById('sv-chat-btn');
  const win   = document.getElementById('sv-chat-win');
  const xBtn  = document.getElementById('sv-chat-x');
  const inp   = document.getElementById('sv-inp');
  const send  = document.getElementById('sv-send');
  const msgs  = document.getElementById('sv-msgs');
  const badge = document.getElementById('sv-chat-badge');

  // ── Toggle chat window open/close ────────────────────────
  function toggle(force) {
    isOpen = (force !== undefined) ? force : !isOpen;
    win.classList.toggle('sv-open', isOpen);
    if (isOpen) {
      badge.style.display = 'none';
      if (!msgs.children.length) showWelcome();
      setTimeout(() => inp.focus(), 280);
    }
  }

  btn.addEventListener('click', () => toggle());
  xBtn.addEventListener('click', () => toggle(false));

  // ── Welcome message on first open ────────────────────────
  function showWelcome() {
    appendBotMsg(`
      <strong>👋 Welcome! I'm your AI Voting Assistant.</strong><br><br>
      I can help you with:<br>
      <ul>
        <li>📋 Voter Registration steps</li>
        <li>🗳️ How to cast your vote</li>
        <li>👁️ Face Recognition & Fingerprint Auth</li>
        <li>🔒 Vote security & digital signatures</li>
        <li>🪪 Aadhaar / Voter ID auto-scanner</li>
        <li>🏛️ TN CM 2026 candidates</li>
      </ul>
      Type below or tap a quick topic above! 🚀<br>
      <small style="opacity:0.5">Powered by Google Gemini AI</small>
    `);
  }

  // ── Send a message to the chatbot API ────────────────────
  async function sendMessage(text, context) {
    text = (text || '').trim();
    if (!text || loading) return;

    // Show user's message
    appendUserMsg(text);
    inp.value = '';
    inp.style.height = 'auto';

    // Update conversation history
    history.push({ role: 'user', content: text });
    if (history.length > 8) history = history.slice(-8);

    setLoading(true);

    try {
      const res = await fetch(CHAT_API, {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          message: text,
          history: history,
          context: context || 'general',
        }),
      });
      const data = await res.json();

      if (data.success) {
        appendBotMsg(data.reply);
        if (data.demo) {
          appendBotMsg(
            '<small style="opacity:0.4">💡 Demo mode — add Gemini API key in ' +
            '<code>backend/config.php</code> for full AI responses.</small>'
          );
        }
        history.push({ role: 'assistant', content: data.reply });
      } else {
        appendBotMsg(`⚠️ <strong>Error:</strong> ${data.message || 'Please try again.'}`);
      }
    } catch (err) {
      appendBotMsg(
        `⚠️ <strong>Connection Error</strong><br>
         Make sure XAMPP is running and <code>backend/chatbot_api.php</code> exists.`
      );
    } finally {
      setLoading(false);
    }
  }

  // ── Append messages to chat window ───────────────────────
  function appendUserMsg(text) {
    msgs.insertAdjacentHTML('beforeend', `
      <div class="sv-msg sv-u">
        <div class="sv-mi">👤</div>
        <div class="sv-mb">${escHtml(text)}</div>
      </div>
    `);
    scrollToBottom();
  }

  function appendBotMsg(html) {
    msgs.insertAdjacentHTML('beforeend', `
      <div class="sv-msg">
        <div class="sv-mi">🤖</div>
        <div class="sv-mb">${html}</div>
      </div>
    `);
    scrollToBottom();
  }

  // ── Loading / typing indicator ───────────────────────────
  function setLoading(state) {
    loading      = state;
    send.disabled = state;
    if (state) {
      msgs.insertAdjacentHTML('beforeend', `
        <div class="sv-msg" id="sv-typ">
          <div class="sv-mi">🤖</div>
          <div class="sv-mb">
            <div class="sv-typing">
              <span></span><span></span><span></span>
            </div>
          </div>
        </div>
      `);
      scrollToBottom();
    } else {
      document.getElementById('sv-typ')?.remove();
    }
  }

  function scrollToBottom() { msgs.scrollTop = msgs.scrollHeight; }
  function escHtml(s) {
    return s.replace(/&/g,'&amp;').replace(/</g,'&lt;')
            .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
  }

  // ── Send button and keyboard events ─────────────────────
  send.addEventListener('click', () => sendMessage(inp.value));

  inp.addEventListener('keydown', e => {
    if (e.key === 'Enter' && !e.shiftKey) {
      e.preventDefault();
      sendMessage(inp.value);
    }
  });

  inp.addEventListener('input', () => {
    inp.style.height = 'auto';
    inp.style.height = Math.min(inp.scrollHeight, 90) + 'px';
  });

  // ── Close on background click ────────────────────────────
  document.addEventListener('click', e => {
    if (isOpen && !win.contains(e.target) && !btn.contains(e.target)) {
      toggle(false);
    }
  });

  // ════════════════════════════════════════════════════════
  //  PUBLIC API — available globally on window object
  // ════════════════════════════════════════════════════════

  /**
   * svAsk(question)
   * Called by quick-chip buttons to send a preset question.
   * Usage: onclick="svAsk('How do I register?')"
   */
  window.svAsk = function(question) {
    if (!isOpen) toggle(true);
    sendMessage(question);
  };

  /**
   * svAuthError(type, detail)
   * Called from face_scan.html, fingerprint_scan.html, index.html
   * when authentication fails. Opens chatbot with error context.
   *
   * @param {string} type   - 'face' | 'fingerprint' | 'login' | 'signature'
   * @param {string} detail - Error detail message
   *
   * VIVA: "When authentication fails, instead of just showing
   *        an error message, we automatically open the AI chatbot
   *        with the exact error context so it can give
   *        personalized step-by-step fix instructions."
   *
   * Usage: svAuthError('face', 'Confidence 72% below threshold 85%');
   */
  window.svAuthError = function(type, detail) {
    const labels = {
      face:        '⚠️ Face Recognition Failed',
      fingerprint: '⚠️ Fingerprint Match Failed',
      login:       '⚠️ Login Failed',
      signature:   '⚠️ Digital Signature Error',
    };
    const label = labels[type] || '⚠️ Authentication Failed';

    // Show error banner in chat window
    const banner = document.getElementById('sv-err-ban');
    document.getElementById('sv-err-t').textContent = label;
    document.getElementById('sv-err-m').textContent = detail || 'Please try again.';
    if (banner) banner.classList.add('sv-show');

    // Store for "Ask AI" button
    window._svAuthErrContext = `${label}: ${detail}`;

    // Auto-open chat after 1.5 seconds
    setTimeout(() => {
      if (!isOpen) toggle(true);
    }, 1500);
  };

  window.svAskAuthError = function() {
    toggle(true);
    sendMessage(window._svAuthErrContext || 'Authentication failed. How can I fix it?', 'auth_error');
  };

}()); // end chatbot IIFE


// ════════════════════════════════════════════════════════════════
//  MODULE 3 — AADHAAR / VOTER ID SMART SCANNER
//  Only initialises if #sv-scan-trigger exists (registration page)
// ════════════════════════════════════════════════════════════════
(function initAadhaarScanner() {

  const trigger = document.getElementById('sv-scan-trigger');
  if (!trigger) return; // not on registration page

  const SCAN_API = '../backend/id_scanner_api.php';

  // ── Inject scanner modal HTML ────────────────────────────
  document.body.insertAdjacentHTML('beforeend', `
    <div id="sv-scan-modal" role="dialog" aria-label="ID Card Scanner">
      <div class="sv-scan-card">

        <!-- Modal Header -->
        <div class="sv-sc-hdr">
          <div class="sv-sc-title">🪪 AADHAAR / VOTER ID SMART SCANNER</div>
          <button class="sv-sc-x" onclick="svScanClose()" title="Close">✕</button>
        </div>

        <!-- Camera View -->
        <div class="sv-cam-area">
          <video id="sv-cam-vid" autoplay playsinline muted></video>
          <canvas id="sv-cam-cvs" style="display:none"></canvas>

          <!-- Frame guide overlay -->
          <div class="sv-frame">
            <div class="sv-frame-box">
              <div class="sv-scanln"></div>
            </div>
          </div>

          <!-- Processing overlay -->
          <div class="sv-proc-ov" id="sv-proc">
            <div class="sv-proc-sp"></div>
            <div class="sv-proc-txt" id="sv-ptxt">PROCESSING...</div>
          </div>
        </div>

        <!-- Status Bar -->
        <div class="sv-cam-stat">
          <div class="sv-cam-dot" id="sv-cdot"></div>
          <span id="sv-cstat">Initializing camera...</span>
        </div>

        <!-- Action Buttons -->
        <div class="sv-sc-ctrls">
          <button class="sv-sc-btn secondary" id="sv-retake-btn"
                  onclick="svScanRetake()" style="display:none">
            🔄 RETAKE PHOTO
          </button>
          <button class="sv-sc-btn primary" id="sv-cap-btn"
                  onclick="svCapture()" disabled>
            📸 CAPTURE ID CARD
          </button>
        </div>

        <!-- Extracted Fields Preview -->
        <div class="sv-fields" id="sv-fields">
          <div class="sv-fl-title">✨ AI-EXTRACTED FIELDS (PREVIEW)</div>
          <div class="sv-fl-grid">
            <div class="sv-fi">
              <div class="sv-fi-l">FULL NAME</div>
              <div class="sv-fi-v" id="sf-name">—</div>
            </div>
            <div class="sv-fi">
              <div class="sv-fi-l">DATE OF BIRTH</div>
              <div class="sv-fi-v" id="sf-dob">—</div>
            </div>
            <div class="sv-fi">
              <div class="sv-fi-l">AADHAAR NUMBER</div>
              <div class="sv-fi-v" id="sf-aa">—</div>
            </div>
            <div class="sv-fi">
              <div class="sv-fi-l">VOTER ID</div>
              <div class="sv-fi-v" id="sf-vid">—</div>
            </div>
            <div class="sv-fi full">
              <div class="sv-fi-l">ADDRESS</div>
              <div class="sv-fi-v" id="sf-addr">—</div>
            </div>
          </div>
          <button class="sv-apply" onclick="svApplyFields()">
            ✅ APPLY TO REGISTRATION FORM
          </button>
        </div>

      </div>
    </div>
  `);

  // ── State ────────────────────────────────────────────────
  let cameraStream = null;
  let extractedData = null;
  let isBusy = false;

  const video   = document.getElementById('sv-cam-vid');
  const canvas  = document.getElementById('sv-cam-cvs');
  const capBtn  = document.getElementById('sv-cap-btn');
  const retBtn  = document.getElementById('sv-retake-btn');
  const cstat   = document.getElementById('sv-cstat');
  const cdot    = document.getElementById('sv-cdot');
  const proc    = document.getElementById('sv-proc');
  const ptxt    = document.getElementById('sv-ptxt');
  const fields  = document.getElementById('sv-fields');

  // ── Open scanner ─────────────────────────────────────────
  trigger.addEventListener('click', () => {
    document.getElementById('sv-scan-modal').classList.add('sv-open');
    startCamera();
  });

  // ── Close scanner ────────────────────────────────────────
  window.svScanClose = function() {
    document.getElementById('sv-scan-modal').classList.remove('sv-open');
    stopCamera();
    resetScan();
  };

  // ── Start webcam ─────────────────────────────────────────
  async function startCamera() {
    setStatus('yellow', 'Requesting camera access...');
    try {
      cameraStream = await navigator.mediaDevices.getUserMedia({
        video: { facingMode: 'environment', width: { ideal: 1280 } }
      });
      video.srcObject = cameraStream;
      await video.play();
      setStatus('green', 'Camera ready — hold your ID card in the frame and click CAPTURE');
      capBtn.disabled = false;
    } catch (err) {
      setStatus('red', 'Camera denied: ' + err.message + '. You can enter details manually.');
    }
  }

  function stopCamera() {
    cameraStream?.getTracks().forEach(t => t.stop());
    cameraStream = null;
  }

  // ── Capture frame and send to OCR pipeline ───────────────
  window.svCapture = async function() {
    if (isBusy || !cameraStream) return;

    // Snapshot from video
    canvas.width  = video.videoWidth  || 1280;
    canvas.height = video.videoHeight || 720;
    canvas.getContext('2d').drawImage(video, 0, 0);
    const imageB64 = canvas.toDataURL('image/jpeg', 0.85);

    isBusy = true;
    capBtn.disabled = true;
    retBtn.style.display = 'inline-flex';

    proc.classList.add('sv-show');
    ptxt.textContent = 'RUNNING OPENCV + OCR...';
    setStatus('yellow', 'Analyzing ID card with AI...');

    try {
      ptxt.textContent = 'GEMINI AI EXTRACTING FIELDS...';
      const res  = await fetch(SCAN_API, {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify({ image_b64: imageB64 }),
      });
      const data = await res.json();

      proc.classList.remove('sv-show');

      if (data.success) {
        extractedData = data;
        showExtractedFields(data);
        setStatus('green', `✅ Extraction complete! AI confidence: ${data.confidence}%`);
        if (typeof showToast === 'function') {
          showToast('ID card scanned successfully!', 'success');
        }
      } else {
        setStatus('red', data.message || data.error || 'Could not extract data. Please retake.');
      }
    } catch (err) {
      proc.classList.remove('sv-show');
      setStatus('red', 'Server error: ' + err.message + '. Ensure XAMPP Apache is running.');
    } finally {
      isBusy = false;
    }
  };

  // ── Retake photo ─────────────────────────────────────────
  window.svScanRetake = function() {
    resetScan();
    setStatus('green', 'Ready — align your ID card in the frame and click CAPTURE');
  };

  // ── Show extracted fields preview ────────────────────────
  function showExtractedFields(data) {
    const fieldMap = [
      ['sf-name', data.name],
      ['sf-dob',  data.dob],
      ['sf-aa',   data.aadhaar_number],
      ['sf-vid',  data.voter_id],
      ['sf-addr', data.address],
    ];
    fieldMap.forEach(([id, val]) => {
      const el = document.getElementById(id);
      if (el) {
        el.textContent = val || 'Not detected';
        el.classList.toggle('empty', !val);
      }
    });
    fields.classList.add('sv-show');
  }

  // ── Apply fields to registration form ────────────────────
  window.svApplyFields = function() {
    if (!extractedData) return;
    const map = {
      'reg-name':     extractedData.name,
      'reg-dob':      extractedData.dob,
      'reg-aadhaar':  extractedData.aadhaar_number,
      'reg-voter-id': extractedData.voter_id,
      'reg-address':  extractedData.address,
    };
    let filled = 0;
    Object.entries(map).forEach(([id, val]) => {
      if (!val) return;
      const el = document.getElementById(id);
      if (el) {
        el.value = val;
        el.style.borderColor  = 'rgba(0,255,136,0.5)';
        el.style.background   = 'rgba(0,60,30,0.15)';
        filled++;
      }
    });
    svScanClose();
    if (typeof showToast === 'function') {
      showToast(`✅ ${filled} fields auto-filled from your ID card!`, 'success', 4000);
    }
  };

  // ── Helpers ──────────────────────────────────────────────
  function resetScan() {
    capBtn.disabled = false;
    retBtn.style.display = 'none';
    fields.classList.remove('sv-show');
    extractedData = null;
    proc.classList.remove('sv-show');
  }

  function setStatus(color, text) {
    if (cstat) cstat.textContent = text;
    if (cdot)  cdot.className   = 'sv-cam-dot ' + (color || '');
  }

}()); // end scanner IIFE


// ════════════════════════════════════════════════════════════════
//  MODULE 4 — AI ELECTION RESULT ANALYSIS (Admin Dashboard)
//  Only initialises if #sv-ai-panel element exists
// ════════════════════════════════════════════════════════════════
(function initResultAnalysis() {

  const panel = document.getElementById('sv-ai-panel');
  if (!panel) return; // not on result dashboard

  const ANALYSIS_API = '../backend/result_analysis_api.php';
  let currentElType  = 'cm';

  /**
   * svLoadAnalysis(type)
   * Fetches AI analysis for the given election type.
   * Called automatically on page load and by Refresh button.
   *
   * VIVA: "This is RAG — Retrieval-Augmented Generation.
   *        PHP fetches live MySQL data → sends to Gemini →
   *        returns a paragraph of factual AI commentary."
   *
   * @param {string} type - 'cm' (default) or 'pm'
   */
  window.svLoadAnalysis = async function(type) {
    currentElType = type || currentElType;

    const textEl = document.getElementById('sv-ai-text');
    const refBtn = document.getElementById('sv-ai-ref');

    if (!textEl) return;

    // Set loading state
    if (refBtn) refBtn.disabled = true;
    textEl.className = 'sv-ai-text loading';
    textEl.innerHTML = `
      <div class="sv-proc-sp" style="width:20px;height:20px;border-width:2px;margin:0"></div>
      <span>AI is analyzing live election results...</span>
    `;

    try {
      const res  = await fetch(ANALYSIS_API, {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify({ election_type: currentElType }),
      });
      const data = await res.json();

      if (!data.success) throw new Error(data.message || 'Analysis failed');

      textEl.className = 'sv-ai-text';
      // Render AI text (already HTML-safe from PHP)
      textEl.innerHTML = data.ai_analysis;

      const genEl = document.getElementById('sv-ai-gen');
      if (genEl) genEl.style.display = 'block';

      if (data.is_demo) {
        textEl.innerHTML +=
          '<br><small style="opacity:0.35">Add Gemini API key in <code>backend/config.php</code> for real AI analysis.</small>';
      }

    } catch (err) {
      textEl.className = 'sv-ai-text';
      textEl.innerHTML = `
        ⚠️ <strong>Error:</strong> ${err.message}<br>
        <small>Check XAMPP is running and <code>backend/result_analysis_api.php</code> exists.</small>
      `;
    } finally {
      if (refBtn) refBtn.disabled = false;
    }
  };

  // Auto-load on page open
  setTimeout(() => window.svLoadAnalysis('cm'), 900);

}()); // end result analysis IIFE
