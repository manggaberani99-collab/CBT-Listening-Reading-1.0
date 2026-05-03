// ============================================
// HELPER FUNCTIONS
// ============================================

// Format waktu ke MM:SS
function formatWaktu(detik) {
  const m = String(Math.floor(detik / 60)).padStart(2, "0");
  const s = String(Math.floor(detik % 60)).padStart(2, "0");
  return `${m}:${s}`;
}

// Disable semua tombol audio kecuali yang sedang diputar
function disableAllAudioButtons(exceptGroupId = null) {
  if (exceptGroupId !== "instruction") {
    instruksiAudio.button.disabled = true;
  }

  document.querySelectorAll(".play-btn").forEach((btn) => {
    if (exceptGroupId === null || btn.dataset.group !== exceptGroupId) {
      btn.disabled = true;
    }
  });
}

// Enable kembali tombol audio sesuai dengan state masing-masing
function enableAudioButtons() {
  if (!instruksiAudio.sudahDiputar) {
    instruksiAudio.button.disabled = false;
  }

  if (instruksiAudio.selesai) {
    document.querySelectorAll(".play-btn").forEach((btn) => {
      const groupId = btn.dataset.group;
      const state = audioStates[groupId];
      const playNumber = parseInt(btn.dataset.play);

      if (playNumber === 1 && state.playCount < 1) {
        btn.disabled = false;
      } else if (playNumber === 2 && state.playCount === 1) {
        btn.disabled = false;
      }
    });
  }
}

// Update tampilan sisa pemutaran
function updateInfoPemutaran(groupId) {
  const state = audioStates[groupId];
  const sisa = CONFIG.maxPlays - state.playCount;

  if (sisa > 0) {
    state.infoDisplay.innerHTML = `🎧 Sisa pemutaran: <strong>${sisa}/${CONFIG.maxPlays}</strong>`;
    state.infoDisplay.classList.remove("audio-limit-warning");
  } else {
    state.infoDisplay.innerHTML = `🎧 Batas pemutaran habis ⛔️`;
    state.infoDisplay.classList.add("audio-limit-warning");
  }
}

function showToast(message, duration = 3000) {
  const toast = document.getElementById("toast");
  toast.textContent = message;
  toast.style.display = "block";
  toast.style.opacity = "1";

  setTimeout(() => {
    toast.style.opacity = "0";
    setTimeout(() => (toast.style.display = "none"), 500);
  }, duration);
}

function aktifkanAudioSoal() {
  if (instruksiAudio.selesai) return;

  instruksiAudio.selesai = true;

  enableAudioButtons();

  Object.keys(audioStates).forEach((groupId) => {
    updateInfoPemutaran(groupId);
  });

  showToast("Instruksi selesai. Anda dapat memutar audio soal.");
}

// ============================================
// FUNGSI LOG AUDIO KE DATABASE
// ============================================
async function logAudioPlay(audioType) {
  try {
    const formData = new FormData();
    formData.append("paket", CONFIG.paket);
    formData.append("part", CONFIG.part);
    formData.append("audio_type", audioType);

    const response = await fetch(CONFIG.handlerUrl, {
      method: "POST",
      body: formData,
    });

    const result = await response.json();

    if (!result.success) {
      console.error("Gagal menyimpan log audio:", result.message);
      return false;
    }

    console.log("Audio log berhasil:", result);
    return true;
  } catch (error) {
    console.error("Error saat menyimpan log audio:", error);
    return false;
  }
}

