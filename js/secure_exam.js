/**
 * secure_exam.js - ENHANCED VERSION
 * 
 * Maximum Security Implementation for Exam Pages
 * Features:
 * - DevTools Detection (F12, Inspect Element)
 * - Extension Detection & Blocking
 * - Screenshot Prevention
 * - Screen Recording Detection
 * - Virtual Machine Detection
 * - Multiple Monitor Detection
 * - Advanced Anti-Cheat Mechanisms
 */

(function() {
    'use strict';
    
    // ============================================
    // CONFIGURATION
    // ============================================
    const CONFIG_SECURITY = {
        CHECK_INTERVAL: 1000,
        DEVTOOLS_CHECK_INTERVAL: 500,
        EXTENSION_CHECK_INTERVAL: 2000,
        MAX_VIOLATIONS: 3,
        ENABLE_SCREENSHOT_BLOCK: true,
        ENABLE_SCREEN_RECORDING_DETECT: true,
        ENABLE_VM_DETECTION: true,
        ENABLE_MULTI_MONITOR_DETECT: true
    };

    const FULLSCREEN_MSG = `
        <div style="text-align: center; font-family: sans-serif; padding: 20px;">
            <h1>⚠️ Exam Security Mode</h1>
            <p>This exam requires maximum security mode.</p>
            <p><strong>Before starting, please ensure:</strong></p>
            <ul style="text-align: left; display: inline-block; margin: 20px auto;">
                <li>Close all browser extensions</li>
                <li>Close Developer Tools (F12)</li>
                <li>Use only one monitor</li>
                <li>Close all other applications</li>
            </ul>
            <br>
            <button id="btn-enter-fullscreen" style="padding: 15px 30px; font-size: 18px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer;">
                START SECURE EXAM
            </button>
        </div>
    `;

    const VIOLATION_MSG = `
        <div style="text-align: center; font-family: sans-serif; color: #721c24; padding: 20px;">
            <h1 style="font-size: 2rem;">⛔ SECURITY VIOLATION DETECTED</h1>
            <h2 style="margin-bottom: 20px;" id="violation-reason">UNAUTHORIZED ACTIVITY</h2>
            <p style="font-size: 1.1rem; color: #333;" id="violation-detail">
                A security violation has been detected and logged.
            </p>
            <p style="font-size: 0.9rem; color: #666; margin-top: 10px;">
                Violation Count: <strong id="violation-count">0</strong> / 3
            </p>
            <br>
            <button id="btn-resume-exam" style="padding: 15px 30px; font-size: 18px; background: #dc3545; color: white; border: none; border-radius: 5px; cursor: pointer;">
                I UNDERSTAND, RESUME EXAM
            </button>
        </div>
    `;

    const BLOCKED_MSG = `
        <div style="text-align: center; font-family: sans-serif; color: #721c24; padding: 20px;">
            <h1 style="font-size: 2.5rem;">🚫 EXAM TERMINATED</h1>
            <h2 style="margin-bottom: 20px;">MAXIMUM VIOLATIONS EXCEEDED</h2>
            <p style="font-size: 1.2rem; color: #333;">
                You have exceeded the maximum allowed security violations (3).<br>
                Your account has been disabled and you will be logged out.
            </p>
            <p style="font-size: 1rem; color: #666; margin-top: 20px;">
                Please contact your administrator for further assistance.
            </p>
        </div>
    `;

    // State Management
    let state = {
        exitCount: 0,
        isViolationActive: false,
        isFinished: false,
        devToolsOpen: false,
        extensionsDetected: [],
        isBlocked: false,
        lastScreenWidth: window.screen.width,
        lastScreenHeight: window.screen.height,
        monitoringStarted: false  // Track if security monitoring has been explicitly started
    };

    // Global function for exam completion
    window.finishExam = function() {
        state.isFinished = true;
        console.log("Exam finished. Security checks disabled.");
    };

    // ============================================
    // DEVTOOLS DETECTION (Multiple Methods)
    // ============================================
    
    // Method 1: Console Detection
    let devtools = { isOpen: false, orientation: null };
    const threshold = 160;

    const detectDevTools = () => {
        if (state.isFinished || state.isBlocked || !state.monitoringStarted) return;

        const widthThreshold = window.outerWidth - window.innerWidth > threshold;
        const heightThreshold = window.outerHeight - window.innerHeight > threshold;
        const orientation = widthThreshold ? 'vertical' : 'horizontal';

        if (!(heightThreshold && widthThreshold) && 
            ((window.Firebug && window.Firebug.chrome && window.Firebug.chrome.isInitialized) || 
             widthThreshold || heightThreshold)) {
            if (!devtools.isOpen || devtools.orientation !== orientation) {
                devtools.isOpen = true;
                devtools.orientation = orientation;
                triggerViolation("Developer Tools Detected", "Browser Developer Tools (F12/Inspect) is open. This is strictly prohibited.");
            }
        } else {
            devtools.isOpen = false;
            devtools.orientation = null;
        }
    };

    // Method 2: debugger Statement Detection
    let checkDebugger = () => {
        if (state.isFinished || state.isBlocked || !state.monitoringStarted) return;
        
        const before = new Date();
        // debugger; // Uncomment this in production - commented to avoid blocking during dev
        const after = new Date();
        
        if (after - before > 100) { // If debugger pauses execution
            triggerViolation("Debugger Detected", "JavaScript debugger is active.");
        }
    };

    // Method 3: Console.log Override Detection
    const detectConsoleMonitoring = () => {
        if (state.isFinished || state.isBlocked || !state.monitoringStarted) return;

        let devtoolsDetected = false;
        const element = new Image();
        
        Object.defineProperty(element, 'id', {
            get: function() {
                devtoolsDetected = true;
                triggerViolation("Console Access Detected", "Browser console is being accessed.");
                throw new Error('DevTools detected');
            }
        });
        
        console.log('%c', element);
    };

    // ============================================
    // EXTENSION DETECTION
    // ============================================
    const detectExtensions = () => {
        if (state.isFinished || state.isBlocked) return;

        // Common extension resource patterns
        const extensionTests = [
            { name: 'Chrome Extensions', test: () => window.chrome && window.chrome.runtime && window.chrome.runtime.id },
            { name: 'Grammarly', test: () => document.querySelector('[data-grammarly-shadow-root]') },
            { name: 'LastPass', test: () => document.querySelector('[data-lastpass-icon-root]') },
            { name: 'Honey', test: () => document.querySelector('[data-honey]') },
            { name: 'AdBlock', test: () => {
                const testAd = document.createElement('div');
                testAd.className = 'ad ads advertisement';
                testAd.style.cssText = 'height:1px';
                document.body.appendChild(testAd);
                const blocked = testAd.offsetHeight === 0;
                document.body.removeChild(testAd);
                return blocked;
            }},
            { name: 'Translation Extension', test: () => {
                return document.querySelector('.skiptranslate') || 
                       document.querySelector('.goog-te-banner-frame') ||
                       document.documentElement.hasAttribute('data-translated');
            }}
        ];

        extensionTests.forEach(ext => {
            try {
                if (ext.test() && !state.extensionsDetected.includes(ext.name)) {
                    state.extensionsDetected.push(ext.name);
                    triggerViolation("Browser Extension Detected", `Extension detected: ${ext.name}. All extensions must be disabled.`);
                }
            } catch(e) {
                // Extension detection failed, continue
            }
        });

        // Check for injected scripts
        const scripts = document.querySelectorAll('script[src^="chrome-extension://"], script[src^="moz-extension://"]');
        if (scripts.length > 0 && !state.extensionsDetected.includes('InjectedScript')) {
            state.extensionsDetected.push('InjectedScript');
            triggerViolation("Extension Script Detected", "Browser extension script injection detected.");
        }
    };

    // ============================================
    // SCREENSHOT & SCREEN RECORDING DETECTION
    // ============================================
    const preventScreenCapture = () => {
        if (!CONFIG_SECURITY.ENABLE_SCREENSHOT_BLOCK) return;

        // Method 1: Detect Print Screen key
        document.addEventListener('keyup', (e) => {
            if (e.key === 'PrintScreen') {
                navigator.clipboard.writeText('');
                triggerViolation("Screenshot Attempt", "Print Screen key was pressed.");
            }
        });

        // Method 2: Detect screen recording APIs
        if (CONFIG_SECURITY.ENABLE_SCREEN_RECORDING_DETECT && navigator.mediaDevices) {
            const originalGetDisplayMedia = navigator.mediaDevices.getDisplayMedia;
            
            navigator.mediaDevices.getDisplayMedia = function() {
                triggerViolation("Screen Recording Attempt", "Screen recording/capture was attempted.");
                return Promise.reject(new Error('Screen capture is blocked'));
            };
        }
    };

    // ============================================
    // VIRTUAL MACHINE DETECTION
    // ============================================
    const detectVirtualMachine = () => {
        if (!CONFIG_SECURITY.ENABLE_VM_DETECTION || state.isFinished || !state.monitoringStarted) return;

        const vmIndicators = [
            navigator.hardwareConcurrency <= 2, // Very few CPU cores
            screen.width < 1024 || screen.height < 768, // Small screen resolution
            !navigator.deviceMemory || navigator.deviceMemory <= 2, // Low memory
            navigator.platform.includes('Linux') && !navigator.userAgent.includes('Android'), // Linux without Android
        ];

        const vmScore = vmIndicators.filter(Boolean).length;
        if (vmScore >= 3) {
            triggerViolation("Suspicious Environment", "Virtual machine or emulator environment detected.");
        }
    };

    // ============================================
    // MULTIPLE MONITOR DETECTION
    // ============================================
    const detectMultipleMonitors = async () => {
        if (!CONFIG_SECURITY.ENABLE_MULTI_MONITOR_DETECT || state.isFinished || !state.monitoringStarted) return;

        try {
            // Check if screen dimensions changed (might indicate monitor switch)
            if (window.screen.width !== state.lastScreenWidth || 
                window.screen.height !== state.lastScreenHeight) {
                triggerViolation("Screen Configuration Change", "Monitor configuration or resolution changed during exam.");
                state.lastScreenWidth = window.screen.width;
                state.lastScreenHeight = window.screen.height;
            }

            // Check for multiple screens using Screen Capture API
            if (window.screen.isExtended) {
                triggerViolation("Multiple Monitors Detected", "Multiple monitor setup detected. Please use only one monitor.");
            }
        } catch(e) {
            // API not available
        }
    };

    // ============================================
    // LOGGING FUNCTION
    // ============================================
    async function logViolation(reason, detail) {
        const paket = (typeof CONFIG !== 'undefined') ? CONFIG.paket : 'Unknown';
        const part = (typeof CONFIG !== 'undefined') ? CONFIG.part : 'Unknown';
        const userId = (typeof CONFIG !== 'undefined') ? CONFIG.user_id : null;
        const handlerUrl = (typeof CONFIG !== 'undefined' && CONFIG.handlerUrl) 
            ? CONFIG.handlerUrl.replace('audio_handler.php', 'cheating_handler.php') 
            : '../../service/cheating_handler.php';

        console.log(`%c[VIOLATION DETECTED]`, 'color: red; font-weight: bold; font-size: 14px;');
        console.log(`%cReason: ${reason}`, 'color: red; font-size: 12px;');
        console.log(`%cDetail: ${detail}`, 'color: red; font-size: 12px;');
        console.log(`%cUser ID: ${userId}`, 'color: blue; font-size: 12px;');
        console.log(`%cViolation Count: ${state.exitCount}`, 'color: orange; font-size: 12px;');
        console.log(`%cHandler URL: ${handlerUrl}`, 'color: green; font-size: 12px;');

        try {
            const formData = new FormData();
            if (userId) {
                formData.append('user_id', userId);
            } else {
                console.warn('%c⚠️ WARNING: user_id is NULL!', 'color: orange; font-weight: bold;');
            }
            
            formData.append('paket', paket);
            formData.append('part', part);
            formData.append('reason', reason);
            formData.append('detail', detail);
            formData.append('exit_count', state.exitCount);
            formData.append('user_agent', navigator.userAgent);
            formData.append('screen_resolution', `${window.screen.width}x${window.screen.height}`);
            formData.append('timestamp', new Date().toISOString());
            
            console.log('%c→ Sending POST request to backend...', 'color: blue; font-weight: bold;');
            
            const response = await fetch(handlerUrl, { method: 'POST', body: formData });
            
            console.log(`%c← Response Status: ${response.status}`, 'color: green;');
            
            const data = await response.json();
            console.log('%cBackend Response:', 'color: green; font-weight: bold;', data);

            if (data && data.user_disabled) {
                console.log('%c✓ User has been disabled by backend!', 'color: green; font-weight: bold;');
                blockExam();
            } else if (data && data.success) {
                console.log('%c✓ Violation logged successfully', 'color: green; font-weight: bold;');
            }
        } catch (e) {
            console.error("%c❌ ERROR in logViolation:", 'color: red; font-weight: bold;', e);
            console.error('Error details:', e.message);
        }
    }

    // ============================================
    // UI OVERLAY MANAGER
    // ============================================
    const overlay = document.createElement('div');
    overlay.id = 'secure-exam-overlay';
    overlay.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        width: 100vw;
        height: 100vh;
        background-color: #f8f9fa;
        z-index: 2147483647;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #333;
    `;
    
    overlay.innerHTML = FULLSCREEN_MSG;

    function showOverlay(type = 'fullscreen', reason = '', detail = '') {
        if (!document.getElementById('secure-exam-overlay')) {
            document.body.appendChild(overlay);
        }
        
        const container = document.querySelector('.container');
        if (container) {
            container.style.filter = 'blur(15px)';
            container.style.pointerEvents = 'none';
        }

        if (type === 'violation') {
            overlay.innerHTML = VIOLATION_MSG;
            overlay.style.backgroundColor = '#fff3f3';
            
            document.getElementById('violation-reason').textContent = reason;
            document.getElementById('violation-detail').textContent = detail;
            document.getElementById('violation-count').textContent = state.exitCount;
            
            const btn = document.getElementById('btn-resume-exam');
            if (btn) btn.onclick = resumeExam;
            state.isViolationActive = true;
        } else if (type === 'blocked') {
            overlay.innerHTML = BLOCKED_MSG;
            overlay.style.backgroundColor = '#ffebee';
        } else {
            if (!state.isViolationActive) {
                overlay.innerHTML = FULLSCREEN_MSG;
                overlay.style.backgroundColor = '#f8f9fa';
                const btn = document.getElementById('btn-enter-fullscreen');
                if (btn) btn.onclick = requestFullscreen;
            }
        }

        overlay.style.display = 'flex';
    }

    function hideOverlay() {
        overlay.style.display = 'none';
        const container = document.querySelector('.container');
        if (container) {
            container.style.filter = 'none';
            container.style.pointerEvents = 'auto';
        }
    }

    function blockExam() {
        state.isBlocked = true;
        showOverlay('blocked');
        
        setTimeout(() => {
            window.location.href = '../../logout.php';
        }, 5000);
    }

    // ============================================
    // ACTIONS
    // ============================================
    function requestFullscreen() {
        const docEl = document.documentElement;
        const request = docEl.requestFullscreen || docEl.webkitRequestFullscreen || 
                       docEl.mozRequestFullScreen || docEl.msRequestFullscreen;
        
        if (request) {
            request.call(docEl).then(() => {
                hideOverlay();
                startSecurityMonitoring();
            }).catch(err => {
                console.log("Fullscreen request failed", err);
                if (isMobile()) {
                    hideOverlay();
                    startSecurityMonitoring();
                }
            });
        } else {
            hideOverlay();
            startSecurityMonitoring();
        }
    }

    function resumeExam() {
        if (state.exitCount >= CONFIG_SECURITY.MAX_VIOLATIONS) {
            blockExam();
            return;
        }

        state.isViolationActive = false;
        document.title = "Exam In Progress";
        requestFullscreen();
    }

    function checkFullscreen() {
        if (state.isViolationActive || state.isFinished || state.isBlocked) return;

        if (!isMobile()) {
            if (!document.fullscreenElement && !document.webkitFullscreenElement && 
                !document.mozFullScreenElement && !document.msFullscreenElement) {
                showOverlay('fullscreen');
            }
        }
    }

    function isMobile() {
        return /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
    }

    function triggerViolation(reason, detail = '') {
        // IMPORTANT: Don't trigger violations during initialization phase
        // Only trigger violations once monitoring has been explicitly started
        if (!state.monitoringStarted) {
            console.log(`%c⏭️  Violation blocked during initialization - monitoring not started: ${reason}`, 'color: orange;');
            return;
        }

        if (state.isViolationActive || state.isFinished || state.isBlocked) {
            console.log(`%c⏭️  Violation attempt blocked (isViolationActive: ${state.isViolationActive}, isFinished: ${state.isFinished}, isBlocked: ${state.isBlocked})`, 'color: orange;');
            return;
        }

        state.exitCount++;
        state.isViolationActive = true;
        document.title = "⚠️ VIOLATION DETECTED";
        
        console.log(`%c🚨 VIOLATION TRIGGERED #${state.exitCount}`, 'color: red; font-weight: bold; font-size: 16px;');
        
        showOverlay('violation', reason, detail);
        logViolation(reason, detail);

        if (state.exitCount >= CONFIG_SECURITY.MAX_VIOLATIONS) {
            console.log(`%c⛔ MAX VIOLATIONS REACHED! Blocking exam in 2 seconds...`, 'color: red; font-weight: bold;');
            setTimeout(() => blockExam(), 2000);
        }
    }

    // ============================================
    // SECURITY MONITORING
    // ============================================
    let monitoringIntervals = [];

    function startSecurityMonitoring() {
        console.log('%c🔒 Starting security monitoring NOW', 'color: green; font-weight: bold;');
        state.monitoringStarted = true;  // Enable violation triggers
        
        // Clear any existing intervals
        monitoringIntervals.forEach(clearInterval);
        monitoringIntervals = [];

        // Fullscreen check
        if (!isMobile()) {
            monitoringIntervals.push(setInterval(checkFullscreen, CONFIG_SECURITY.CHECK_INTERVAL));
        }

        // DevTools detection
        monitoringIntervals.push(setInterval(detectDevTools, CONFIG_SECURITY.DEVTOOLS_CHECK_INTERVAL));
        monitoringIntervals.push(setInterval(checkDebugger, CONFIG_SECURITY.DEVTOOLS_CHECK_INTERVAL * 2));

        // Extension detection
        monitoringIntervals.push(setInterval(detectExtensions, CONFIG_SECURITY.EXTENSION_CHECK_INTERVAL));

        // Multi-monitor detection
        monitoringIntervals.push(setInterval(detectMultipleMonitors, CONFIG_SECURITY.CHECK_INTERVAL * 2));

        // Initial checks - NOW run after monitoring is enabled
        detectExtensions();
        detectVirtualMachine();
        detectMultipleMonitors();
    }

    // ============================================
    // EVENT LISTENERS
    // ============================================
    
    // Disable context menu
    document.addEventListener('contextmenu', e => e.preventDefault());

    // Disable copy/paste/select
    ['copy', 'paste', 'cut', 'selectstart', 'dragstart', 'drop'].forEach(event => {
        document.addEventListener(event, e => e.preventDefault());
    });

    // Disable keyboard shortcuts
    document.addEventListener('keydown', function(event) {
        const isMac = navigator.platform.toUpperCase().indexOf('MAC') >= 0;
        const ctrlKey = isMac ? event.metaKey : event.ctrlKey;
        const altKey = event.altKey;
        const shiftKey = event.shiftKey;
        const key = event.key.toLowerCase();

        // Block F12, Ctrl+Shift+I, Ctrl+Shift+J, Ctrl+Shift+C, Ctrl+U, etc.
        if (key === 'f12' || 
            (ctrlKey && shiftKey && ['i', 'j', 'c'].includes(key)) ||
            (ctrlKey && key === 'u') ||
            (ctrlKey && shiftKey && key === 'delete') ||
            (altKey && ['tab', 'f4'].includes(key)) ||
            ['f5', 'f11', 'escape'].includes(key)) {
            event.preventDefault();
            event.stopPropagation();
            
            if (key === 'f12' || (ctrlKey && shiftKey && ['i', 'j', 'c'].includes(key))) {
                triggerViolation("DevTools Shortcut Blocked", `Attempted to open Developer Tools using ${key.toUpperCase()}`);
            }
            
            return false;
        }
    });

    // Visibility change detection
    document.addEventListener('visibilitychange', function() {
        console.log(`%c👁️  Visibility changed: ${document.visibilityState}`, 'color: purple; font-weight: bold;');
        if (document.visibilityState === 'hidden' && state.monitoringStarted) {
            console.log('%c🚨 USER SWITCHED TABS/WINDOWS!', 'color: red; font-weight: bold; font-size: 14px;');
            triggerViolation("Tab/Window Switch", "Browser tab or window was switched or minimized.");
        }
    });

    // Focus loss detection
    window.addEventListener('blur', function() {
        console.log('%c👁️  Window lost focus', 'color: purple; font-weight: bold;');
        if (!isMobile() && !state.isViolationActive && state.monitoringStarted) {
            triggerViolation("Window Focus Lost", "Browser window lost focus.");
        }
    });

    // Prevent back button
    history.pushState(null, null, location.href);
    window.onpopstate = function() {
        history.go(1);
    };

    // Detect window resize (might indicate DevTools opening)
    let resizeTimer;
    window.addEventListener('resize', () => {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(() => {
            if (!state.isFinished && !state.isBlocked) {
                detectDevTools();
            }
        }, 250);
    });

    // ============================================
    // INITIALIZATION
    // ============================================
    window.addEventListener('load', () => {
        // Initial fullscreen prompt
        if (!isMobile()) {
            checkFullscreen();
        } else {
            showOverlay('fullscreen');
        }

        // Apply CSS protections
        const style = document.createElement('style');
        style.innerHTML = `
            @media print { 
                body { display: none !important; } 
            }
            body { 
                -webkit-user-select: none !important;
                -moz-user-select: none !important;
                -ms-user-select: none !important;
                user-select: none !important;
                -webkit-touch-callout: none !important;
            }
            * {
                -webkit-user-drag: none !important;
                -khtml-user-drag: none !important;
                -moz-user-drag: none !important;
                -o-user-drag: none !important;
                user-drag: none !important;
            }
        `;
        document.head.appendChild(style);

        // Initialize screenshot prevention
        preventScreenCapture();

        // Anti-translation measures
        const metaNoTranslate = document.createElement('meta');
        metaNoTranslate.name = "google";
        metaNoTranslate.content = "notranslate";
        document.head.appendChild(metaNoTranslate);

        if (document.documentElement) {
            document.documentElement.setAttribute('translate', 'no');
        }

        if (document.body) {
            document.body.classList.add('notranslate');
        }
    });

    // Prevent console access
    if (typeof console !== 'undefined') {
        const noop = () => {};
        ['log', 'debug', 'info', 'warn', 'error', 'dir', 'table', 'trace', 'clear'].forEach(method => {
            // console[method] = noop; // Uncomment to fully disable console
        });
    }

    // Monitor for DOM manipulation attempts
    const observer = new MutationObserver((mutations) => {
        mutations.forEach((mutation) => {
            if (mutation.type === 'childList') {
                mutation.addedNodes.forEach((node) => {
                    // Only check SCRIPT elements that have a src attribute
                    if (node.nodeName === 'SCRIPT' && node.src) {
                        // Allow scripts from:
                        // 1. Same hostname (localhost, domain.com, etc.)
                        // 2. Relative paths (starts with / or ../)
                        // 3. Scripts from this application
                        const srcUrl = new URL(node.src, window.location.origin);
                        const isFromSameHost = srcUrl.hostname === window.location.hostname;
                        const isRelativePath = node.src.startsWith('/') || node.src.startsWith('../') || node.src.startsWith('./');
                        const isLocalApp = node.src.includes('/js/') || node.src.includes('/service/');
                        
                        // Block only if it's from a completely different external domain
                        // if (!isFromSameHost && !isRelativePath && !isLocalApp && !node.src.includes(window.location.hostname)) {
                        //     node.remove();
                        //     triggerViolation("External Script Injection", "Unauthorized script injection detected.");
                        // }
                    }
                    // Inline scripts are allowed (no src attribute)
                });
            }
        });
    });

    observer.observe(document.documentElement, {
        childList: true,
        subtree: true
    });

    console.log('%c🔒 Enhanced Exam Security System Initializing...', 'color: blue; font-weight: bold; font-size: 14px;');
    
    // Debug: Check if CONFIG is available
    if (typeof CONFIG !== 'undefined') {
        console.log('%c✓ CONFIG object found:', 'color: green; font-weight: bold;', {
            user_id: CONFIG.user_id,
            paket: CONFIG.paket,
            part: CONFIG.part,
            handlerUrl: CONFIG.handlerUrl
        });
    } else {
        console.warn('%c⚠️  CONFIG object NOT found!', 'color: orange; font-weight: bold;');
    }
    
    console.log('%c✓ Security monitoring will START on page load', 'color: green; font-weight: bold;');
    console.log('%c→ Check browser console for violation detection logs', 'color: blue;');
})();