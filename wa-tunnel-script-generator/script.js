/* =============================================================================
   WhatsApp Tunnel Script Generator — Mumbai VPN
   Pure client-side. Nothing is stored, sent or logged.
   ========================================================================== */
(function () {
  'use strict';

  var DEFAULT_SERVER = 'm-vpn.torongo.app';

  var $ = function (id) { return document.getElementById(id); };
  var userEl   = $('user');
  var passEl   = $('pass');
  var serverEl = $('server');
  var outEl    = $('out');
  var linesEl  = $('lines');
  var fnameEl  = $('fname');
  var copyBtn  = $('copy');
  var dlBtn    = $('dl');
  var genBtn   = $('gen');
  var resetBtn = $('reset');
  var toggleBtn= $('toggle');
  var toastEl  = $('toast');

  var template = $('rsc-template').textContent.replace(/^\r?\n/, '');
  var currentScript = '';
  var currentUser = '';
  var toastTimer = null;
  var renderTimer = null;

  /* ---------------------------------------------------------------------
     RouterOS double-quoted string escaping.
     Accounts are alphanumeric, but this keeps things safe if not.
     ------------------------------------------------------------------ */
  function rosEscape(value) {
    return String(value)
      .replace(/\\/g, '\\\\')
      .replace(/"/g, '\\"')
      .replace(/\$/g, '\\$');
  }

  function buildScript(user, pass, server) {
    return template
      .replace('__VPN_USER__', function () { return rosEscape(user); })
      .replace('__VPN_PASS__', function () { return rosEscape(pass); })
      .replace('__VPN_SERVER__', function () { return rosEscape(server || DEFAULT_SERVER); });
  }

  function toast(message, isError) {
    toastEl.textContent = message;
    toastEl.className = isError ? 'show err' : 'show';
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { toastEl.className = ''; }, 2200);
  }

  function setPlaceholder(text) {
    outEl.textContent = text;
    linesEl.textContent = 'অপেক্ষায়…';
    fnameEl.textContent = '';
    copyBtn.disabled = true;
    dlBtn.disabled = true;
    currentScript = '';
    currentUser = '';
  }

  function render(silent) {
    var user   = userEl.value.trim();
    var pass   = passEl.value;
    var server = serverEl.value.trim() || DEFAULT_SERVER;

    if (!user) {
      setPlaceholder('VPN Username দিন…');
      if (!silent) toast('আগে VPN Username দিন', true);
      return;
    }
    if (!pass) {
      setPlaceholder('পাসওয়ার্ড দিলেই এখানে সম্পূর্ণ স্ক্রিপ্ট দেখা যাবে…');
      if (!silent) toast('VPN Password দিন', true);
      return;
    }

    currentScript = buildScript(user, pass, server);
    currentUser = user;

    outEl.textContent = currentScript;
    var count = currentScript.replace(/\s+$/, '').split('\n').length;
    linesEl.textContent = count + ' লাইন';
    fnameEl.textContent = fileName();

    copyBtn.disabled = false;
    dlBtn.disabled = false;

    if (!silent && /[\s"'\\$]/.test(user)) {
      toast('Username-এ অস্বাভাবিক অক্ষর আছে — যাচাই করুন', true);
    }
  }

  function scheduleRender() {
    clearTimeout(renderTimer);
    renderTimer = setTimeout(function () { render(true); }, 120);
  }

  function fileName() {
    var safe = (currentUser || userEl.value.trim() || 'tunnel')
      .replace(/[^A-Za-z0-9._-]/g, '_');
    return 'wa-tunnel-' + safe + '.rsc';
  }

  /* ------------------------------- copy ------------------------------- */
  function fallbackCopy(text) {
    var ta = document.createElement('textarea');
    ta.value = text;
    ta.setAttribute('readonly', '');
    ta.style.position = 'fixed';
    ta.style.top = '-1000px';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.select();
    var ok = false;
    try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
    document.body.removeChild(ta);
    return ok;
  }

  function doCopy() {
    if (!currentScript) { toast('আগে স্ক্রিপ্ট তৈরি করুন', true); return; }
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(currentScript).then(function () {
        toast('স্ক্রিপ্ট কপি হয়েছে ✅');
      }, function () {
        toast(fallbackCopy(currentScript) ? 'স্ক্রিপ্ট কপি হয়েছে ✅' : 'কপি করা যায়নি — ম্যানুয়ালি সিলেক্ট করুন', true);
      });
    } else {
      toast(fallbackCopy(currentScript) ? 'স্ক্রিপ্ট কপি হয়েছে ✅' : 'কপি করা যায়নি — ম্যানুয়ালি সিলেক্ট করুন', true);
    }
  }

  /* ----------------------------- download ----------------------------- */
  function doDownload() {
    if (!currentScript) { toast('আগে স্ক্রিপ্ট তৈরি করুন', true); return; }
    var blob = new Blob([currentScript], { type: 'text/plain;charset=utf-8' });
    var url = URL.createObjectURL(blob);
    var a = document.createElement('a');
    a.href = url;
    a.download = fileName();
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    setTimeout(function () { URL.revokeObjectURL(url); }, 1500);
    toast('.rsc ফাইল ডাউনলোড হচ্ছে ⬇');
  }

  /* ------------------------------ events ------------------------------ */
  [userEl, passEl, serverEl].forEach(function (el) {
    el.addEventListener('input', scheduleRender);
    el.addEventListener('change', scheduleRender);
  });

  genBtn.addEventListener('click', function () {
    render(false);
    if (currentScript) toast('রেডি! এখন কপি বা ডাউনলোড করুন');
  });

  resetBtn.addEventListener('click', function () {
    userEl.value = '';
    passEl.value = '';
    passEl.type = 'password';
    toggleBtn.textContent = 'দেখান';
    serverEl.value = DEFAULT_SERVER;
    setPlaceholder('VPN Username আর Password দিন…');
    userEl.focus();
    toast('রিসেট হয়েছে');
  });

  toggleBtn.addEventListener('click', function () {
    var show = passEl.type === 'password';
    passEl.type = show ? 'text' : 'password';
    toggleBtn.textContent = show ? 'লুকান' : 'দেখান';
  });

  copyBtn.addEventListener('click', doCopy);
  dlBtn.addEventListener('click', doDownload);

  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
      e.preventDefault();
      render(false);
      if (currentScript) toast('রেডি! এখন কপি বা ডাউনলোড করুন');
    }
  });

  /* ------------------------------- init ------------------------------- */
  render(true);

  /* Test hook (harmless; used to verify output) */
  window.__waBuildScript = buildScript;
})();
