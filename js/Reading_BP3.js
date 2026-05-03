// ============================================
// CONFIGURATION
// ============================================
const CONFIG = {    user_id: window.userId,    paket: 'B',
    part: 'Part3-R',
    timerDuration: 15 * 60 // 15 menit
};

// Tambahkan user_id dari PHP (perlu ditambahkan di Reading_AP1.php)
// window.userId akan diset dari PHP

// ============================================
// NAVIGASI SOAL
// ============================================
function buatNavigasi() {
  const navContainer = document.getElementById("nav-buttons");
  if (typeof itemCodes === "undefined") return;

  itemCodes.forEach((itemCode, index) => {
    const btn = document.createElement("button");
    btn.type = "button";
    btn.innerText = index + 14; // Soal dimulai dari nomor 14
    btn.classList.add("nav-btn");
    btn.id = "btn" + itemCode;
    btn.onclick = () => navigasiKeSoal(itemCode);
    navContainer.appendChild(btn);
  });
}

function navigasiKeSoal(itemCode) {
  const item = document.getElementById("item" + itemCode);
  if (!item) return;

  item.scrollIntoView({
    behavior: "smooth",
    block: "center",
  });

  item.style.backgroundColor = "#ffffcc";
  setTimeout(() => {
    item.style.backgroundColor = "";
  }, 2000);
}

// ============================================
// TRACKING JAWABAN
// ============================================
function trackingJawaban() {
  document.querySelectorAll('input[type="radio"]').forEach((radio) => {
    radio.addEventListener("change", function () {
      const btn = document.getElementById("btn" + this.name);
      if (btn) btn.classList.add("answered");
    });
  });

  document.querySelectorAll('input[type="radio"]:checked').forEach((radio) => {
    const btn = document.getElementById("btn" + radio.name);
    if (btn) btn.classList.add("answered");
  });
}

// ============================================
// TIMER TES DENGAN PERSISTENT STATE
// ============================================
function getTimerKey() {
  return `timer_${CONFIG.paket}_${CONFIG.part}_${window.userId || 'default'}`;
}

function saveTimerState(remainingTime) {
  const timerData = {
    remainingTime: remainingTime,
    timestamp: Date.now()
  };
  sessionStorage.setItem(getTimerKey(), JSON.stringify(timerData));
}

function loadTimerState() {
  const saved = sessionStorage.getItem(getTimerKey());
  if (!saved) return null;
  
  try {
    const data = JSON.parse(saved);
    const elapsed = Math.floor((Date.now() - data.timestamp) / 1000);
    const remaining = data.remainingTime - elapsed;
    return remaining > 0 ? remaining : 0;
  } catch (e) {
    return null;
  }
}

function clearTimerState() {
  sessionStorage.removeItem(getTimerKey());
}

function showToast(message, duration = 3000) {
  const toast = document.getElementById("toast");
  if (!toast) return;
  
  toast.textContent = message;
  toast.style.display = "block";
  toast.style.opacity = "1";

  setTimeout(() => {
    toast.style.opacity = "0";
    setTimeout(() => (toast.style.display = "none"), 500);
  }, duration);
}

function startTestTimer(duration) {
  // Cek apakah ada timer yang tersimpan
  const savedTime = loadTimerState();
  let timer = savedTime !== null ? savedTime : duration;
  
  const timerDisplay = document.createElement('div');
  timerDisplay.id = 'test-timer';
  timerDisplay.style.cssText = `
    position: fixed;
    bottom: 20px;
    right: 20px;
    background: #007bff;
    color: white;
    padding: 12px 20px;
    border-radius: 8px;
    z-index: 999999;
    font-weight: bold;
    font-size: 16px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    transition: background 0.3s ease;
  `;
  document.body.appendChild(timerDisplay);

  function updateTimer() {
    const minutes = Math.floor(timer / 60);
    const seconds = timer % 60;

    let color = '#007bff';
    if (timer < 300) color = '#ffc107';
    if (timer < 60) color = '#dc3545';

    timerDisplay.style.background = color;
    timerDisplay.textContent = `⏱️ ${minutes}:${seconds.toString().padStart(2, '0')}`;

    if (timer <= 0) {
      clearInterval(interval);
      clearTimerState();
      timerDisplay.textContent = '⏰ Waktu habis!';
      timerDisplay.style.background = '#dc3545';
      
      showToast('⏰ Waktu tes telah habis! Jawaban akan disimpan otomatis.', 5000);
      
      // Auto-submit form
      setTimeout(() => {
        autoSubmitForm();
      }, 2000);
      return;
    }

    saveTimerState(timer);
    timer--;
  }

  updateTimer();
  const interval = setInterval(updateTimer, 1000);
  
  // Simpan interval ID untuk dibersihkan nanti
  window.timerInterval = interval;
}

