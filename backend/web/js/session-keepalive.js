/*
 * SIJAGUNG — keep-alive sesi: auto-logout (authTimeout) hanya saat pengguna TIDAK AKTIF.
 * Dimuat oleh backend\components\SessionKeepAlive::register() di layout terautentikasi;
 * konfigurasi dari window.__skaCfg = {url, pingMs, activeMs, authTimeout, logoutUrl, csrfParam, csrfToken, warnMs}.
 *
 * - Aktivitas (keydown, mousedown, mousemove, wheel, scroll, touchstart) di document DAN
 *   iframe same-origin (TinyMCE) -> lastActive; dibagikan ke tab lain lewat localStorage
 *   "ska.lastActive" (tulis maks 1x/detik) + event storage (sesi memang dibagi).
 * - setInterval(pingMs): GET {url} HANYA bila tab terlihat DAN lastActive <= activeMs.
 *   Tab tersembunyi / diam -> tidak ping -> sesi habis sesuai authTimeout (aturan lama tetap).
 * - LOGOUT OTOMATIS TERLIHAT: diam >= authTimeout (dtk, aturan server) -> POST {logoutUrl} + CSRF ->
 *   server menghancurkan sesi dan melempar ke landing, halaman pindah sendiri tanpa klik (dihitung juga saat tab tersembunyi).
 * - INDIKATOR SESI: badge "#ska-timer" (header.php, format m:ss) mundur tiap detik, reset tiap aktivitas;
 *   oranye saat sisa <= warnMs, merah <= 5 dtk. Pada warnMs terakhir & tab terlihat -> dialog kecil
 *   "Tetap Masuk" (reset + ping) / "Keluar" (logout); dialog tertutup sendiri begitu ada aktivitas.
 * - Respons 302 X-Redirect / 401 / 403 (tamu = sesi sudah mati) -> interval dihentikan;
 *   error jaringan -> diabaikan, dicoba lagi tick berikutnya.
 * Tanpa library baru (jQuery sudah ada di layout).
 */
