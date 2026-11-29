/* ============================================================
   R-net Service — LOGIN ERROR SIMULATOR
   শুধু টেস্টের জন্য। রাউটারে এই ফাইল/স্ক্রিপ্ট দরকার নেই।
   ============================================================ */

var SIM_USER = "123456";
var SIM_PASS = "123456";

/* MikroTik যেভাবে এরর পাঠায়, ঠিক সেই রকম raw string (১৪টা) */
var SIM_ERRORS = [
  { short: "ভুল ইউজার/পাস", raw: "invalid username or password" },
  { short: "পাসওয়ার্ড ভুল", raw: "wrong password" },
  { short: "অন্য ডিভাইস", raw: "user 123456 is already logged in" },
  { short: "MAC লিমিট", raw: "mac limit exceeded" },
  { short: "ভুল MAC", raw: "invalid MAC address" },
  { short: "সেশন লিমিট", raw: "no more sessions allowed for user 123456" },
  { short: "মেয়াদ শেষ", raw: "user 123456 has reached uptime limit" },
  { short: "ডাটা শেষ", raw: "traffic limit reached" },
  { short: "Disabled", raw: "user 123456 is disabled" },
  { short: "ফ্রি IP নেই", raw: "cannot assign ip address - no more free addresses" },
  { short: "RADIUS ডাউন", raw: "RADIUS server is not responding" },
  { short: "বারবার ভুল", raw: "too many failed login attempts, please try again later" },
  { short: "ইউজার নেই", raw: "user 123456 not found" },
  { short: "অজানা (fallback)", raw: "some unknown router error happened" }
];

function simEl(id) {
  return document.getElementById(id);
}

function simShowError(raw) {
  var box = simEl("loginErrorBox");
  var rawEl = simEl("rawLoginError");
  if (!box || !rawEl || typeof renderLoginError !== "function") return;

  rawEl.textContent = raw;
  renderLoginError();
  box.style.display = "";
  simEl("loginModal").classList.add("active");
  simEl("simSuccess").classList.remove("active");
}

function simSuccess() {
  simEl("loginModal").classList.remove("active");
  simEl("simSuccess").classList.add("active");
}

function simReset() {
  simEl("loginModal").classList.remove("active");
  simEl("simSuccess").classList.remove("active");
  var box = simEl("loginErrorBox");
  if (box) box.style.display = "none";
  if (document.login) {
    if (document.login.username) document.login.username.value = "";
    if (document.login.password) document.login.password.value = "";
  }
  var custom = simEl("simCustom");
  if (custom) custom.value = "";
}

/* ফর্মের onsubmit="return doLogin()" এটাকেই কল করবে */
function doLogin() {
  var u = document.login && document.login.username ? document.login.username.value.trim() : "";
  var p = document.login && document.login.password ? document.login.password.value.trim() : "";

  if (u === SIM_USER && p === SIM_PASS) {
    simSuccess();
    return false;
  }
  simShowError("invalid username or password");
  return false;
}

function simToggle() {
  simEl("simPanel").classList.toggle("open");
}

function simShowCustom() {
  var input = simEl("simCustom");
  var v = input.value.trim();
  if (!v) {
    input.focus();
    return;
  }
  simShowError(v);
}

function simBuildChips() {
  var wrap = simEl("simChips");
  if (!wrap) return;
  SIM_ERRORS.forEach(function (item, i) {
    var btn = document.createElement("button");
    btn.type = "button";
    btn.className = "sim-chip";
    btn.title = item.raw;
    btn.textContent = (i + 1) + ". " + item.short;
    btn.addEventListener("click", function () {
      simShowError(item.raw);
    });
    wrap.appendChild(btn);
  });
}

function simBuildUI() {
  var wrap = document.createElement("div");
  wrap.innerHTML = [
    '<div class="sim-fab" id="simFab">🧪 <span>Simulator</span></div>',
    '<div class="sim-panel" id="simPanel">',
    '  <div class="sim-head">',
    '    <strong>🧪 MikroTik Error Simulator</strong>',
    '    <button type="button" class="sim-x" id="simClose" aria-label="Close">✕</button>',
    '  </div>',
    '  <div class="sim-body">',
    '    <p class="sim-note">এটি টেস্ট কপি — রাউটারে আপলোড করবেন না।<br>সঠিক লগইন: <b>123456</b> / <b>123456</b></p>',
    '    <div class="sim-label">সব MikroTik এরর (১৪টা) — যেটাতে চাপবেন সেটাই দেখাবে</div>',
    '    <div class="sim-chips" id="simChips"></div>',
    '    <div class="sim-label">নিজের মেসেজ (custom)</div>',
    '    <input class="sim-input" id="simCustom" placeholder="যেমন: invalid username or password">',
    '    <button type="button" class="sim-btn" id="simCustomBtn">কাস্টম মেসেজ দেখাও</button>',
    '    <div class="sim-row">',
    '      <button type="button" class="sim-btn sim-ok" id="simOkBtn">✅ সফল লগইন</button>',
    '      <button type="button" class="sim-btn" id="simResetBtn">🔄 রিসেট</button>',
    '    </div>',
    '  </div>',
    '</div>',
    '<div class="sim-success" id="simSuccess">',
    '  <div class="sim-success-card">',
    '    <div class="sim-success-icon">✅</div>',
    '    <div class="sim-success-title">লগইন সফল হয়েছে</div>',
    '    <div class="sim-success-sub">Login successful</div>',
    '    <div class="sim-success-user">ইউজার: <b>123456</b></div>',
    '    <div class="sim-success-note">আসল রাউটারে সফল লগইনে MikroTik সরাসরি ইন্টারনেট পেজে পাঠিয়ে দেয়। এখানে শুধু ডেমো।</div>',
    '    <button type="button" class="sim-btn sim-ok" id="simLogoutBtn">লগআউট / আবার টেস্ট</button>',
    '  </div>',
    '</div>'
  ].join("");

  document.body.appendChild(wrap);

  simEl("simFab").addEventListener("click", simToggle);
  simEl("simClose").addEventListener("click", simToggle);
  simEl("simCustomBtn").addEventListener("click", simShowCustom);
  simEl("simOkBtn").addEventListener("click", simSuccess);
  simEl("simResetBtn").addEventListener("click", simReset);
  simEl("simLogoutBtn").addEventListener("click", simReset);

  simEl("simCustom").addEventListener("keydown", function (e) {
    if (e.key === "Enter") {
      e.preventDefault();
      simShowCustom();
    }
  });

  simBuildChips();
}

document.addEventListener("DOMContentLoaded", function () {
  simBuildUI();

  var box = simEl("loginErrorBox");
  if (box) box.style.display = "none";

  /* ডেমো ডিভাইস তথ্য */
  var chips = document.querySelectorAll(".device-chip");
  if (chips[0]) chips[0].textContent = "IP: 10.5.50.123";
  if (chips[1]) chips[1].textContent = "MAC: AA:BB:CC:11:22:33";
});
