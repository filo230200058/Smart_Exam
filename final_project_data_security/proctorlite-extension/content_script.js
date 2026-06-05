// content_script.js — FULL FINAL VERSION
// (Logging + Warnings + Lock Screen + Minimize Detection)

(function () {
  const sessionId = Math.random().toString(36).slice(2, 10);

  // ========== BUILD PAYLOAD ==========
  function buildPayload(type, details = {}) {
    return {
      sessionId,
      timestamp: new Date().toISOString(),
      type,
      details,
      url: location.href,
      title: document.title,
      meta: {
        visibilityState: document.visibilityState,
        hidden: document.hidden,
        hasFocus: document.hasFocus ? document.hasFocus() : false,
        outerWidth: window.outerWidth || 0,
        outerHeight: window.outerHeight || 0,
        innerWidth: window.innerWidth || 0,
        innerHeight: window.innerHeight || 0,
        devicePixelRatio: window.devicePixelRatio || 1,
        online: navigator.onLine
      }
    };
  }

  // ========== SAFE SEND ==========
  function safeSend(type, details = {}) {
    try {
      const payload = buildPayload(type, details);

      if (chrome?.runtime?.sendMessage) {
        chrome.runtime.sendMessage({ action: "logEvent", payload });
      }

      console.log("[ProctorLite CS] event:", payload);
    } catch (err) {
      console.error("[ProctorLite CS] ERROR sending payload:", err);
    }
  }

  // ========== RECEIVE WARNINGS ==========
  chrome.runtime.onMessage.addListener((msg) => {
    if (!msg || !msg.action) return;

    if (msg.action === "infraction") {
      showWarningToast(msg.count);
    }
  });

  // =====================================================
  // ========== WARNING TOAST ==========
  // =====================================================
  function showWarningToast(count) {
    let t = document.getElementById("pl-warning-toast");

    if (!t) {
      t = document.createElement("div");
      t.id = "pl-warning-toast";

      Object.assign(t.style, {
        position: "fixed",
        bottom: "20px",
        right: "20px",
        padding: "12px 16px",
        background: count < 3 ? "#ffdf7f" : "#ff7f7f",
        color: "#000",
        borderRadius: "6px",
        zIndex: 2147483647,
        fontSize: "16px",
        boxShadow: "0 2px 10px rgba(0,0,0,0.35)"
      });

      document.body.appendChild(t);
    }

    t.textContent = `alart ${count}: stay focus on the exam page`;

    t.style.display = "block";
    setTimeout(() => (t.style.display = "none"), 3500);
  }



  // =====================================================
  // ========== MINIMIZE DETECTION ==========
  // =====================================================
  document.addEventListener("visibilitychange", () => {
    const details = {
      hidden: document.hidden,
      visibilityState: document.visibilityState
    };

    try {
      const oh = window.outerHeight || 0;
      const minimized = document.hidden && (oh > 0 ? oh <= 120 : false);
      details.minimized = minimized;
    } catch {
      details.minimized = false;
    }

    safeSend("visibilitychange", details);
  });

  // =====================================================
  // ========== NORMAL EVENTS ==========
  // =====================================================

  window.addEventListener("focus", () => safeSend("focus"));
  window.addEventListener("blur", () => safeSend("blur"));
  window.addEventListener("beforeunload", () => safeSend("beforeunload"));

  // heartbeat كل 15 ثانية
  setInterval(() => safeSend("heartbeat"), 15000);

  // زر اختبار
  try {
    const b = document.createElement("button");
    b.textContent = "⚡ Send Test Event";
    b.style.position = "fixed";
    b.style.bottom = "10px";
    b.style.left = "10px";
    b.style.padding = "8px 10px";
    b.style.background = "#222";
    b.style.color = "#fff";
    b.style.borderRadius = "6px";
    b.style.zIndex = 2147483647;

    b.onclick = () => safeSend("manual_click");

    document.body.appendChild(b);
  } catch {}
})();
