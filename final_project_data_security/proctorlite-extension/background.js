// ======================================================================
// ========== ProctorLite — FINAL BACKGROUND (FULL SYSTEM) ==============
// ========== Warnings + Lock + Unlock + Batch + TAB KILLER Level 2 =====
// ======================================================================

const SERVER_BASE = "http://localhost:3000";
const SERVER_ENDPOINT = SERVER_BASE + "/api/log";

const BATCH_SIZE = 20;
const FLUSH_INTERVAL_MS = 5000;
const COMMAND_POLL_INTERVAL = 3000;

let queue = [];

// ======================================================================
// ========================== INFRACTIONS ================================
// ======================================================================
async function getInfractions(sessionId) {
  return new Promise(resolve => {
    chrome.storage.local.get({ [`infra_${sessionId}`]: 0 }, res => {
      resolve(res[`infra_${sessionId}`] || 0);
    });
  });
}

async function setInfractions(sessionId, count) {
  return new Promise(resolve => {
    chrome.storage.local.set({ [`infra_${sessionId}`]: count }, resolve);
  });
}

async function resetInfractions(sessionId) {
  return new Promise(resolve => {
    chrome.storage.local.set({ [`infra_${sessionId}`]: 0 }, resolve);
  });
}

// ======================================================================
// ========================= SESSION → TAB ===============================
// ======================================================================
function setSessionTab(sessionId, tabId) {
  const key = `tab_${sessionId}`;
  chrome.storage.local.set({ [key]: tabId });
}

function getSessionTab(sessionId) {
  const key = `tab_${sessionId}`;
  return new Promise(resolve => {
    chrome.storage.local.get({ [key]: null }, res => resolve(res[key]));
  });
}

// ======================================================================
// ============================= BATCH ==================================
// ======================================================================
async function savePending(pending) {
  return new Promise(resolve => {
    chrome.storage.local.set({ pendingLogs: pending }, resolve);
  });
}

async function loadPending() {
  return new Promise(resolve => {
    chrome.storage.local.get({ pendingLogs: [] }, res => {
      resolve(res.pendingLogs || []);
    });
  });
}

async function flushToServer() {
  const saved = await loadPending();
  const toSend = saved.concat(queue);
  if (!toSend.length) return;

  try {
    const res = await fetch(SERVER_ENDPOINT, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ logs: toSend }),
      keepalive: true
    });

    if (!res.ok) throw new Error("HTTP " + res.status);
    queue = [];
    await savePending([]);
  } catch {
    await savePending(toSend);
    queue = [];
  }
}

setInterval(flushToServer, FLUSH_INTERVAL_MS);

// ======================================================================
// ======================= EVENT CLASS (FIXED) ===========================
// ======================================================================
function isBadEvent(log) {
  const url = (log?.url || "").toLowerCase();

  // 👇👇👇 مهم جدًا
  // التحذيرات تتحسب فقط داخل صفحة الامتحان
  const isExamPage = url.includes("/exam");

  if (!isExamPage) return false;

  return (
    log.type === "blur" ||
    (log.type === "visibilitychange" && log.details?.hidden === true) ||
    log.type === "beforeunload"
  );
}

// ======================================================================
// ============================ LOG EVENTS ===============================
// ======================================================================
chrome.runtime.onMessage.addListener(async (msg, sender) => {
  if (msg.action !== "logEvent") return;

  const log = msg.payload;
  log.receivedAt = new Date().toISOString();
  queue.push(log);

  if (sender.tab?.id && log.sessionId) {
    setSessionTab(log.sessionId, sender.tab.id);
  }

  const bad = isBadEvent(log);

  if (bad) {
    const sid = log.sessionId;
    let count = await getInfractions(sid);
    count++;
    await setInfractions(sid, count);

    if (sender.tab?.id) {
      chrome.tabs.sendMessage(sender.tab.id, {
        action: "infraction",
        count
      });
    }
  }

  if (queue.length >= BATCH_SIZE) flushToServer();
  return true;
});

// ======================================================================
// ============================= TAB KILLER ==============================
// ======================================================================
const ALLOWED_PATTERNS = [
  "http://localhost:5173",
  "https://localhost:5173"
];

function isSystemUrl(url) {
  if (!url) return true;
  const u = url.toLowerCase();
  return (
    u.startsWith("chrome:") ||
    u.startsWith("chrome-extension:") ||
    u.startsWith("about:") ||
    u.startsWith("devtools:") ||
    u.startsWith("edge:") ||
    u.startsWith("view-source:")
  );
}

function isAllowed(url) {
  if (!url) return false;
  if (isSystemUrl(url)) return true;
  return ALLOWED_PATTERNS.some(p => url.toLowerCase().includes(p));
}

function killTab(tabId, url) {
  queue.push({
    sessionId: "system",
    timestamp: new Date().toISOString(),
    type: "tabKilled",
    url,
    details: { tabId }
  });

  chrome.tabs.remove(tabId);
}

chrome.tabs.onCreated.addListener(tab => {
  setTimeout(() => {
    const url = tab.pendingUrl || tab.url || "";
    if (!isAllowed(url)) killTab(tab.id, url);
  }, 200);
});

chrome.tabs.onUpdated.addListener((tabId, changeInfo) => {
  if (changeInfo.url && !isAllowed(changeInfo.url)) {
    killTab(tabId, changeInfo.url);
  }
});

chrome.tabs.onActivated.addListener(info => {
  chrome.tabs.get(info.tabId, tab => {
    const url = tab?.url || "";
    if (!isAllowed(url)) killTab(info.tabId, url);
  });
});

// ======================================================================
// ========================= UNLOCK POLLING ==============================
// ======================================================================
async function fetchCommands() {
  try {
    const res = await fetch(SERVER_BASE + "/commands", { cache: "no-store" });
    if (!res.ok) return;

    const { commands = [] } = await res.json();

    for (const cmd of commands) {
      if (cmd.action === "unlock" && cmd.sessionId) {
        const tabId = await getSessionTab(cmd.sessionId);
        if (tabId) {
          chrome.tabs.sendMessage(tabId, {
            action: "unlockExam",
            reason: cmd.reason || ""
          });
          await resetInfractions(cmd.sessionId);
        }
      }
    }
  } catch {}
}

setInterval(fetchCommands, COMMAND_POLL_INTERVAL);

// ======================================================================
self.addEventListener("activate", () => {
  flushToServer();
});