(function () {
  if (window.__sessionKeepAlive) return; // anti dobel saat full-page navigation
  var cfg = window.__skaCfg;
  var KEY = 'ska.lastActive', last = Date.now(), lastWrite = 0, bound = [document], timer, uiTimer, loggingOut = false;
  var idleLimitMs = (parseInt(cfg.authTimeout, 10) || 0) * 1000;
  var warnMs = Math.min(parseInt(cfg.warnMs, 10) || 15000, idleLimitMs), critMs = Math.min(5000, warnMs), warnShown = false;

  function stop() { clearInterval(timer); clearInterval(uiTimer); }

  function mark() {
    last = Date.now();
    if (last - lastWrite > 1000) {
      lastWrite = last;
      try { localStorage.setItem(KEY, String(last)); } catch (e) { /* storage tidak tersedia/penuh */ }
    }
  }

  function bind(doc) {
    ['keydown', 'mousedown', 'mousemove', 'wheel', 'scroll', 'touchstart'].forEach(function (ev) {
      doc.addEventListener(ev, mark, { passive: true });
    });
  }

  function logoutNow() { // form POST (bukan XHR) agar browser mengikuti redirect server
    loggingOut = true;
    stop();
    if (!cfg.logoutUrl || !cfg.csrfToken) return;
    var f = document.createElement('form');
    f.method = 'post'; f.action = cfg.logoutUrl; f.style.display = 'none';
    var i = document.createElement('input');
    i.type = 'hidden'; i.name = cfg.csrfParam || '_csrf'; i.value = cfg.csrfToken;
    f.appendChild(i);
    document.body.appendChild(f);
    f.submit();
  }

  function ping() {
    $.ajax({ url: cfg.url, cache: false }).fail(function (xhr) {
      // 302 X-Redirect (tamu, XHR) / 401 / 403 = sesi sudah mati -> berhenti; error jaringan (status 0) & 5xx -> abaikan
      if (xhr.status === 302 || xhr.status === 401 || xhr.status === 403) stop();
    });
  }

  function tick() {
    if (loggingOut) return;
    document.querySelectorAll('iframe').forEach(function (f) { // TinyMCE / iframe same-origin (bind ulang tiap tick utk iframe baru)
      if (bound.indexOf(f) < 0) try { if (f.contentDocument) { bind(f.contentDocument); bound.push(f); } } catch (e) {}
    });
    var idle = Date.now() - last;
    if (idleLimitMs > 0 && idle >= idleLimitMs) { logoutNow(); return; } // diam selama authTimeout -> logout terlihat
    if (document.visibilityState !== 'visible') return;                  // tab tersembunyi = tidak dipakai
    if (idle > cfg.activeMs) return;                                       // diam -> biarkan sesi habis
    ping();
  }

  // ---- indikator sisa sesi: badge header + dialog peringatan ----
  function remaining() { return idleLimitMs > 0 ? Math.max(0, idleLimitMs - (Date.now() - last)) : 0; }
  function clock(ms) { var s = Math.ceil(ms / 1000); return Math.floor(s / 60) + ':' + ('0' + (s % 60)).slice(-2); }

  function hideWarn() {
    warnShown = false;
    var d = document.getElementById('ska-warn-modal');
    if (d) d.parentNode.removeChild(d);
  }

  function showWarn(left) {
    warnShown = true;
    var d = document.createElement('div');
    d.id = 'ska-warn-modal';
    d.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:99999;display:flex;align-items:center;justify-content:center';
    d.innerHTML = '<div style="background:#fff;border-radius:10px;width:400px;max-width:92vw;padding:22px 26px;box-shadow:0 10px 40px rgba(0,0,0,.35);color:#222">' +
      '<div style="font-size:19px;font-weight:600;margin-bottom:8px">Sesi akan berakhir dalam <span id="ska-warn-left">' + left + '</span> detik</div>' +
      '<div style="font-size:13.5px;color:#555;margin-bottom:16px">Anda akan keluar otomatis bila tidak ada aktivitas. Pilih <b>Tetap Masuk</b> untuk melanjutkan tanpa kehilangan isian.</div>' +
      '<div style="text-align:right"><button type="button" class="btn btn-default" id="ska-warn-out">Keluar</button> <button type="button" class="btn btn-primary" id="ska-warn-stay">Tetap Masuk</button></div></div>';
    document.body.appendChild(d);
    document.getElementById('ska-warn-stay').onclick = function () { hideWarn(); ping(); }; // mark() sudah dipanggil oleh mousedown
    document.getElementById('ska-warn-out').onclick = logoutNow;
  }

  function uiTick() {
    if (loggingOut || idleLimitMs === 0) return;
    var left = remaining(), sec = Math.ceil(left / 1000);
    var badge = document.getElementById('ska-timer'), wrap = document.getElementById('ska-timer-wrap');
    if (badge) {
      badge.textContent = clock(left);
      if (wrap) { wrap.classList.toggle('ska-crit', left <= critMs); wrap.classList.toggle('ska-warn', left <= warnMs && left > critMs); }
    }
    if (warnShown) {
      var el = document.getElementById('ska-warn-left');
      if (el) el.textContent = sec;
      if (left > warnMs) hideWarn();                                       // ada aktivitas -> dialog tertutup sendiri
    } else if (left <= warnMs && left > 0 && document.visibilityState === 'visible') {
      showWarn(sec);
    }
  }

  bind(document);
  window.addEventListener('storage', function (e) { // aktivitas di tab lain menandai tab ini aktif
    var v = e.key === KEY ? Number(e.newValue) : 0;
    if (v > last) last = v;
  });
  if (idleLimitMs > 0) {
    var st = document.createElement('style');
    st.textContent = '#ska-timer-wrap a{font-weight:600;font-size:15px;font-variant-numeric:tabular-nums;cursor:default}' +
      '#ska-timer-wrap.ska-warn a{color:#f39c12!important}#ska-timer-wrap.ska-crit a{color:#dd4b39!important}';
    document.head.appendChild(st);
    uiTimer = setInterval(uiTick, 1000);
    uiTick();
  }
  window.__sessionKeepAlive = true;

  document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'visible') { tick(); uiTick(); } }); // cek segera saat tab dibuka lagi
  timer = setInterval(tick, cfg.pingMs);
})();
