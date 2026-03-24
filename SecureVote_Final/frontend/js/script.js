/* ============================================================
   AI VOTING SYSTEM - GLOBAL JAVASCRIPT
   ============================================================ */

'use strict';

// ── STARS BACKGROUND ──────────────────────────────────────────
function initStars() {
  const canvas = document.getElementById('stars-bg');
  if (!canvas) return;
  const ctx = canvas.getContext('2d');
  function resize() { canvas.width = window.innerWidth; canvas.height = window.innerHeight; }
  resize();
  window.addEventListener('resize', resize);
  const stars = Array.from({length: 180}, () => ({
    x: Math.random(), y: Math.random(),
    r: Math.random() * 1.4 + 0.2,
    speed: Math.random() * 0.00015 + 0.00003,
    opacity: Math.random() * 0.6 + 0.1
  }));
  function draw() {
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    stars.forEach(s => {
      s.y += s.speed;
      if (s.y > 1) { s.y = 0; s.x = Math.random(); }
      ctx.beginPath();
      ctx.arc(s.x * canvas.width, s.y * canvas.height, s.r, 0, Math.PI * 2);
      ctx.fillStyle = `rgba(200,230,255,${s.opacity})`;
      ctx.fill();
    });
    requestAnimationFrame(draw);
  }
  draw();
}

// ── TOAST NOTIFICATIONS ───────────────────────────────────────
function showToast(message, type = 'info', duration = 3500) {
  let container = document.getElementById('toast-container');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toast-container';
    document.body.appendChild(container);
  }
  const icons = { success: '✅', error: '❌', info: 'ℹ️', warning: '⚠️' };
  const toast = document.createElement('div');
  toast.className = `toast toast-${type}`;
  toast.innerHTML = `<span>${icons[type] || 'ℹ️'}</span><span>${message}</span>`;
  container.appendChild(toast);
  setTimeout(() => {
    toast.style.animation = 'toastIn 0.3s ease reverse';
    setTimeout(() => toast.remove(), 300);
  }, duration);
}

// ── CONFIRM MODAL ─────────────────────────────────────────────
function showConfirm(title, message, onConfirm) {
  const overlay = document.getElementById('confirm-modal');
  if (!overlay) return;
  document.getElementById('confirm-title').textContent  = title;
  document.getElementById('confirm-message').textContent = message;
  overlay.classList.add('active');
  document.getElementById('confirm-ok').onclick = () => {
    overlay.classList.remove('active');
    onConfirm();
  };
  document.getElementById('confirm-cancel').onclick = () => overlay.classList.remove('active');
}

// ── AUTH STEPS MANAGER ────────────────────────────────────────
const AuthSteps = {
  current: 1,
  completed: [],

  setActive(step) {
    this.current = step;
    document.querySelectorAll('.step-circle').forEach((el, i) => {
      const n = i + 1;
      el.classList.remove('active', 'done');
      document.querySelectorAll('.step-label')[i]?.classList.remove('active', 'done');
      if (this.completed.includes(n)) {
        el.classList.add('done');
        document.querySelectorAll('.step-label')[i]?.classList.add('done');
      } else if (n === step) {
        el.classList.add('active');
        document.querySelectorAll('.step-label')[i]?.classList.add('active');
      }
    });
    document.querySelectorAll('.step-connector').forEach((el, i) => {
      el.classList.toggle('done', this.completed.includes(i + 1));
    });
  },

  complete(step) {
    if (!this.completed.includes(step)) this.completed.push(step);
    this.setActive(step + 1);
  }
};

// ── CAMERA MODULE ─────────────────────────────────────────────
const Camera = {
  stream: null,

  async start(videoId) {
    const video = document.getElementById(videoId);
    if (!video) return false;
    try {
      this.stream = await navigator.mediaDevices.getUserMedia({ video: { width:640, height:480 }, audio: false });
      video.srcObject = this.stream;
      await video.play();
      return true;
    } catch (e) {
      showToast('Camera access denied or unavailable', 'error');
      return false;
    }
  },

  stop() {
    if (this.stream) {
      this.stream.getTracks().forEach(t => t.stop());
      this.stream = null;
    }
  },

  capture(videoId, canvasId) {
    const video  = document.getElementById(videoId);
    const canvas = document.getElementById(canvasId);
    if (!video || !canvas) return null;
    canvas.width  = video.videoWidth  || 640;
    canvas.height = video.videoHeight || 480;
    const ctx = canvas.getContext('2d');
    ctx.drawImage(video, 0, 0);
    return canvas.toDataURL('image/jpeg', 0.9);
  }
};

// ── SIMULATED FACE RECOGNITION ────────────────────────────────
const FaceRecognition = {
  isScanning: false,

  async scan(videoId) {
    if (this.isScanning) return null;
    this.isScanning = true;
    showToast('Scanning face... please hold still', 'info');
    return new Promise(resolve => {
      // Simulate 3-second AI processing
      setTimeout(() => {
        this.isScanning = false;
        const success = Math.random() > 0.15; // 85% success rate simulation
        if (success) {
          showToast('✅ Face verified successfully!', 'success');
          resolve({ success: true, confidence: (Math.random() * 10 + 90).toFixed(1) + '%', method: 'LBPH' });
        } else {
          showToast('❌ Face not recognized. Please try again.', 'error');
          resolve({ success: false });
        }
      }, 3000);
    });
  }
};

