/* ============================================================
   Random MAC Detect — SIMULATOR
   শুধু টেস্টের জন্য। রাউটারে এই ফাইল/স্ক্রিপ্ট দরকার নেই।
   ============================================================ */

var SIM_RANDOM_MAC = '66:bb:4d:e9:9b:eb';   /* LAA bit সেট = Random MAC */
var SIM_REAL_MAC   = '48:8f:5a:11:22:33';   /* LAA bit ক্লিয়ার = আসল MAC */

function simEl(id) {
  return document.getElementById(id);
}

function simCurrentMac() {
  var q = null;
  try { q = (new URLSearchParams(location.search)).get('mac'); } catch (e) {}
  if (q) return q;
  var el = simEl('rpMacInfo');
  return el ? (el.getAttribute('data-mac') || '') : '';
}

function simHex(mac) {
  return (mac || '').replace(/[^0-9a-fA-F]/g, '').toUpperCase();
}

function simIsRandom(mac) {
  var d = simHex(mac);
  if (d.length !== 12) return null;
  return (parseInt(d.substring(0, 2), 16) & 0x02) !== 0;
}

function simPretty(mac) {
  var d = simHex(mac);
  return d.length === 12 ? d.match(/.{2}/g).join(':') : (mac || '—');
}

function simSetMac(mac) {
  if (simHex(mac).length !== 12) {
    alert('১২ ডিজিটের MAC দিন, যেমন: 66:bb:4d:e9:9b:eb');
    return;
  }
  location.href = 'login.html?mac=' + encodeURIComponent(mac);
}

function simToggle() {
  var p = simEl('simPanel');
  if (p) p.classList.toggle('open');
}

function simReset() {
  location.href = 'login.html';
}

/* সিমুলেটরে ফর্ম সাবমিট = সফল লগইন (আসল রাউটারে MikroTik নিজে হ্যান্ডেল করে) */
function doLogin() {
  var modal = simEl('loginModal');
  if (modal) modal.classList.remove('active');

  var ok = simEl('simSuccess');
  if (ok) {
    var u = (document.login && document.login.username) ? document.login.username.value.trim() : '';
    var userEl = simEl('simSuccessUser');
    if (userEl) {
      userEl.innerHTML = 'ইউজার: <b>' + (u || '—') + '</b><br>MAC: <b>' + simPretty(simCurrentMac()) + '</b>';
    }
    ok.classList.add('active');
  }
  return false;
}

function simShowAlert() {
  if (typeof rpmacOpen === 'function') {
    /* overlay function শুধু স্কোপের ভিতরে; তাই বাটন দিয়ে ওপেন করি */
  }
  var ov = simEl('rpmacOverlay');
  if (ov) {
    ov.classList.add('rpmac-open');
    document.body.style.overflow = 'hidden';
  }
}

function simTestBlock() {
  if (!document.login) return;
  document.login.username.value = '01700000000';
  document.login.password.value = '1234';
  if (typeof openModal === 'function') openModal();
  if (typeof document.login.requestSubmit === 'function') document.login.requestSubmit();
  else document.login.submit();
}

function simSuccessShow() {
  var modal = simEl('loginModal');
  if (modal) modal.classList.remove('active');
  var ok = simEl('simSuccess');
  if (ok) ok.classList.add('active');
}

function simBuildStatus() {
  var mac = simCurrentMac();
  var rnd = simIsRandom(mac);

  var macEl = simEl('simMac');
  if (macEl) macEl.textContent = simPretty(mac);

  var badge = simEl('simBadge');
  if (badge) {
    if (rnd === null) {
      badge.className = 'sim-badge';
      badge.textContent = 'MAC নেই';
    } else if (rnd) {
      badge.className = 'sim-badge bad';
      badge.textContent = 'RANDOM';
    } else {
      badge.className = 'sim-badge ok';
      badge.textContent = 'আসল MAC';
    }
  }

  var state = simEl('simState');
  if (state) {
    state.textContent = rnd
      ? 'এই MAC দিয়ে লগইন ব্লক হবে → সতর্কবার্তা দেখাবে (Bypass করলে যাবে)।'
      : 'এই MAC আসল → কোনো সতর্কবার্তা আসবে না, লগইন কাজ করবে।';
  }
}