// ============================================
// AUTO SUBMIT FUNCTION
// ============================================
async function autoSubmitForm() {
  const form = document.querySelector('form');
  if (!form) return;
  
  // IMPORTANT: Disable security checks BEFORE form submission
  // This prevents false cheating violations during auto-submit
  if (typeof window.finishExam === 'function') {
    window.finishExam();
  }
  
  // Disable all buttons to prevent double submit
  const buttons = form.querySelectorAll('button');
  buttons.forEach(btn => btn.disabled = true);

  // Tambahkan hidden input untuk menandai auto-submit
  const autoSubmitInput = document.createElement('input');
  autoSubmitInput.type = 'hidden';
  autoSubmitInput.name = 'auto_submit';
  autoSubmitInput.value = 'true';
  form.appendChild(autoSubmitInput);

  // Kirim form via AJAX
  try {
    const formData = new FormData(form);
    const response = await fetch(form.action, {
      method: 'POST',
      body: formData,
      headers: {
        'X-Requested-With': 'XMLHttpRequest'
      }
    });

    if (response.ok) {
      const result = await response.json();
      if (result.success) {
        clearTimerState();
        markPartAsCompleted();
        permanentlyBlockAccess();
        
        showToast('✅ Jawaban berhasil disimpan!', 2000);
        
        setTimeout(() => {
          forceRedirectToDashboard();
        }, 2000);
      } else {
        if (result.already_completed) {
          permanentlyBlockAccess();
          forceRedirectToDashboard();
        } else {
          throw new Error(result.message || 'Gagal menyimpan');
        }
      }
    } else {
      throw new Error('Network response was not ok');
    }
  } catch (error) {
    console.error('Auto-submit error:', error);
    // Fallback ke submit normal
    clearTimerState();
    markPartAsCompleted();
    permanentlyBlockAccess();
    form.submit();
  }
}

// ============================================
// MARK PART AS COMPLETED (Multiple layers)
// ============================================
function markPartAsCompleted() {
  const completedKey = `completed_${CONFIG.paket}_${CONFIG.part}_${window.userId || 'default'}`;
  
  // Layer 1: SessionStorage
  sessionStorage.setItem(completedKey, 'true');
  sessionStorage.setItem(completedKey + '_timestamp', Date.now());
  
  // Layer 2: LocalStorage (backup)
  try {
    localStorage.setItem(completedKey, 'true');
    localStorage.setItem(completedKey + '_timestamp', Date.now());
  } catch (e) {
    console.warn('LocalStorage not available');
  }
  
  // Layer 3: Cookie (tertiary backup)
  document.cookie = `${completedKey}=true; path=/; max-age=86400`;
}

function isPartCompleted() {
  const completedKey = `completed_${CONFIG.paket}_${CONFIG.part}_${window.userId || 'default'}`;
  
  // Check all layers
  const inSession = sessionStorage.getItem(completedKey) === 'true';
  
  let inLocal = false;
  try {
    inLocal = localStorage.getItem(completedKey) === 'true';
  } catch (e) {}
  
  const inCookie = document.cookie.split(';').some(c => c.trim().startsWith(`${completedKey}=true`));
  
  return inSession || inLocal || inCookie;
}

function permanentlyBlockAccess() {
  const blockKey = `blocked_${CONFIG.paket}_${CONFIG.part}_${window.userId || 'default'}`;
  
  sessionStorage.setItem(blockKey, 'permanently');
  try {
    localStorage.setItem(blockKey, 'permanently');
  } catch (e) {}
  
  document.cookie = `${blockKey}=permanently; path=/; max-age=2592000`;
  
  history.pushState(null, '', location.href);
  window.onpopstate = function () {
    history.pushState(null, '', location.href);
    alert('⛔ Anda tidak dapat kembali ke halaman tes yang sudah selesai.');
    forceRedirectToDashboard();
  };
}

function forceRedirectToDashboard() {
  window.location.replace('../../dashboard-PAKET-B.php');
  
  setTimeout(() => {
    window.location.assign('../../dashboard-PAKET-B.php');
  }, 100);
  
  setTimeout(() => {
    window.location.href = '../../dashboard-PAKET-B.php';
  }, 200);
}

// ============================================
// PREVENT BACK NAVIGATION AFTER COMPLETION
// ============================================
function preventBackNavigation() {
  history.pushState(null, null, location.href);
  
  window.addEventListener('popstate', function(event) {
    if (isPartCompleted()) {
      history.pushState(null, null, location.href);
      alert('⛔ Anda tidak dapat kembali ke halaman tes yang sudah selesai.');
      forceRedirectToDashboard();
    } else {
      history.pushState(null, null, location.href);
      const confirmed = confirm('⚠️ Yakin ingin keluar? Timer akan terus berjalan.');
      if (confirmed) {
        forceRedirectToDashboard();
      }
    }
  });
  
  window.addEventListener('keydown', function(e) {
    if (e.altKey && e.keyCode === 37) {
      e.preventDefault();
      alert('⛔ Navigasi kembali tidak diizinkan.');
      return false;
    }
    if (e.keyCode === 8 && !['INPUT', 'TEXTAREA'].includes(e.target.tagName)) {
      e.preventDefault();
      return false;
    }
  });
  
  window.addEventListener('keydown', function(e) {
    if ((e.ctrlKey && e.keyCode === 82) || e.keyCode === 116) {
      if (isPartCompleted()) {
        e.preventDefault();
        alert('⛔ Halaman ini sudah tidak dapat diakses lagi.');
        forceRedirectToDashboard();
        return false;
      }
    }
  });
}