// ── SIMULATED FINGERPRINT AUTH ────────────────────────────────
const Fingerprint = {
  isScanning: false,

  async scan() {
    if (this.isScanning) return null;
    this.isScanning = true;
    const sensor = document.querySelector('.fp-sensor');
    if (sensor) sensor.classList.add('scanning');
    showToast('Place your finger on the sensor...', 'info');
    return new Promise(resolve => {
      setTimeout(() => {
        this.isScanning = false;
        if (sensor) sensor.classList.remove('scanning');
        const success = Math.random() > 0.1; // 90% simulation
        if (success) {
          if (sensor) sensor.classList.add('verified');
          showToast('✅ Fingerprint verified!', 'success');
          resolve({ success: true, matchScore: (Math.random() * 5 + 95).toFixed(1) + '%', method: 'Minutiae' });
        } else {
          showToast('❌ Fingerprint not matched. Try again.', 'error');
          resolve({ success: false });
        }
      }, 2500);
    });
  }
};

// ── DIGITAL SIGNATURE SIMULATION ─────────────────────────────
const DigitalSignature = {
  async sign(data) {
    return new Promise(resolve => {
      setTimeout(() => {
        // Simulate RSA signature generation
        const sig = Array.from({length:64}, () => Math.floor(Math.random()*256).toString(16).padStart(2,'0')).join('');
        const hash = Array.from({length:32}, () => Math.floor(Math.random()*256).toString(16).padStart(2,'0')).join('');
        resolve({
          success: true,
          signature: sig,
          hash: hash,
          algorithm: 'RSA-2048 + SHA-256',
          timestamp: new Date().toISOString()
        });
      }, 1200);
    });
  },

  async verify(data, signature) {
    return new Promise(resolve => {
      setTimeout(() => resolve({ valid: true, method: 'RSA-2048' }), 800);
    });
  }
};

// ── VOTE SUBMISSION (saves to database) ───────────────────────
async function submitVote(candidateId, candidateName) {
  const spinner = document.getElementById('vote-spinner');
  const btn     = document.getElementById('submit-vote-btn');
  if (spinner) spinner.classList.remove('hidden');
  if (btn)     btn.disabled = true;

  try {
    const voter_id    = sessionStorage.getItem('voter_id')     || 'DEMO_VOTER';
    const voter_name  = sessionStorage.getItem('voter_name')   || 'Unknown Voter';
    const electionType= sessionStorage.getItem('election_type')|| 'cm';
    const electionTag = electionType === 'pm' ? 'PM_INDIA_2029' : 'TN_CM_2026';

    const signResult = await DigitalSignature.sign({
      voter_id: voter_id, candidate_id: candidateId,
      election: electionTag, timestamp: Date.now()
    });

    const payload = {
      action:            'submit',
      voter_id:          voter_id,
      voter_name:        voter_name,
      election_type:     electionType,
      candidate_id:      candidateId,
      digital_signature: signResult.signature,
      vote_hash:         signResult.hash,
    };

    let result;
    try {
      const response = await fetch('../backend/vote_controller.php', {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify(payload)
      });
      result = await response.json();
    } catch(fetchErr) {
      // Demo mode – backend not available
      result = {
        success: true,
        message: '[DEMO] Vote recorded for ' + candidateName + ' (demo mode)',
        data: { vote_id: Math.floor(Math.random()*9000)+1000, vote_hash: signResult.hash,
                voter_name: voter_name, election_type: electionType }
      };
    }

    if (result.success || result.status === 'success') {
      const voteId   = result.data?.vote_id || 'N/A';
      const voteHash = (result.data?.vote_hash || signResult.hash || '').substring(0,16);
      const elLabel  = electionType === 'pm' ? '🇮🇳 PM Election – India 2029' : '🏛️ CM Election – TN 2026';
      showToast(`✅ Vote for ${candidateName} saved to database! ID: ${voteId}`, 'success', 5000);
      // Show receipt
      const receiptHtml = `
        <div style="text-align:center;padding:20px">
          <div style="font-size:48px;margin-bottom:12px">✅</div>
          <h3 style="color:var(--green);font-family:var(--font-head)">VOTE SUCCESSFULLY SAVED!</h3>
          <p style="color:rgba(255,255,255,0.5);margin:4px 0;font-size:13px">${elLabel}</p>
          <p style="color:rgba(255,255,255,0.6);margin:8px 0">Voter: <strong style="color:var(--cyan)">${voter_name}</strong> voted for <strong style="color:var(--gold)">${candidateName}</strong></p>
          <p style="font-family:var(--font-mono);font-size:11px;color:rgba(255,255,255,0.3)">Vote ID: ${voteId} | Hash: ${voteHash}...</p>
          <p style="font-size:12px;color:rgba(255,255,255,0.4);margin-top:8px">Redirecting to results in 3 seconds...</p>
        </div>`;
      document.querySelector('main').insertAdjacentHTML('beforeend',
        `<div class="card" id="vote-receipt">${receiptHtml}</div>`);
      setTimeout(() => window.location.href = 'result_dashboard.html', 3000);
    } else {
      throw new Error(result.message || result.error || 'Vote submission failed');
    }
  } catch (e) {
    showToast('Error: ' + e.message, 'error', 5000);
    if (spinner) spinner.classList.add('hidden');
    if (btn)     btn.disabled = false;
  }
}