// ============================================
// NAVIGASI SOAL
// ============================================
function buatNavigasi() {
  const navContainer = document.getElementById("nav-buttons");
  if (typeof itemCodes === "undefined") return;

  itemCodes.forEach((itemCode, index) => {
    const btn = document.createElement("button");
    btn.type = "button";
    btn.innerText = index + 28; // Soal dimulai dari 28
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
  return `timer_${CONFIG.paket}_${CONFIG.part}_${window.userId}`;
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
        
        // Show success message
        showToast('✅ Jawaban berhasil disimpan!', 2000);
        
        // Wait a bit then redirect
        setTimeout(() => {
          forceRedirectToDashboard();
        }, 2000);
      } else {
        if (result.already_completed) {
          // Sudah completed sebelumnya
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
  const completedKey = `completed_${CONFIG.paket}_${CONFIG.part}_${window.userId}`;
  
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
  document.cookie = `${completedKey}=true; path=/; max-age=86400`; // 24 hours
}

function isPartCompleted() {
  const completedKey = `completed_${CONFIG.paket}_${CONFIG.part}_${window.userId}`;
  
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
  const blockKey = `blocked_${CONFIG.paket}_${CONFIG.part}_${window.userId}`;
  
  // Set multiple flags
  sessionStorage.setItem(blockKey, 'permanently');
  try {
    localStorage.setItem(blockKey, 'permanently');
  } catch (e) {}
  
  // Set cookie with longer expiry
  document.cookie = `${blockKey}=permanently; path=/; max-age=2592000`; // 30 days
  
  // Disable back button permanently
  history.pushState(null, '', location.href);
  window.onpopstate = function () {
    history.pushState(null, '', location.href);
    alert('⛔ Anda tidak dapat kembali ke halaman tes yang sudah selesai.');
    forceRedirectToDashboard();
  };
}

function forceRedirectToDashboard() {
  // Multiple redirect methods for better compatibility
  
  // Method 1: Replace (prevents back)
  window.location.replace('../../dashboard-PAKET-B.php');
  
  // Method 2: Assign (fallback)
  setTimeout(() => {
    window.location.assign('../../dashboard-PAKET-B.php');
  }, 100);
  
  // Method 3: href (last resort)
  setTimeout(() => {
    window.location.href = '../../dashboard-PAKET-B.php';
  }, 200);
}

// ============================================
// PREVENT BACK NAVIGATION AFTER COMPLETION
// ============================================
function preventBackNavigation() {
  // Push state untuk mencegah kembali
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
  
  // Prevent back navigation with keyboard shortcuts
  window.addEventListener('keydown', function(e) {
    // Alt + Left Arrow (back)
    if (e.altKey && e.keyCode === 37) {
      e.preventDefault();
      alert('⛔ Navigasi kembali tidak diizinkan.');
      return false;
    }
    // Backspace (back in some browsers)
    if (e.keyCode === 8 && !['INPUT', 'TEXTAREA'].includes(e.target.tagName)) {
      e.preventDefault();
      return false;
    }
  });
  
  // Prevent refresh attempts
  window.addEventListener('keydown', function(e) {
    // Ctrl+R or F5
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
  // Jika part sudah completed, redirect ke dashboard
  if (isPartCompleted()) {
    alert('⛔ Tes ini sudah selesai dikerjakan.');
    forceRedirectToDashboard();
    return false;
  }
  return true;
}

// ============================================
// CONTINUOUS ACCESS CHECK (Aggressive monitoring)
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
  // Check immediately on load
  checkServerCompletion().then(completed => {
    if (completed) {
      alert('⛔ Tes ini sudah selesai dikerjakan.');
      permanentlyBlockAccess();
      forceRedirectToDashboard();
    }
  });
  
  // AGGRESSIVE: Check every 2 seconds
  const monitoringInterval = setInterval(async function() {
    // Check sessionStorage first (fastest)
    if (isPartCompleted()) {
      clearInterval(monitoringInterval);
      alert('⛔ Tes ini sudah selesai dikerjakan.');
      permanentlyBlockAccess();
      forceRedirectToDashboard();
      return;
    }
    
    // Then check server (in case of multi-tab or external completion)
    const completed = await checkServerCompletion();
    if (completed) {
      clearInterval(monitoringInterval);
      alert('⛔ Tes ini sudah selesai dikerjakan.');
      permanentlyBlockAccess();
      forceRedirectToDashboard();
    }
  }, 2000); // Check every 2 seconds
  
  // Store interval for cleanup
  window.monitoringInterval = monitoringInterval;
}

// ============================================
// VISIBILITY CHANGE DETECTION
// ============================================
function setupVisibilityMonitoring() {
  document.addEventListener('visibilitychange', function() {
    if (!document.hidden && isPartCompleted()) {
      // User came back to a completed test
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

  // Event Listener: Audio Instruksi
  instruksiAudio.button.addEventListener("click", async function () {
    if (instruksiAudio.sudahDiputar) {
      alert("Instruksi sudah diputar.");
      return;
    }

    disableAllAudioButtons("instruction");

    const logSuccess = await logAudioPlay("instruction");

    if (!logSuccess) {
      alert("Gagal menyimpan log audio. Silakan coba lagi.");
      enableAudioButtons();
      return;
    }

    instruksiAudio.element.currentTime = 0;
    instruksiAudio.element.play();
    instruksiAudio.button.disabled = true;
    instruksiAudio.sudahDiputar = true;

    instruksiAudio.button.textContent = "✓ Instruction Played";
    instruksiAudio.button.style.backgroundColor = "#28a745";
    instruksiAudio.button.style.color = "white";
  });

  instruksiAudio.element.addEventListener("timeupdate", () => {
    const current = formatWaktu(instruksiAudio.element.currentTime);
    const duration = formatWaktu(instruksiAudio.element.duration);
    instruksiAudio.timeDisplay.textContent = `${current} / ${duration}`;
  });

  instruksiAudio.element.addEventListener("loadedmetadata", () => {
    const duration = formatWaktu(instruksiAudio.element.duration);
    instruksiAudio.timeDisplay.textContent = `00:00 / ${duration}`;
  });

  instruksiAudio.element.addEventListener("ended", () => {
    aktifkanAudioSoal();
    enableAudioButtons();
  });

  // Event Listener: Audio Soal Buttons
  document.querySelectorAll(".play-btn").forEach((button) => {
    button.addEventListener("click", async function () {
      const groupId = this.dataset.group;
      const messageName = this.dataset.message;
      const state = audioStates[groupId];

      if (!instruksiAudio.selesai) {
        alert("Harap dengarkan instruksi terlebih dahulu.");
        return;
      }

      if (state.playCount >= CONFIG.maxPlays) {
        alert("Batas pemutaran audio telah habis.");
        return;
      }

      disableAllAudioButtons(groupId);

      const activeWrapCard = this.closest(".wrap-card");
      if (activeWrapCard) {
        activeWrapCard.classList.add("playing");
      }

      const logSuccess = await logAudioPlay(messageName);

      if (!logSuccess) {
        alert("Gagal menyimpan log audio. Silakan coba lagi.");
        if (activeWrapCard) {
          activeWrapCard.classList.remove("playing");
        }
        enableAudioButtons();
        return;
      }

      this.disabled = true;
      state.playCount++;
      updateInfoPemutaran(groupId);

      state.element.currentTime = 0;
      state.element.play();
    });
  });

  // Setup event untuk setiap audio soal
  Object.keys(audioStates).forEach((groupId) => {
    const state = audioStates[groupId];

    state.element.addEventListener("timeupdate", () => {
      const current = formatWaktu(state.element.currentTime);
      const duration = formatWaktu(state.element.duration);
      state.timeDisplay.textContent = `${current} / ${duration}`;
    });

    state.element.addEventListener("loadedmetadata", () => {
      const duration = formatWaktu(state.element.duration);
      state.timeDisplay.textContent = `00:00 / ${duration}`;
    });

    state.element.addEventListener("ended", () => {
      const buttons = document.querySelectorAll(
        `.play-btn[data-group="${groupId}"]`
      );

      if (state.playCount === 1) {
        buttons.forEach((btn) => {
          if (btn.dataset.play === "2") btn.disabled = false;
        });
      } else if (state.playCount >= CONFIG.maxPlays) {
        buttons.forEach((btn) => (btn.disabled = true));
        state.warningDisplay.style.display = "block";
      }

      document.querySelectorAll(".wrap-card").forEach((card) => {
        card.classList.remove("playing");
      });

      enableAudioButtons();
    });
  });

  // Navigasi & Setup
  buatNavigasi();
  trackingJawaban();

  if (instruksiAudio.selesai) {
    enableAudioButtons();
    Object.keys(audioStates).forEach((groupId) => {
      updateInfoPemutaran(groupId);
    });
  }

  // ============================================
  // MULAI TIMER - 15 MENIT UNTUK LISTENING PART 3
  // ============================================
  startTestTimer(15 * 60); // 15 menit = 900 detik
}

// Fungsi untuk finish exam (dipanggil saat form submit manual)
window.finishExam = function() {
  // Clean up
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
  // Jangan clear timer state saat unload, biarkan tersimpan untuk reload
  // Kecuali jika part sudah completed
  if (isPartCompleted()) {
    if (window.timerInterval) {
      clearInterval(window.timerInterval);
    }
    if (window.monitoringInterval) {
      clearInterval(window.monitoringInterval);
    }
  }
});

// Prevent page unload if test is completed
window.addEventListener('unload', function() {
  if (isPartCompleted()) {
    permanentlyBlockAccess();
  }
});

// Prevent back/forward cache (bfcache)
window.addEventListener('pageshow', function(event) {
  if (event.persisted) {
    // Page was loaded from cache
    if (isPartCompleted()) {
      alert('⛔ Tes ini sudah selesai dikerjakan.');
      forceRedirectToDashboard();
    } else {
      // Force reload to get fresh data
      window.location.reload();
    }
  }
});

// Run initPage when DOM is ready
document.addEventListener("DOMContentLoaded", initPage);