// ============================================
// CHECK IF USER SHOULD BE HERE
// ============================================
function checkAccess() {
  if (isPartCompleted()) {
    alert('⛔ Tes ini sudah selesai dikerjakan.');
    forceRedirectToDashboard();
    return false;
  }
  return true;
}

// ============================================
// CONTINUOUS ACCESS CHECK
// ============================================
async function checkServerCompletion() {
  try {
    const response = await fetch(
      `../../service/check_completion.php?paket=${CONFIG.paket}&part=${CONFIG.part}&ts=${Date.now()}`,
      {
        method: 'GET',
        headers: {
          'Cache-Control': 'no-cache, no-store, must-revalidate',
          'Pragma': 'no-cache',
          'Expires': '0'
        }
      }
    );
    
    if (response.ok) {
      const data = await response.json();
      if (data.completed) {
        markPartAsCompleted();
        return true;
      }
    }
  } catch (error) {
    console.error('Error checking completion:', error);
  }
  return false;
}

function startAccessMonitoring() {
  checkServerCompletion().then(completed => {
    if (completed) {
      alert('⛔ Tes ini sudah selesai dikerjakan.');
      permanentlyBlockAccess();
      forceRedirectToDashboard();
    }
  });
  
  const monitoringInterval = setInterval(async function() {
    if (isPartCompleted()) {
      clearInterval(monitoringInterval);
      alert('⛔ Tes ini sudah selesai dikerjakan.');
      permanentlyBlockAccess();
      forceRedirectToDashboard();
      return;
    }
    
    const completed = await checkServerCompletion();
    if (completed) {
      clearInterval(monitoringInterval);
      alert('⛔ Tes ini sudah selesai dikerjakan.');
      permanentlyBlockAccess();
      forceRedirectToDashboard();
    }
  }, 2000);
  
  window.monitoringInterval = monitoringInterval;
}

// ============================================
// VISIBILITY CHANGE DETECTION
// ============================================
function setupVisibilityMonitoring() {
  document.addEventListener('visibilitychange', function() {
    if (!document.hidden && isPartCompleted()) {
      alert('⛔ Tes ini sudah selesai dikerjakan.');
      forceRedirectToDashboard();
    }
  });
}

// ============================================
// SETUP EVENT LISTENERS
// ============================================
function initPage() {
  // Cek akses pertama kali
  if (!checkAccess()) return;
  
  // Setup all protection layers
  preventBackNavigation();
  startAccessMonitoring();
  setupVisibilityMonitoring();
  
  // Prevent page unload during active test
  window.addEventListener('beforeunload', function(e) {
    if (!isPartCompleted()) {
      const message = 'Apakah Anda yakin ingin meninggalkan halaman? Timer akan terus berjalan.';
      e.returnValue = message;
      return message;
    }
  });

  // Navigasi & Setup
  buatNavigasi();
  trackingJawaban();

  // Mulai Timer
  startTestTimer(CONFIG.timerDuration);
}

// Fungsi untuk finish exam (dipanggil saat form submit manual)
window.finishExam = function() {
  clearTimerState();
  markPartAsCompleted();
  permanentlyBlockAccess();
  
  if (window.timerInterval) {
    clearInterval(window.timerInterval);
  }
  
  if (window.monitoringInterval) {
    clearInterval(window.monitoringInterval);
  }
  
  return true;
};

// Cleanup saat page unload
window.addEventListener('beforeunload', function() {
  if (isPartCompleted()) {
    if (window.timerInterval) {
      clearInterval(window.timerInterval);
    }
    if (window.monitoringInterval) {
      clearInterval(window.monitoringInterval);
    }
  }
});

window.addEventListener('unload', function() {
  if (isPartCompleted()) {
    permanentlyBlockAccess();
  }
});

// Prevent back/forward cache (bfcache)
window.addEventListener('pageshow', function(event) {
  if (event.persisted) {
    if (isPartCompleted()) {
      alert('⛔ Tes ini sudah selesai dikerjakan.');
      forceRedirectToDashboard();
    } else {
      window.location.reload();
    }
  }
});

// Run initPage when DOM is ready
document.addEventListener("DOMContentLoaded", initPage);