function simBuildUI() {
  var wrap = document.createElement('div');
  wrap.innerHTML = [
    '<div class="sim-fab" id="simFab">🧪 <span>Simulator</span></div>',
    '<div class="sim-panel" id="simPanel">',
    '  <div class="sim-head">',
    '    <strong>🧪 Random MAC Simulator</strong>',
    '    <button type="button" class="sim-x" id="simClose" aria-label="Close">✕</button>',
    '  </div>',
    '  <div class="sim-body">',
    '    <p class="sim-note">এটি টেস্ট কপি — রাউটারে আপলোড করবেন না।<br>MikroTik-এর <b>$(mac)</b> এখানে হাতে বসানো।</p>',
    '    <div class="sim-status"><span id="simMac">—</span><span class="sim-badge" id="simBadge">—</span></div>',
    '    <div class="sim-state" id="simState"></div>',
    '    <div class="sim-label">MAC বদলে দেখুন</div>',
    '    <div class="sim-row">',
    '      <button type="button" class="sim-btn" id="simRandomBtn">🎲 Random MAC</button>',
    '      <button type="button" class="sim-btn" id="simRealBtn">📱 আসল MAC</button>',
    '    </div>',
    '    <input class="sim-input" id="simMacInput" placeholder="কাস্টম MAC: 2a:11:22:33:44:55">',
    '    <button type="button" class="sim-btn" id="simMacApply">এই MAC দিয়ে রিলোড</button>',
    '    <div class="sim-label">টেস্ট</div>',
    '    <div class="sim-row">',
    '      <button type="button" class="sim-btn sim-primary" id="simAlertBtn">⚠️ সতর্কবার্তা</button>',
    '      <button type="button" class="sim-btn" id="simBlockBtn">🔒 ব্লক টেস্ট</button>',
    '    </div>',
    '    <div class="sim-row">',
    '      <button type="button" class="sim-btn sim-ok" id="simOkBtn">✅ সফল লগইন</button>',
    '      <button type="button" class="sim-btn" id="simResetBtn">🔄 রিসেট</button>',
    '    </div>',
    '  </div>',
    '</div>',
    '<div class="sim-success" id="simSuccess">',
    '  <div class="sim-success-card">',
    '    <div class="sim-success-icon">✅</div>',
    '    <div class="sim-success-title">লগইন রিকোয়েস্ট গেছে</div>',
    '    <div class="sim-success-sub">Login request sent</div>',
    '    <div class="sim-success-user" id="simSuccessUser"></div>',
    '    <div class="sim-success-note">আসল রাউটারে এই ধাপে MikroTik ইউজারনেম/পাসওয়ার্ড যাচাই করে ইন্টারনেট চালু করে। এখানে শুধু ডেমো।</div>',
    '    <button type="button" class="sim-btn sim-ok" id="simAgainBtn">আবার টেস্ট</button>',
    '  </div>',
    '</div>'
  ].join('');

  document.body.appendChild(wrap);

  simEl('simFab').addEventListener('click', simToggle);
  simEl('simClose').addEventListener('click', simToggle);
  simEl('simRandomBtn').addEventListener('click', function () { simSetMac(SIM_RANDOM_MAC); });
  simEl('simRealBtn').addEventListener('click', function () { simSetMac(SIM_REAL_MAC); });
  simEl('simMacApply').addEventListener('click', function () { simSetMac(simEl('simMacInput').value); });
  simEl('simAlertBtn').addEventListener('click', simShowAlert);
  simEl('simBlockBtn').addEventListener('click', simTestBlock);
  simEl('simOkBtn').addEventListener('click', simSuccessShow);
  simEl('simResetBtn').addEventListener('click', simReset);
  simEl('simAgainBtn').addEventListener('click', simReset);

  simEl('simMacInput').addEventListener('keydown', function (e) {
    if (e.key === 'Enter') {
      e.preventDefault();
      simSetMac(simEl('simMacInput').value);
    }
  });

  simBuildStatus();

  /* ডিভাইস কার্ডেও একই MAC দেখাই (রিয়েলিস্টিক) */
  var chips = document.querySelectorAll('.device-chip');
  if (chips[1]) chips[1].textContent = 'MAC: ' + simPretty(simCurrentMac());
}

document.addEventListener('DOMContentLoaded', function () {
  simBuildUI();
});
