/* Teacher login popup. Talks to the PHP files in the /teacher/ folder.
   Change the folder in config.js (teacherPortal) if you place it somewhere else. */
(function () {
  "use strict";
  var C = window.SITE_CONFIG || {};
  var BASE = String(C.teacherPortal || "/teacher/").replace(/\/?$/, "/");
  var $ = function (id) { return document.getElementById(id); };

  var ov = $("tlOverlay"), card = $("tlCard"), form = $("tlForm");
  if (!ov || !card || !form) return;
  var idIn = $("tlId"), pwIn = $("tlPw"), send = $("tlSend"), sendTxt = $("tlSendTxt");
  var status = $("tlStatus"), statusTxt = $("tlStatusTxt"), caps = $("tlCaps"), eye = $("tlEye");
  var closeBtn = $("tlClose"), mark = $("tlMark");
  var signedName = $("tlSignedName"), signedGo = $("tlGo"), signedOut = $("tlOut");

  var token = "", busy = false, lastFocus = null, signedIn = false;

  /* ---------- small helpers ---------- */
  function request(path, opts) {
    opts = opts || {};
    var ctl = window.AbortController ? new AbortController() : null;
    var timer = setTimeout(function () { if (ctl) ctl.abort(); }, 15000);
    var init = { method: opts.method || "GET", credentials: "same-origin", headers: { "Accept": "application/json" }, cache: "no-store" };
    if (ctl) init.signal = ctl.signal;
    if (opts.body) { init.headers["Content-Type"] = "application/json"; init.body = JSON.stringify(opts.body); }
    if (opts.csrf && token) init.headers["X-CSRF-Token"] = token;
    return fetch(BASE + path, init).then(function (r) {
      clearTimeout(timer);
      return r.text().then(function (t) {
        var d = null;
        try { d = JSON.parse(t); } catch (e) { d = null; }
        return { status: r.status, data: d };
      });
    }, function (e) { clearTimeout(timer); throw e; });
  }
  function setStatus(msg, ok) {
    if (!msg) { status.hidden = true; statusTxt.textContent = ""; status.classList.remove("tl-ok"); return; }
    statusTxt.textContent = msg;
    status.classList.toggle("tl-ok", !!ok);
    status.hidden = false;
  }
  function bad(wrapId, on) {
    var w = $(wrapId); if (!w) return;
    w.classList.toggle("tl-bad", on);
    var i = w.querySelector("input"); if (i) i.setAttribute("aria-invalid", on ? "true" : "false");
  }
  function busyState(on, label) {
    busy = on; send.disabled = on; send.setAttribute("aria-busy", on ? "true" : "false");
    sendTxt.textContent = label || (on ? "Signing in…" : "Sign in");
    idIn.readOnly = on; pwIn.readOnly = on;
  }
  function shake() {
    if (window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches) return;
    card.classList.remove("tl-shake"); void card.offsetWidth; card.classList.add("tl-shake");
  }
  function safeRedirect(p) { return (typeof p === "string" && p.charAt(0) === "/" && p.charAt(1) !== "/") ? p : BASE + "dashboard.php"; }

  /* ---------- session / CSRF ---------- */
  function loadSession() {
    return request("session.php").then(function (r) {
      if (r.data && r.data.csrf) token = r.data.csrf;
      return r.data;
    });
  }
  function showSigned(d) {
    signedIn = !!(d && d.loggedIn);
    card.classList.toggle("tl-in", signedIn);
    if (signedIn) {
      signedName.textContent = d.name || "";
      signedGo.setAttribute("href", d.dashboard || (BASE + "dashboard.php"));
    }
  }

  /* ---------- open / close ---------- */
  function focusables() {
    var list = card.querySelectorAll('a[href],button:not([disabled]),input:not([disabled]):not([type="hidden"])');
    return Array.prototype.filter.call(list, function (el) { return el.offsetParent !== null; });
  }
  function open() {
    if (ov.classList.contains("tl-open")) return;
    lastFocus = document.activeElement;
    var burger = document.getElementById("burger");
    if (burger && burger.getAttribute("aria-expanded") === "true") burger.click();
    var wm = document.querySelector(".wp-mark"); if (wm && wm.src && !mark.getAttribute("src")) mark.src = wm.src;
    pwIn.value = ""; pwIn.type = "password"; eye.setAttribute("aria-pressed", "false"); eye.setAttribute("aria-label", "Show password");
    bad("tlFId", false); bad("tlFPw", false); setStatus(""); caps.classList.remove("tl-on"); busyState(false);
    card.classList.remove("tl-in");
    ov.setAttribute("aria-hidden", "false"); ov.classList.add("tl-open");
    document.documentElement.classList.add("tl-lock");
    loadSession().then(showSigned, function () {});
    setTimeout(function () {
      var t = signedIn ? signedGo : (idIn.value ? pwIn : idIn);
      try { t.focus({ preventScroll: true }); } catch (e) {}
    }, 300);
  }
  function close() {
    if (busy) return;
    ov.classList.remove("tl-open"); ov.setAttribute("aria-hidden", "true");
    document.documentElement.classList.remove("tl-lock");
    pwIn.value = "";
    if (location.hash === "#teacher-login" && history.replaceState) history.replaceState(null, "", location.pathname + location.search);
    if (lastFocus && lastFocus.focus) { try { lastFocus.focus({ preventScroll: true }); } catch (e) {} }
  }

  /* ---------- submit ---------- */
  function validate() {
    var okId = idIn.value.trim().length > 0, okPw = pwIn.value.length > 0;
    bad("tlFId", !okId); bad("tlFPw", !okPw);
    if (!okId) { idIn.focus(); return false; }
    if (!okPw) { pwIn.focus(); return false; }
    return true;
  }
  function attempt(retried) {
    return request("login.php", { method: "POST", csrf: true, body: { id: idIn.value.trim(), password: pwIn.value } }).then(function (r) {
      var d = r.data;
      if (!d) { setStatus("The login service is not available right now. Please try again later or contact the administrator."); busyState(false); return; }
      if (d.csrf) token = d.csrf;
      if (r.status === 403 && d.csrf && !retried) return attempt(true);
      if (d.ok) {
        setStatus("Signed in. Taking you to your dashboard…", true);
        busyState(true, "Welcome" + (d.name ? ", " + d.name.split(" ")[0] : ""));
        pwIn.value = "";
        setTimeout(function () { window.location.href = safeRedirect(d.redirect); }, 450);
        return;
      }
      setStatus(d.error || "Sign-in failed. Please try again.");
      busyState(false);
      if (r.status === 401) { bad("tlFPw", true); $("tlEPw").textContent = ""; shake(); pwIn.focus(); pwIn.select(); }
      else if (r.status === 429) { shake(); }
    });
  }
  form.addEventListener("submit", function (e) {
    e.preventDefault();
    if (busy) return;
    setStatus(""); $("tlEPw").textContent = "Enter your password.";
    if (!validate()) return;
    busyState(true);
    var go = token ? Promise.resolve() : loadSession();
    go.then(function () { return attempt(false); }).catch(function () {
      setStatus("We couldn’t reach the server. Check your internet connection and try again.");
      busyState(false);
    });
  });
  idIn.addEventListener("input", function () { bad("tlFId", false); setStatus(""); });
  pwIn.addEventListener("input", function () { bad("tlFPw", false); $("tlEPw").textContent = "Enter your password."; if (!status.classList.contains("tl-ok")) setStatus(""); });

  /* ---------- password field niceties ---------- */
  eye.addEventListener("click", function () {
    var show = pwIn.type === "password";
    pwIn.type = show ? "text" : "password";
    eye.setAttribute("aria-pressed", show ? "true" : "false");
    eye.setAttribute("aria-label", show ? "Hide password" : "Show password");
    pwIn.focus();
  });
  function capsCheck(e) { if (e.getModifierState) caps.classList.toggle("tl-on", e.getModifierState("CapsLock")); }
  pwIn.addEventListener("keydown", capsCheck); pwIn.addEventListener("keyup", capsCheck);
  pwIn.addEventListener("blur", function () { caps.classList.remove("tl-on"); });

  /* ---------- already signed in ---------- */
  signedOut.addEventListener("click", function () {
    signedOut.disabled = true;
    request("logout.php", { method: "POST", csrf: true, body: {} }).then(function () {
      signedIn = false; card.classList.remove("tl-in"); signedOut.disabled = false;
      loadSession().then(function () {}, function () {});
      setTimeout(function () { idIn.focus(); }, 50);
    }, function () { signedOut.disabled = false; });
  });

  /* ---------- open / close wiring ---------- */
  document.addEventListener("click", function (e) {
    var t = e.target.closest ? e.target.closest("[data-teacher-login]") : null;
    if (t) { e.preventDefault(); open(); }
  });
  closeBtn.addEventListener("click", close);
  ov.addEventListener("mousedown", function (e) { if (e.target === ov) close(); });
  document.addEventListener("keydown", function (e) {
    if (!ov.classList.contains("tl-open")) return;
    if (e.key === "Escape") { e.preventDefault(); close(); return; }
    if (e.key === "Tab") {
      var f = focusables(); if (!f.length) return;
      var first = f[0], last = f[f.length - 1];
      if (e.shiftKey && (document.activeElement === first || document.activeElement === card)) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    }
  });

  /* Link directly to the login: calcuttaedu.com/#teacher-login */
  function fromHash() { if (location.hash === "#teacher-login") setTimeout(open, 350); }
  window.addEventListener("hashchange", fromHash);
  fromHash();
})();