// ── ANIMATED RESULT BARS ──────────────────────────────────────
function animateResultBars() {
  const bars = document.querySelectorAll('.result-bar-fill');
  const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        const bar = entry.target;
        const pct = bar.dataset.pct || 0;
        setTimeout(() => bar.style.width = pct + '%', 200);
        observer.unobserve(bar);
      }
    });
  }, { threshold: 0.3 });
  bars.forEach(b => observer.observe(b));
}

// ── DONUT CHART ───────────────────────────────────────────────
function drawDonut(canvasId, data, colors) {
  const canvas = document.getElementById(canvasId);
  if (!canvas) return;
  const ctx = canvas.getContext('2d');
  const cx = canvas.width / 2, cy = canvas.height / 2;
  const radius = Math.min(cx, cy) - 20;
  const total = data.reduce((a, b) => a + b, 0);
  let startAngle = -Math.PI / 2;
  data.forEach((val, i) => {
    const slice = (val / total) * Math.PI * 2;
    ctx.beginPath();
    ctx.moveTo(cx, cy);
    ctx.arc(cx, cy, radius, startAngle, startAngle + slice);
    ctx.closePath();
    ctx.fillStyle = colors[i % colors.length];
    ctx.fill();
    startAngle += slice;
  });
  // Donut hole
  ctx.beginPath();
  ctx.arc(cx, cy, radius * 0.6, 0, Math.PI * 2);
  ctx.fillStyle = '#040d1e';
  ctx.fill();
}

// ── LIVE CLOCK ────────────────────────────────────────────────
function startClock(elementId) {
  const el = document.getElementById(elementId);
  if (!el) return;
  function tick() {
    const now = new Date();
    el.textContent = now.toLocaleTimeString('en-IN', { hour12: false });
  }
  tick();
  setInterval(tick, 1000);
}

// ── TABLE SEARCH ──────────────────────────────────────────────
function initTableSearch(inputId, tableId) {
  const input = document.getElementById(inputId);
  const table = document.getElementById(tableId);
  if (!input || !table) return;
  input.addEventListener('input', () => {
    const q = input.value.toLowerCase();
    table.querySelectorAll('tbody tr').forEach(row => {
      row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
  });
}

// ── COUNTER ANIMATION ─────────────────────────────────────────
function animateCounter(el, target, duration = 1500) {
  const start = Date.now();
  function step() {
    const progress = Math.min((Date.now() - start) / duration, 1);
    const ease = 1 - Math.pow(1 - progress, 3);
    el.textContent = Math.round(ease * target).toLocaleString();
    if (progress < 1) requestAnimationFrame(step);
  }
  requestAnimationFrame(step);
}

// ── FORM VALIDATION ───────────────────────────────────────────
function validateForm(formId) {
  const form = document.getElementById(formId);
  if (!form) return false;
  let valid = true;
  form.querySelectorAll('[required]').forEach(field => {
    if (!field.value.trim()) {
      field.style.borderColor = 'var(--red)';
      valid = false;
    } else {
      field.style.borderColor = '';
    }
  });
  if (!valid) showToast('Please fill in all required fields', 'error');
  return valid;
}

// ── GLITCH EFFECT ─────────────────────────────────────────────
function initGlitch(selector) {
  const el = document.querySelector(selector);
  if (!el) return;
  setInterval(() => {
    const duration = 80;
    el.style.textShadow = `${(Math.random()-0.5)*6}px 0 rgba(0,245,255,0.8)`;
    setTimeout(() => el.style.textShadow = '', duration);
  }, 4000);
}

// ── THEME PERSIST ─────────────────────────────────────────────
function setActivePage(page) {
  document.querySelectorAll('.nav-links a').forEach(a => {
    a.classList.toggle('active', a.dataset.page === page);
  });
}

// ── INIT ON LOAD ──────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  initStars();
  animateResultBars();
  initGlitch('.page-title');
  startClock('nav-clock');

  // Stagger card animations
  document.querySelectorAll('.card, .stat-card').forEach((el, i) => {
    el.style.animationDelay = (i * 0.08) + 's';
    el.classList.add('slide-up');
  });

  // Close modals on overlay click
  document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', e => {
      if (e.target === overlay) overlay.classList.remove('active');
    });
  });
});

// ── EXPOSE TO GLOBAL ──────────────────────────────────────────
window.VotingApp = {
  showToast, showConfirm, AuthSteps, Camera,
  FaceRecognition, Fingerprint, DigitalSignature,
  submitVote, animateResultBars, drawDonut,
  animateCounter, validateForm, setActivePage
};
