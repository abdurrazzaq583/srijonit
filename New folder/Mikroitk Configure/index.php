<?php

declare(strict_types=1);

session_name('mikroitk_configure');
session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Strict',
]);

if (!isset($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(24));
}
?>
<!doctype html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= htmlspecialchars($_SESSION['csrf'], ENT_QUOTES) ?>">
    <title>Mikroitk Configure</title>
    <link rel="stylesheet" href="assets/app.css">
    <link rel="stylesheet" href="assets/pppoe.css">
    <link rel="stylesheet" href="assets/preset.css">
    <link rel="stylesheet" href="assets/script.css">
    <link rel="stylesheet" href="assets/radius.css">
    <link rel="stylesheet" href="assets/guard.css">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="./" aria-label="Mikroitk Configure home">
            <span class="brand-mark">M</span>
            <span><strong>Mikroitk</strong><small>Configure Console</small></span>
        </a>

        <nav class="main-nav" aria-label="Configuration type">
            <button class="nav-item" data-menu="pppoe"><span>01</span> PPPoE <b>READY</b></button>
            <button class="nav-item locked" data-menu="static"><span>02</span> Static <b>SOON</b></button>
            <button class="nav-item active" data-menu="hotspot"><span>03</span> Hotspot <b>ACTIVE</b></button>
            <button class="nav-item" data-menu="manage"><span>04</span> Manage <b>READY</b></button>
            <button class="nav-item" data-menu="preset"><span>05</span> Preset <b>GUIDE</b></button>
            <button class="nav-item" data-menu="radius"><span>06</span> Radius <b>CONFIGURE</b></button>
            <button class="nav-item" data-menu="guard"><span>07</span> Hotspot Guard <b>TTL</b></button>
            <button class="nav-item" data-menu="script"><span>08</span> Preset Script <b>PASTE</b></button>
        </nav>

        <div class="router-chip" id="router-chip">
            <i></i>
            <div><small>ROUTER STATUS</small><strong>Disconnected</strong></div>
        </div>
    </aside>

    <main class="workspace">
        <header class="topbar">
            <div>
                <p class="eyebrow">NETWORK PROVISIONING TOOL</p>
                <h1>Hotspot Setup Wizard</h1>
            </div>
            <button class="button ghost hidden" id="disconnect-button" type="button">Disconnect</button>
        </header>

        <section id="connect-view" class="connect-grid">
            <div class="hero-copy">
                <span class="status-label">ROUTEROS API</span>
                <h2>একটি নিরাপদ Hotspot network তৈরি করুন, ধাপে ধাপে।</h2>
                <p>Router-এর বর্তমান configuration live scan করে শুধু available port ও conflict-free IP range সাজেস্ট করা হবে। প্রতিটি change apply করার আগে আপনি ফলাফল যাচাই করবেন।</p>
                <div class="flow-line">
                    <span>DISCOVER</span><i></i><span>ANALYZE</span><i></i><span>APPLY</span>
                </div>
            </div>

            <form id="connect-form" class="panel connect-card">
                <div class="panel-heading">
                    <div><span>CONNECTION 00</span><h3>Router Access</h3></div>
                    <span class="signal"><i></i><i></i><i></i></span>
                </div>
                <label>Router IP / Hostname<input name="host" value="192.168.88.1" required autocomplete="off"></label>
                <div class="field-row">
                    <label>Admin user<input name="username" value="admin" required autocomplete="username"></label>
                    <label>API port<input name="port" type="number" value="8728" min="1" max="65535" required></label>
                </div>
                <label>Password<input name="password" type="password" autocomplete="current-password" placeholder="Router password"></label>
                <label class="check"><input name="tls" type="checkbox"> API-SSL ব্যবহার করুন (সাধারণত port 8729)</label>
                <div id="connect-message"></div>
                <button class="button primary wide" type="submit"><span>Connect &amp; Scan Router</span><b>→</b></button>
                <p class="security-note">Credential browser storage বা database-এ রাখা হয় না; শুধু server session-এ থাকে।</p>
            </form>
        </section>

        <section id="wizard-view" class="hidden">
            <div class="router-overview" id="router-overview"></div>
            <div class="wizard-layout">
                <ol class="steps" id="steps">
                    <li class="active" data-step="interface"><b>01</b><span>LAN Interface<small>Port ও gateway IP</small></span></li>
                    <li data-step="pool"><b>02</b><span>Address Pool<small>Client IP range</small></span></li>
                    <li data-step="server"><b>03</b><span>Hotspot Server<small>DHCP, DNS ও NAT</small></span></li>
                    <li data-step="profile"><b>04</b><span>Speed Profile<small>Package policy</small></span></li>
                    <li data-step="user"><b>05</b><span>First User<small>Login credential</small></span></li>
                    <li data-step="serverProfile"><b>06</b><span>Server Profile<small>Login method &amp; portal file</small></span></li>
                    <li data-step="finish"><b>✓</b><span>Complete<small>Setup summary</small></span></li>
                </ol>

                <div class="stage">
                    <form class="panel step-panel" data-form="interface">
                        <div class="step-title"><span>STEP 01 / 06</span><h2>Hotspot output port</h2><p>Router scan থেকে একটি খালি physical ether port নির্বাচন করুন।</p></div>
                        <div id="interface-options" class="interface-options"></div>
                        <label>Server IP / Network — বড় বা ছোট subnet বেছে নিন<select name="address" id="address-select" class="input-select" required><option value="">লোড হচ্ছে...</option></select></label>
                        <div class="suggestion" id="subnet-suggestion"></div>
                        <div class="analysis-box"></div>
                        <div class="form-actions"><button type="button" class="button ghost analyze">Analyze step</button><button type="button" class="button primary apply" disabled>Save &amp; Continue →</button></div>
                    </form>

                    <form class="panel step-panel hidden" data-form="pool">
                        <div class="step-title"><span>STEP 02 / 06</span><h2>Client address pool</h2><p>Gateway subnet অনুযায়ী auto-generated range ব্যবহার বা নিজের range দিন।</p></div>
                        <div class="field-row"><label>Pool name<input name="name" value="hotspot-pool" required></label><label>Gateway<input name="gateway" readonly required></label></div>
                        <input name="cidr" type="hidden">
                        <div class="field-row">
                            <label>কতটি client/IP লাগবে?<input name="clients" type="number" min="1" max="65534" value="250"></label>
                            <label>Suggested pool — ক্লায়েন্ট সংখ্যা অনুযায়ী<select name="suggestedRange" id="pool-range-suggest" class="input-select" required><option value="">আগে Step 01 save করুন</option></select></label>
                        </div>
                        <label>IP range<input name="range" required></label>
                        <div class="suggestion" id="pool-suggest-note"></div>
                        <div class="inventory"><h4>Existing pools</h4><div id="existing-pools"></div></div>
                        <div class="analysis-box"></div>
                        <div class="form-actions"><button type="button" class="button ghost analyze">Analyze step</button><button type="button" class="button primary apply" disabled>Save &amp; Continue →</button></div>
                    </form>

                    <form class="panel step-panel hidden" data-form="server">
                        <div class="step-title"><span>STEP 03 / 06</span><h2>Hotspot services</h2><p>DHCP server, DNS resolver, Hotspot server ও source NAT একসাথে তৈরি হবে।</p></div>
                        <div class="field-row"><label>Server name<input name="serverName" value="hotspot1" required></label><label>Server profile<input name="profileName" value="hsprof1" required></label></div>
                        <div class="field-row"><label>Interface<input name="interface" readonly></label><label>Address pool<input name="pool" readonly></label></div>
                        <div class="field-row"><label>Network<input name="network" readonly></label><label>Gateway<input name="gateway" readonly></label></div>
                        <label>Upstream DNS servers<input name="dnsServers" value="8.8.8.8,1.1.1.1"></label>
                        <label>Walled garden hosts (comma separated)<input name="walledGarden" value="torongo.app" placeholder="torongo.app, another-billing.com"></label>
                        <div class="field-row">
                            <label>Idle timeout<select name="idle-timeout" class="input-select"><option value="none">none</option><option>1m</option><option>5m</option><option>10m</option><option>30m</option><option>1h</option><option>6h</option></select></label>
                            <label>Keepalive timeout<select name="keepalive-timeout" class="input-select"><option value="none">none</option><option>1m</option><option>5m</option><option>10m</option><option>30m</option></select></label>
                            <label>Login timeout<select name="login-timeout" class="input-select"><option value="none">none</option><option>1m</option><option>5m</option><option>30m</option><option>1h</option></select></label>
                        </div>
                        <label class="check"><input name="masquerade" type="checkbox" checked> Hotspot subnet-এর জন্য masquerade NAT তৈরি করুন</label>
                        <div class="callout">এই ধাপে শুধু <strong>Hotspot server</strong> তৈরি হয় — DHCP server, DNS, NAT এবং server ও তার profile। Profile-এর নামটা এখানে দেওয়া হয়, কিন্তু profile-এর সব সেটিং (login method, MAC auto-login, cookie lifetime, login DNS, portal file) <strong>Step 06 — Server Profile</strong> থেকে ঠিক হবে। Walled garden host-গুলো login-এর আগে client-এর জন্য খুলে দেওয়া হবে (বিলিং/portal ও payment site)।</div>
                        <div class="analysis-box"></div>
                        <div class="form-actions"><button type="button" class="button ghost analyze">Analyze step</button><button type="button" class="button primary apply" disabled>Save &amp; Continue →</button></div>
                    </form>

                    <form class="panel step-panel hidden" data-form="profile">
                        <div class="step-title"><span>STEP 04 / 06</span><h2>Speed package</h2><p>যত খুশি package যোগ করুন — প্রতিটিতে simultaneous login ও bandwidth আলাদা।</p></div>
                        <div id="profile-rows" class="profile-rows"></div>
                        <template id="profile-row-template">
                            <div class="profile-row">
                                <label>Profile / package name<input data-role="name" required></label>
                                <label>Shared users<input data-role="sharedUsers" type="number" value="1" min="1" max="100"></label>
                                <label>Rate limit (upload/download)<input data-role="rateLimit" placeholder="2M/5M"></label>
                                <button type="button" class="profile-remove" title="এই package সরান" aria-label="এই package সরান">&times;</button>
                            </div>
                        </template>
                        <button type="button" class="button ghost" id="profile-add">+ আরেকটি package যোগ করুন</button>
                        <div class="analysis-box"></div>
                        <div class="form-actions"><button type="button" class="button ghost analyze">Analyze step</button><button type="button" class="button primary apply" disabled>Save &amp; Continue →</button></div>
                    </form>

                    <form class="panel step-panel hidden" data-form="user">
                        <div class="step-title"><span>STEP 05 / 06</span><h2>Create first user</h2><p>Hotspot login test করার জন্য প্রথম voucher/user account তৈরি করুন।</p></div>
                        <div class="field-row"><label>Username / voucher<input name="name" value="test-user" required></label><label>Password<input name="password" type="text" value="123456" required></label></div>
                        <div class="field-row"><label>User profile<input name="profile" readonly></label><label>Hotspot server<input name="server" readonly></label></div>
                        <label>Bind a client MAC (optional) — MAC auto-login enable করতে দিন<input name="macAddress" placeholder="C6:54:1B:DE:27:6F" pattern="([0-9a-fA-F]{2}[:\-]?){5}[0-9a-fA-F]{2}"></label>
                        <div class="suggestion" id="user-mac-suggestion">MAC দিলে ঐ client ছাড়া আর কেউ এই voucher ব্যবহার করতে পারবে না, আর সেই client ভুকে গেলেই password ছাড়াই auto-login হবে।</div>
                        <div class="analysis-box"></div>
                        <div class="form-actions"><button type="button" class="button ghost analyze">Analyze step</button><button type="button" class="button primary apply" disabled>Save &amp; Continue →</button></div>
                    </form>

                    <form class="panel step-panel hidden" data-form="serverProfile">
                        <div class="step-title"><span>STEP 06 / 06</span><h2>Server profile &amp; login portal</h2><p>কোন method দিয়ে client login করবে, MAC auto-login কীভাবে কাজ করবে এবং login page-এর ফাইল কীভাবে আপলোড হবে — সব এখানে ঠিক করা যায়।</p></div>
                        <div class="field-row"><label>Server profile name<input name="profileName" readonly></label><label>Login DNS name<input name="dnsName" value="login.hotspot.local" required></label></div>
                        <div class="field-row"><label>Hotspot gateway<input name="gateway" readonly></label><label>HTTP cookie lifetime<input name="httpCookieLifetime" value="3d" placeholder="3d"></label></div>

                        <h4 class="group-title">Login method — কোনগুলো allow করবেন?</h4>
                        <div class="check-grid">
                            <label class="check"><input type="checkbox" name="loginBy[]" value="mac" checked><strong>mac</strong><small>কোনো password ছাড়াই MAC দিয়ে সরাসরি login। নিচের MAC mode দেখুন।</small></label>
                            <label class="check"><input type="checkbox" name="loginBy[]" value="cookie" checked><strong>cookie</strong><small>একবার login করলে browser-এ cookie সেভ হয়, পরে password চাইবে না।</small></label>
                            <label class="check"><input type="checkbox" name="loginBy[]" value="mac-cookie" checked><strong>mac-cookie</strong><small>MAC + cookie একসাথে। ক্লায়েন্ট সাধারণ hotspot page এলে দ্রুত login হয়।</small></label>
                            <label class="check"><input type="checkbox" name="loginBy[]" value="http-chap" checked><strong>http-chap</strong><small>MikroTik CHAP — captive portal ও Winbox/সাধারণ hotspot login।</small></label>
                            <label class="check"><input type="checkbox" name="loginBy[]" value="http-pap" checked><strong>http-pap</strong><small>সাধারণ HTTP form login (user name + password)।</small></label>
                        </div>
                        <div class="suggestion" id="loginby-suggestion"></div>

                        <div class="field-row">
                            <label>MAC auto-login mode<select name="macAuthMode" class="input-select">
                                <option value="mac-as-username">mac-as-username — RouterOS default, user-এর MAC-এর সাথে মেলে (recommended)</option>
                                <option value="mac-as-username-and-password">mac-as-username-and-password — MAC + নির্দিষ্ট password</option>
                            </select></label>
                            <label>MAC auth password<input name="macAuthPassword" placeholder="শুধু username-and-password mode-এ লাগে"></label>
                        </div>
                        <div class="suggestion" id="macmode-suggestion"></div>
                        <div class="callout">RouterOS 7.x-এ <code>mac-auth-mode</code>-এ মাত্র দুটো মান বৈধ: <code>mac-as-username</code> (default) ও <code>mac-as-username-and-password</code>। MAC auto-login চালু করার আসল শর্ত হলো <strong>user-এর সাথে MAC বাঁধা</strong> — RouterOS client-এর MAC address কে user-এর <code>mac-address</code> field-এর সাথে মেলায়। তাই Step 05-এ (অথবা billing panel থেকে) user-এর MAC দিলেই password ছাড়াই auto-login হবে।</div>

                        <div class="check-grid">
                            <label class="check"><input type="checkbox" name="useRadius"><strong>use-radius</strong><small>Authentication external RADIUS server-এ পাঠাবে। না থাকলে রাখবেন না।</small></label>
                        </div>

                        <h4 class="group-title">Login page (portal) file</h4>
                        <label>HTML directory name<input name="htmlDirectory" placeholder="myportal"></label>
                        <div class="suggestion" id="htmldir-suggestion"></div>
                        <label class="filepick">Portal ফোল্ডার বা ফাইল সিলেক্ট করুন<input type="file" id="portal-files" webkitdirectory multiple></label>
                        <div id="upload-preview" class="inventory"><h4>আপলোড হবে</h4><div id="upload-list"></div></div>

                        <div class="callout">RouterOS-এ login page-এর জন্য একটি <em>directory</em> দরকার। ব্রাউজার থেকে ফোল্ডার সিলেক্ট করলে সেটি router-এ <code>/file</code>-এ একটি directory হিসেবে তৈরি হয় এবং উপরের <code>HTML directory name</code> সেই নামে বসে যাবে।</div>
                        <div class="analysis-box"></div>
                        <div class="form-actions"><button type="button" class="button ghost analyze">Analyze step</button><button type="button" class="button primary apply" disabled>Save &amp; Finish →</button></div>
                    </form>

                    <section class="panel step-panel hidden finish-panel" data-form="finish">
                        <span class="complete-mark">✓</span><p class="eyebrow">CONFIGURATION COMPLETE</p><h2>Hotspot network প্রস্তুত</h2>
                        <p>MikroTik-এর নির্বাচিত port-এ AP/রাউটারের LAN port connect করুন এবং AP-এর DHCP বন্ধ রাখুন।</p>
                        <div id="finish-summary" class="summary-grid"></div>
                        <button type="button" class="button ghost" id="refresh-button">Scan configuration again</button>
                    </section>
                </div>
            </div>
        </section>

        <section id="manage-view" class="hidden">
            <div class="router-overview" id="manage-overview"></div>
            <div class="manage-shell">
                <div class="panel manage-banner">
                    <div>
                        <p class="eyebrow">LIVE MANAGEMENT</p>
                        <h2>Hotspot &amp; System Manager</h2>
                        <p>সব object live পড়া/বদল/মুছে ফেলা যায়। <strong>Analyze &amp; Diagnose</strong> চাপলে পুরো Hotspot stack scan করে সমস্যা + auto-fix দেখাবে — কোনো network engineer লাগবে না।</p>
                    </div>
                    <button class="button primary" id="diagnose-button" type="button">Analyze &amp; Diagnose →</button>
                </div>
                <div id="diagnose-box" class="diagnose-box"></div>
                <div class="panel manager">
                    <div class="manager-tabs" id="manager-tabs"></div>
                    <div class="manager-toolbar">
                        <h3 id="manager-title"></h3>
                        <button class="button primary hidden" id="manager-add" type="button">Add New +</button>
                    </div>
                    <div class="table-wrap"><table class="manager-table" id="manager-table"></table></div>
                </div>
            </div>
        </section>

        <section id="pppoe-view" class="hidden">
            <div class="router-overview" id="pppoe-router-overview"></div>
            <div class="wizard-layout">
                <ol class="steps" id="pppoe-steps">
                    <li class="active" data-pppoe-step="wan"><b>01</b><span>WAN Uplink<small>Internet ও NAT</small></span></li>
                    <li data-pppoe-step="pool"><b>02</b><span>Client Pool<small>Remote IP range</small></span></li>
                    <li data-pppoe-step="profile"><b>03</b><span>PPP Profile<small>Gateway ও speed</small></span></li>
                    <li data-pppoe-step="server"><b>04</b><span>PPPoE Server<small>Output interface</small></span></li>
                    <li data-pppoe-step="secret"><b>05</b><span>Secret User<small>Dial-up account</small></span></li>
                    <li data-pppoe-step="finish"><b>✓</b><span>Complete<small>Setup summary</small></span></li>
                </ol>
                <div class="stage">
                    <form class="panel step-panel" data-pppoe-form="wan">
                        <div class="step-title"><span>STEP 01 / 05</span><h2>WAN internet uplink</h2><p>ISP connection এবং masquerade NAT তৈরি করুন।</p></div>
                        <label>WAN interface<select name="interface" class="input-select" required></select></label>
                        <div class="choice-grid wan-types">
                            <label><input type="radio" name="type" value="dhcp" checked><strong>DHCP Client</strong><small>ISP থেকে auto IP</small></label>
                            <label><input type="radio" name="type" value="pppoe"><strong>PPPoE Client</strong><small>ISP user/password</small></label>
                            <label><input type="radio" name="type" value="static"><strong>Static IP</strong><small>IP ও gateway</small></label>
                        </div>
                        <div class="wan-fields hidden" data-wan-fields="pppoe">
                            <div class="field-row"><label>Client name<input name="pppoeName" value="pppoe-out1"></label><label>ISP username<input name="username" autocomplete="off"></label></div>
                            <label>ISP password<input name="password" type="password" autocomplete="new-password"></label>
                        </div>
                        <div class="wan-fields hidden" data-wan-fields="static">
                            <div class="field-row"><label>WAN address (CIDR)<input name="staticAddress" placeholder="103.x.x.x/30"></label><label>ISP gateway<input name="gateway" placeholder="103.x.x.x"></label></div>
                        </div>
                        <label>DNS servers<input name="dnsServers" value="8.8.8.8,8.8.4.4"></label>
                        <div class="callout">WAN save হলে একই ধাপে idempotent masquerade NAT rule তৈরি/update হবে।</div>
                        <div class="analysis-box"></div>
                        <div class="form-actions"><button type="button" class="button ghost pppoe-analyze">Analyze step</button><button type="button" class="button primary pppoe-apply" disabled>Save &amp; Continue →</button></div>
                    </form>

                    <form class="panel step-panel hidden" data-pppoe-form="pool">
                        <div class="step-title"><span>STEP 02 / 05</span><h2>PPPoE client pool</h2><p>Client remote IP range এবং router-এর virtual local address দিন।</p></div>
                        <div class="field-row"><label>Pool name<input name="name" value="pppoe-pool" required></label><label>Local address<input name="localAddress" value="10.10.10.1" required></label></div>
                        <label>Remote IP range<input name="range" value="10.10.10.2-10.10.10.254" required></label>
                        <div class="inventory"><h4>Existing pools</h4><div id="pppoe-existing-pools"></div></div>
                        <div class="analysis-box"></div>
                        <div class="form-actions"><button type="button" class="button ghost pppoe-analyze">Analyze step</button><button type="button" class="button primary pppoe-apply" disabled>Save &amp; Continue →</button></div>
                    </form>

                    <form class="panel step-panel hidden" data-pppoe-form="profile">
                        <div class="step-title"><span>STEP 03 / 05</span><h2>Bandwidth profile</h2><p>Address, DNS, bandwidth এবং single-login policy নির্ধারণ করুন।</p></div>
                        <label>Profile name<input name="name" value="10Mbps-Pack" required></label>
                        <div class="field-row"><label>Local address<input name="localAddress" readonly required></label><label>Remote pool<input name="remoteAddress" readonly required></label></div>
                        <div class="field-row"><label>DNS servers<input name="dnsServers" value="8.8.8.8,8.8.4.4"></label><label>Rate limit (upload/download)<input name="rateLimit" value="10M/10M"></label></div>
                        <label class="check"><input name="onlyOne" type="checkbox" checked> একটি username দিয়ে একই সময়ে শুধু একটি connection</label>
                        <div class="analysis-box"></div>
                        <div class="form-actions"><button type="button" class="button ghost pppoe-analyze">Analyze step</button><button type="button" class="button primary pppoe-apply" disabled>Save &amp; Continue →</button></div>
                    </form>

                    <form class="panel step-panel hidden" data-pppoe-form="server">
                        <div class="step-title"><span>STEP 04 / 05</span><h2>PPPoE output server</h2><p>Client router-গুলো যে physical port দিয়ে dial করবে সেটি নির্বাচন করুন।</p></div>
                        <div id="pppoe-interface-options" class="interface-options"></div>
                        <div class="field-row"><label>Service name<input name="serviceName" value="PPPoE-Service" required></label><label>Default profile<input name="defaultProfile" readonly required></label></div>
                        <label class="check"><input name="oneSession" type="checkbox" checked> একই host/MAC থেকে একটি session</label>
                        <div class="callout">PAP, CHAP, MSCHAP1 এবং MSCHAP2 authentication enable হবে।</div>
                        <div class="analysis-box"></div>
                        <div class="form-actions"><button type="button" class="button ghost pppoe-analyze">Analyze step</button><button type="button" class="button primary pppoe-apply" disabled>Save &amp; Continue →</button></div>
                    </form>

                    <form class="panel step-panel hidden" data-pppoe-form="secret">
                        <div class="step-title"><span>STEP 05 / 05</span><h2>Create first secret</h2><p>Client router থেকে dial test করার জন্য প্রথম account তৈরি করুন।</p></div>
                        <div class="field-row"><label>Username<input name="name" value="user1" required></label><label>Password<input name="password" type="text" value="123456" required></label></div>
                        <label>PPP profile<input name="profile" readonly required></label>
                        <div class="analysis-box"></div>
                        <div class="form-actions"><button type="button" class="button ghost pppoe-analyze">Analyze step</button><button type="button" class="button primary pppoe-apply" disabled>Save &amp; Finish →</button></div>
                    </form>

                    <section class="panel step-panel hidden finish-panel" data-pppoe-form="finish">
                        <span class="complete-mark">✓</span><p class="eyebrow">PPPOE CONFIGURATION COMPLETE</p><h2>Dial-up service প্রস্তুত</h2>
                        <p>MikroTik output port থেকে client router-এর WAN port-এ cable দিন এবং secret username/password দিয়ে PPPoE dial করুন।</p>
                        <div id="pppoe-finish-summary" class="summary-grid"></div>
                        <button type="button" class="button ghost" id="pppoe-refresh-button">Scan PPPoE configuration again</button>
                    </section>
                </div>
            </div>
        </section>
        <section id="preset-view" class="hidden">
            <div class="preset-guide panel">
                <div class="step-title"><span>WINBOX GUIDE</span><h2>নতুন MikroTik — WinBox দিয়ে ধাপে ধাপে সেটআপ</h2><p>চারটি ধাপ শেষ হলে local network internet পাবে, তারপর ISP-এর দেওয়া SSTP Client-এর কাজগুলো শুরু করা যাবে।</p></div>

                <div class="wb-diagram">
                    <p class="wb-diagram-title">একটি port-ই দুই দিকে কাজ করে</p>
                    <div class="wb-row">
                        <div class="wb-node"><em>ISP</em><small>ইন্টারনেট</small></div>
                        <div class="wb-link"><span class="wb-dir">&#8592; in</span><b>ether1 = WAN</b><span class="wb-dir">out &#8594;</span></div>
                        <div class="wb-node hot"><em>Router</em><small>MikroTik</small></div>
                        <div class="wb-link"><span class="wb-dir">in &#8592;</span><b>ether2 = LAN</b><span class="wb-dir">&#8594; out</span></div>
                        <div class="wb-node"><em>PC / Switch</em><small>আপনার ডিভাইস</small></div>
                    </div>
                    <p class="wb-diagram-note">তাই <code>ether1</code> STEP 1-এ ISP-এর IP পাওয়ার জন্য, আর STEP 4-এ NAT-এর <code>out. interface</code> হিসেবে — দুটো কাজ, একই port। <strong>in</strong> মানে ISP থেকে ঢোকা, <strong>out</strong> মানে ইন্টারনেটে বেরোনো — traffic-এর দিক, port-এর পরিচয় নয়।</p>
                </div>

                <article class="guide-block">
                    <h3><b>STEP 1</b> WAN Port Setup (Internet Connection)</h3>
                    <p>আপনার ISP-এর লাইন যে port-এ লাগবে (ধরুন <code>ether1</code>), সেটাকে WAN হিসেবে configure করতে হবে।</p>
                    <p class="wb-tag"><span>WAN</span> = ISP-এর দিকে port — ISP থেকে IP এখানেই আসে, আর ইন্টারনেটে বেরানো traffic-ও এখান দিয়েই যায় (উপরের ছবিটা দেখুন)।</p>
                    <ol class="bullet-list ordered">
                        <li>WinBox দিয়ে আপনার MikroTik-এ login করুন</li>
                        <li>Left menu থেকে <strong>IP → DHCP Client</strong> এ click করুন</li>
                        <li><strong>+</strong> (Add) button-এ click করুন — নতুন একটি window আসবে</li>
                        <li><strong>Interface</strong>: dropdown থেকে ISP-র লাইন যে port-এ লাগানো আছে সেটা select করুন (যেমন <code>ether1</code>)</li>
                        <li><strong>Add Default Route</strong>: <code>yes</code> — এটা থাকতেই হবে</li>
                        <li><strong>Use Peer DNS</strong>: <code>yes</code></li>
                        <li><strong>Apply</strong> → <strong>OK</strong></li>
                    </ol>
                    <p class="note ok">Connection ঠিক থাকলে কিছুক্ষণের মধ্যেই status-এ <code>bound</code> দেখাবে, আর ISP থেকে IP পেয়ে যাবে।</p>
                </article>

                <article class="guide-block">
                    <h3><b>STEP 2</b> LAN Port &amp; Local IP Setup (Local Network)</h3>
                    <p>আপনার local router বা switch-এর সাথে যে port-এ connect থাকবে (ধরুন <code>ether2</code>), সেখানে local network বা IP address setup করতে হবে।</p>
                    <p class="wb-tag"><span>LAN</span> = আপনার ডিভাইসের দিকে port — ইন্টারনেট এই port দিয়েই PC, switch, AP-তে পৌঁছায়, আর ডিভাইসের চাওয়া এখান দিয়েই রাউটারে আসে।</p>
                    <ol class="bullet-list ordered">
                        <li>Left menu থেকে <strong>IP → Addresses</strong> এ click করুন</li>
                        <li><strong>+</strong> (Add) button-এ click করুন</li>
                        <li><strong>Address</strong>: <code>192.168.88.1/24</code> — আপনার ইচ্ছামতো local subnet-ও দিতে পারেন</li>
                        <li><strong>Network</strong>: <code>192.168.88.0</code> (নিজে থেকেই default হিসেবে নিয়ে নেবে)</li>
                        <li><strong>Interface</strong>: dropdown থেকে <code>ether2</code> select করুন — একাধিক port-এ switch ব্যবহার করলে আগে একটি Bridge create করে সেই bridge interface select করুন</li>
                        <li><strong>Apply</strong> → <strong>OK</strong></li>
                    </ol>
                </article>

                <article class="guide-block">
                    <h3><b>STEP 3</b> DHCP Server Setup (Local devices-এর জন্য auto IP)</h3>
                    <p>Local PC বা mobile যেন automatic IP পায়, তার জন্য DHCP Server setup করতে হবে।</p>
                    <ol class="bullet-list ordered">
                        <li>Left menu থেকে <strong>IP → DHCP Server</strong> এ click করুন</li>
                        <li><strong>DHCP Setup</strong> button-এ click করুন — একটি pop-up window আসবে</li>
                        <li><strong>DHCP Server Interface</strong>: <code>ether2</code> select করে <strong>Next</strong> — bridge বানিয়ে থাকলে সেই bridge-ই select করুন</li>
                        <li><strong>DHCP Address Space</strong>: <code>192.168.88.0/24</code> → <strong>Next</strong></li>
                        <li><strong>Gateway for DHCP Network</strong>: <code>192.168.88.1</code> → <strong>Next</strong></li>
                        <li><strong>Addresses to Give Out</strong>: <code>192.168.88.2 - 192.168.88.254</code> → <strong>Next</strong></li>
                        <li><strong>DNS Servers</strong>: Default রাখুন, অথবা Google DNS (<code>8.8.8.8</code>, <code>8.8.4.4</code>) → <strong>Next</strong></li>
                        <li><strong>Lease Time</strong>: Default রেখে <strong>Next</strong>, শেষে <strong>OK</strong></li>
                    </ol>
                </article>

                <article class="guide-block">
                    <h3><b>STEP 4</b> NAT / Masquerade Setup (Internet Access)</h3>
                    <p>Local network থেকে internet access পাওয়ার জন্য NAT rule add করতে হবে। ডিভাইস যখন ইন্টারনেটে কিছু চায়, তখন router তার IP-কে নিজের WAN IP-তে বদলে দেয় (masquerade), যাতে ISP থেকে উত্তর ঠিকানায় ফিরে আসে।</p>
                    <ol class="bullet-list ordered">
                        <li>Left menu থেকে <strong>IP → Firewall</strong> এ click করুন</li>
                        <li>উপরে <strong>NAT</strong> tab-এ click করুন</li>
                        <li><strong>+</strong> (Add) button-এ click করুন</li>
                        <li><strong>General</strong> tab → <strong>Chain</strong>: <code>srcnat</code> select করুন (মানে traffic-এর উৎস পরিবর্তন)</li>
                        <li><strong>Out. Interface</strong>: dropdown থেকে WAN port (<code>ether1</code>) নির্বাচন করুন। ডিভাইসের traffic বাইরে যাওয়ার সময় ইন্টারনেটের দিকে যে port দিয়ে বের হয়, সেটিই এখানে বসে — তাই <strong>LAN port (<code>ether2</code>) নয়</strong>। ঘরগুলোর মধ্যে সেই একই <code>ether1</code>।</li>
                        <li><strong>Action</strong> tab → <strong>Action</strong>: dropdown থেকে <code>masquerade</code> select করুন (মানে প্রতিটি LAN ডিভাইসের IP-কে router-এর WAN IP-তে লুকিয়ে দেওয়া)</li>
                        <li><strong>Apply</strong> → <strong>OK</strong></li>
                    </ol>
                    <p class="note ok">এই কাজগুলো সম্পূর্ণ হলে আপনার local network internet access পেতে শুরু করবে। এরপর ISP-এর দেওয়া SSTP Client-এর কাজগুলো (<strong>PPP → SSTP Client</strong>) সফলভাবে সম্পন্ন করতে পারবেন।</p>
                </article>
            </div>
        </section>
        <section id="script-view" class="hidden">
            <div class="sc-shell">
                <div class="panel sc-banner">
                    <div>
                        <p class="eyebrow">PRESET SCRIPT</p>
                        <h2>WAN / LAN প্রিসেট — এক পেস্টে RouterOS সেটআপ</h2>
                        <p>রাউটার থেকে লাইভ কনফিগ পড়ে ফিল্ডগুলো আগেই ভরা হয়। আপনি শুধু <strong>WAN (ISP) port</strong> আর <strong>LAN (client) port</strong> বেছে নিন — নিচে রেডি টার্মিনাল script তৈরি হবে। একই port-ই in ও out দুই দিকেই কাজ করে, তাই NAT-এর <code>out-interface</code> হবে WAN, LAN নয়।</p>
                    </div>
                    <span class="sc-badge" id="script-badge">OFFLINE</span>
                </div>

                <div class="sc-grid">
                    <form class="panel sc-form" id="script-form" autocomplete="off">
                        <div class="panel-heading">
                            <div><span>STEP 01</span><h3>WAN / ISP uplink</h3></div>
                        </div>
                        <label>WAN port — ISP-এর লাইন, in ও out একই port
                            <select name="wanInterface" id="script-wan" class="input-select"></select>
                        </label>
                        <div class="suggestion" id="script-wan-note"></div>

                        <label>WAN কানেকশন কীভাবে আসে?
                            <select name="wanMode" id="script-wan-mode" class="input-select">
                                <option value="dhcp">DHCP Client — ISP থেকে অটো IP</option>
                                <option value="pppoe">PPPoE Client — user / password</option>
                                <option value="static">Static IP — ISP নিজে দিয়েছে</option>
                                <option value="none">আগে থেকেই কনফিগার করা আছে — কিছু যোগ করব না</option>
                            </select>
                        </label>

                        <div class="field-row hidden" id="script-pppoe-fields">
                            <label>PPPoE user<input name="pppoeUser" placeholder="ISP-এর দেওয়া user"></label>
                            <label>PPPoE password<input name="pppoePassword" type="password" placeholder="password"></label>
                        </div>

                        <div class="field-row hidden" id="script-static-fields">
                            <label>WAN IP / CIDR<input name="wanAddress" placeholder="203.0.113.5/24"></label>
                            <label>ISP gateway<input name="wanGateway" placeholder="203.0.113.1"></label>
                        </div>

                        <div class="panel-heading">
                            <div><span>STEP 02</span><h3>LAN port ও subnet</h3></div>
                        </div>
                        <label>LAN port(s) — একাধিক বাছলে bridge তৈরি হবে
                            <select name="lanPorts[]" id="script-lan" class="input-select sc-multi" multiple size="5"></select>
                        </label>
                        <div class="suggestion" id="script-lan-note"></div>

                        <div class="field-row">
                            <label>LAN gateway IP<input name="lanAddress" id="script-lan-ip" placeholder="192.168.88.1"></label>
                            <label>Subnet
                                <select name="lanCidr" id="script-cidr" class="input-select">
                                    <option value="24">/24 — 254 client (recommended)</option>
                                    <option value="23">/23 — 510 client</option>
                                    <option value="22">/22 — 1022 client</option>
                                    <option value="16">/16 — বড় নেটওয়ার্ক</option>
                                    <option value="25">/25 — 126 client</option>
                                    <option value="26">/26 — 62 client</option>
                                </select>
                            </label>
                        </div>

                        <label>DHCP pool range
                            <input name="poolRange" id="script-pool" placeholder="192.168.88.2-192.168.88.254">
                        </label>
                        <div class="field-row">
                            <label>Pool name<input name="poolName" id="script-pool-name" placeholder="lan-pool"></label>
                            <label>DNS servers<input name="dnsServers" id="script-dns" placeholder="1.1.1.1,8.8.8.8"></label>
                        </div>

                        <div class="sc-toggles">
                            <label class="check"><input type="checkbox" name="dhcp" id="script-dhcp" checked> <span><strong>DHCP server</strong><small>client-রা অটো IP পাবে</small></span></label>
                            <label class="check"><input type="checkbox" name="nat" id="script-nat" checked> <span><strong>NAT masquerade</strong><small>out-interface = WAN</small></span></label>
                            <label class="check"><input type="checkbox" name="dnsResolver" id="script-dns-resolver" checked> <span><strong>DNS resolver</strong><small>রাউটার নিজেই DNS দেবে</small></span></label>
                        </div>

                        <div class="panel-heading">
                            <div><span>OPTIONAL</span><h3>SSTP client</h3></div>
                        </div>
                        <label class="check"><input type="checkbox" name="sstp" id="script-sstp-toggle"> <span><strong>SSTP client যোগ করব</strong><small>tunnel তৈরি হবে, default route নেবে না</small></span></label>
                        <div id="script-sstp-fields" class="hidden">
                            <label>SSTP host<input name="sstpHost" placeholder="vpn.torongo.app"></label>
                            <div class="field-row">
                                <label>User<input name="sstpUser" placeholder="torongo10033-1"></label>
                                <label>Password<input name="sstpPassword" type="password" placeholder="password"></label>
                            </div>
                        </div>

                        <div class="sc-actions">
                            <button type="button" class="button ghost" id="script-scan">Scan router</button>
                            <button type="submit" class="button primary" id="script-generate">Generate script</button>
                        </div>
                        <div id="script-message"></div>
                    </form>

                    <div class="panel sc-output-panel">
                        <div class="panel-heading">
                            <div><span>TERMINAL</span><h3>Paste-ready script</h3></div>
                            <div class="sc-output-actions">
                                <button class="button ghost" id="script-copy" type="button">Copy</button>
                                <button class="button ghost" id="script-download" type="button">.rsc</button>
                            </div>
                        </div>
                        <div id="script-warnings"></div>
                        <pre id="script-output" class="sc-output" spellcheck="false">Router connect করে "Scan router" চাপুন, অথবা সরাসরি Generate script চাপুন…</pre>

                        <div class="inventory">
                            <h4>Existing configuration (live)</h4>
                            <div id="script-inventory"><small>রাউটার connect করলে বর্তমান কনফিগ এখানে দেখা যাবে।</small></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <section id="radius-view" class="hidden">
            <div class="router-overview" id="radius-router-overview"></div>
            <div class="wizard-layout">
                <ol class="steps" id="radius-steps">
                    <li class="active" data-radius-step="server"><b>01</b><span>Radius Server<small>Billing server + secret</small></span></li>
                    <li data-radius-step="profile"><b>02</b><span>Hotspot Profile<small>use-radius + accounting</small></span></li>
                    <li data-radius-step="attributes"><b>03</b><span>User Group<small>Mikrotik-Group</small></span></li>
                    <li data-radius-step="coa"><b>04</b><span>CoA / Disconnect<small>Session control</small></span></li>
                    <li data-radius-step="firewall"><b>05</b><span>Firewall<small>Open Radius ports</small></span></li>
                    <li data-radius-step="finish"><b>✓</b><span>Complete<small>Setup summary</small></span></li>
                </ol>
                <div class="stage">
                    <form class="panel step-panel" data-radius-form="server">
                        <div class="step-title"><span>STEP 01 / 05</span><h2>Radius server যোগ করা</h2><p>বিলিং server-এর ঠিকানা ও shared secret RouterOS-এ যোগ হবে। এ ছাড়া login লোকাল database-এই খুঁজবে।</p></div>
                        <label>Billing server address<input name="address" placeholder="billing.example.com-এর IP" required autocomplete="off"></label>
                        <label>Shared secret<input name="secret" type="password" placeholder="Panel-এর shared secret" required autocomplete="new-password"></label>
                        <div class="field-row">
                            <label>Authentication port<input name="authenticationPort" type="number" value="1812" min="1" max="65535"></label>
                            <label>Accounting port<input name="accountingPort" type="number" value="1813" min="1" max="65535"></label>
                        </div>
                        <div class="field-row">
                            <label>Service<input name="service" value="hotspot" required></label>
                            <label>Timeout<input name="timeout" value="300ms" placeholder="300ms"></label>
                        </div>
                        <div class="inventory"><h4>Existing Radius servers</h4><div id="radius-existing-servers"></div></div>
                        <div class="rd-note"><strong>মনে রাখুন:</strong> WinBox-এর <code>PPP → RADIUS</code> মেনুটি রাউটারের নিজস্ব Radius server (User Manager)। আপনার দরকার Radius <em>client</em> — তাই এখানে <code>service=hotspot</code> দিয়ে বিলিং server-কেই নির্দেশ করা হচ্ছে।</div>
                        <div class="analysis-box"></div>
                        <div class="form-actions"><button type="button" class="button ghost radius-analyze">Analyze step</button><button type="button" class="button primary radius-apply" disabled>Save &amp; Continue →</button></div>
                    </form>

                    <form class="panel step-panel hidden" data-radius-form="profile">
                        <div class="step-title"><span>STEP 02 / 05</span><h2>Hotspot profile-এ Radius চালু</h2><p>এই profile-এর user-দের login ও usage হিসাব বিলিং server-এ যাবে।</p></div>
                        <label>Hotspot server profile<select name="profileName" class="input-select" required><option value="">Loading...</option></select></label>
                        <div class="inventory"><h4>RouterOS-এর সব Hotspot profile</h4><div id="radius-server-profiles"></div></div>
                        <label>Billing server address<input name="serverAddress" readonly></label>
                        <label class="check"><input name="useRadius" type="checkbox" checked> <strong>Use RADIUS</strong> — login-এর অনুরোধ বিলিং server-এ পাঠান (এটা না দিলে লোকাল database থেকেই login হবে)</label>
                        <label class="check"><input name="radiusAccounting" type="checkbox" checked> <strong>Radius accounting</strong> — usage হিসাব বিলিং server-এ জমা হবে</label>
                        <div class="field-row">
                            <label>Interim update<input name="interimUpdate" value="5m" placeholder="5m বা received"></label>
                            <label>NAS port type<input name="nasPortType" value="wireless-802.11" placeholder="wireless-802.11"></label>
                        </div>
                        <div class="field-row">
                            <label>MAC format<input name="macFormat" value="XX:XX:XX:XX:XX:XX"></label>
                            <label>Default domain (optional)<input name="defaultDomain" placeholder="example.com"></label>
                        </div>
                        <label>Location name (optional)<input name="locationName" placeholder="এই রাউটারের পরিচয়, একাধিক site-এ থাকলে কাজে লাগে"></label>
                        <div class="rd-note warn"><code>received</code> দিলে হিসাবের ফ্রিকোয়েন্সি বিলিং server ঠিক করবে। নির্দিষ্ট সময় (যেমন <code>5m</code>) দিলে বিলিং dashboard live হিসাব দেখাবে।</div>
                        <div class="analysis-box"></div>
                        <div class="form-actions"><button type="button" class="button ghost radius-analyze">Analyze step</button><button type="button" class="button primary radius-apply" disabled>Save &amp; Continue →</button></div>
                    </form>

                    <form class="panel step-panel hidden" data-radius-form="attributes">
                        <div class="step-title"><span>STEP 03 / 05</span><h2>Mikrotik-Group এর local profile</h2><p>বিলিং server যে group নাম পাঠাবে, RouterOS-এ হুবহু ওই নামের একটি profile না থাকলে গতি ও quota কাজ করবে না।</p></div>
                        <label>Group name (বিলিং panel-এ যা পাঠানো হয়)<input name="groupName" placeholder="যেমন: default" required></label>
                        <div class="field-row">
                            <label>Shared users<input name="sharedUsers" type="number" value="1" min="1" max="100"></label>
                            <label>Rate limit (upload/download)<input name="rateLimit" placeholder="2M/5M"></label>
                        </div>
                        <div class="field-row">
                            <label>Session timeout<input name="sessionTimeout" placeholder="1h"></label>
                            <label>Idle timeout<input name="idleTimeout" placeholder="5m বা none"></label>
                        </div>
                        <div class="inventory"><h4>Existing Hotspot user profiles</h4><div id="radius-user-profiles"></div></div>
                        <div class="rd-note"><strong>রুটে কেন জরুরি:</strong> বিলিং server থেকে <code>Mikrotik-Rate-Limit</code>, <code>Mikrotik-Total-Limit</code> বা <code>Session-Timeout</code> এলে RouterOS সেগুলো এই local profile-এর সাথে মিলিয়ে session সাজায়। নাম না মিললে সব attribute উপেক্ষা করা হয়।</div>
                        <div class="analysis-box"></div>
                        <div class="form-actions"><button type="button" class="button ghost radius-analyze">Analyze step</button><button type="button" class="button primary radius-apply" disabled>Save &amp; Continue →</button></div>
                    </form>

                    <form class="panel step-panel hidden" data-radius-form="coa">
                        <div class="step-title"><span>STEP 04 / 05</span><h2>CoA / Disconnect চালু করা</h2><p>বিলিং server যেন চলমান সেশনের গতি বদলাতে বা package শেষ হলে সেশন ছিঁড়ে দিতে পারে।</p></div>
                        <label class="check"><input name="accept" type="checkbox" checked> <strong>Accept unsolicited messages</strong> — RouterOS ডিফল্টভাবে CoA/DM শোনে না, এটা না দিলে billing থেকে সেশন নিয়ন্ত্রণ কাজ করবে না</label>
                        <label>Incoming port<input name="incomingPort" type="number" value="1700" min="1" max="65535"></label>
                        <div class="rd-note"><strong>গুরুত্বপূর্ণ:</strong> RouterOS কেবল যে IP গুলো <code>/radius</code> তালিকায় আছে সেই ঠিকানা থেকে আসা CoA/DM গ্রহণ করে। অন্য কোনো IP থেকে আসা অনুরোধ এড়িয়ে যাওয়া হয়।</div>
                        <div class="analysis-box"></div>
                        <div class="form-actions"><button type="button" class="button ghost radius-analyze">Analyze step</button><button type="button" class="button primary radius-apply" disabled>Save &amp; Continue →</button></div>
                    </form>

                    <form class="panel step-panel hidden" data-radius-form="firewall">
                        <div class="step-title"><span>STEP 05 / 05</span><h2>ফায়ারওয়ালে Radius port খুলে দেওয়া</h2><p>বিলিং server থেকে আসা authentication, accounting ও CoA packet রাউটার গ্রহণ করবে।</p></div>
                        <label>Billing server address<input name="serverAddress" readonly required></label>
                        <div class="inventory"><h4>Existing Radius firewall rules</h4><div id="radius-firewall-rules"></div></div>
                        <div class="rd-note warn">Rule-টি শুধু বিলিং server-এর IP থেকে UDP <code>1700, 1812, 1813</code> allow করবে — বাকি সব traffic-এর জন্য port খোলা হবে না।</div>
                        <div class="analysis-box"></div>
                        <div class="form-actions"><button type="button" class="button ghost radius-analyze">Analyze step</button><button type="button" class="button primary radius-apply" disabled>Save &amp; Finish ✓</button></div>
                    </form>

                    <section class="panel step-panel hidden finish-panel" data-radius-form="finish">
                        <span class="complete-mark">✓</span><p class="eyebrow">RADIUS CONFIGURATION COMPLETE</p><h2>বিলিং server যুক্ত হয়েছে</h2>
                        <p>এখন Hotspot user লগইন করলে authentication ও usage হিসাব বিলিং server-এ যাবে, আর package শেষ হলে সেশন নিজে থেকে বন্ধ হবে।</p>
                        <div id="radius-finish-summary" class="summary-grid"></div>
                        <p class="rd-note"><strong>পরবর্তী পদক্ষেপ:</strong> বিলিং panel-এ এই রাউটারের NAS IP ও shared secret register করা আছে কিনা নিশ্চিত করুন, এবং panel-এর MikroTik dictionary (vendor <code>14988</code>) install করা আছে কিনা দেখুন — না থাকলে গতির লিমিট কাজ করবে না।</p>
                        <p class="rd-note warn"><strong>PPPoE-এর Radius কনফিগারেশন আসছে।</strong> এই wizard শুধু Hotspot (captive portal) কনফিগার করে। PPPoE-তে কমান্ড আলাদা — <code>/ppp aaa set use-radius=yes accounting=yes interim-update=5m</code> — সেটি পরের release-এ যোগ হবে।</p>
                        <button type="button" class="button ghost" id="radius-refresh-button">Scan Radius configuration again</button>
                    </section>
                </div>
            </div>
        </section>

        <section id="guard-view" class="hidden">
            <div class="router-overview" id="guard-overview"></div>

            <div class="guard-shell">
                <div class="panel guard-banner">
                    <div>
                        <p class="eyebrow">ONE USER · ONE DEVICE</p>
                        <h2>Hotspot Tether Guard</h2>
                        <p>প্রাইমারি ডিভাইস ছাড়া তার পেছনে যুক্ত (মোবাইল হটস্পট, USB/WiFi tether, NAT রাউটার) কোনো ডিভাইস ইন্টারনেট পাবে না। শুধু <code>HS-TTL:</code> কমেন্টের mangle rule তৈরি/মোছা হয় — IP, DHCP, NAT, Filter, Hotspot user কিছুই বদলায় না।</p>
                    </div>
                    <span class="guard-badge" id="guard-badge">—</span>
                </div>

                <div id="guard-status" class="guard-status"></div>

                <div class="guard-grid">
                    <div class="panel guard-card">
                        <div class="panel-heading">
                            <div><span>WHICH PORT</span><h3>Hotspot interface</h3></div>
                        </div>
                        <label>Interface<select id="guard-interface" class="input-select"></select></label>
                        <div class="suggestion" id="guard-interface-note"></div>

                        <label class="check"><input type="checkbox" id="guard-killv6"> <span><strong>IPv6 বন্ধ করুন</strong><small>TTL rule শুধু IPv4-এ কাজ করে — IPv6 চালু থাকলে টিথার্ড ডিভাইস বাইপাস করতে পারে।</small></span></label>
                        <label class="check"><input type="checkbox" id="guard-shared"> <span><strong>shared-users=1</strong><small>সব hotspot user profile-এ একই user দিয়ে একাধিক ডিভাইস লগইন বন্ধ করবে।</small></span></label>

                        <div class="guard-actions">
                            <button class="button ghost" id="guard-analyze" type="button">Analyze</button>
                            <button class="button primary" id="guard-enable" type="button" disabled>Enable protection</button>
                            <button class="button ghost guard-danger" id="guard-remove" type="button">Remove rules</button>
                        </div>
                        <div id="guard-message"></div>
                    </div>

                    <div class="panel guard-card">
                        <div class="panel-heading">
                            <div><span>LIVE ROUTER STATE</span><h3>Rule counters</h3></div>
                            <button class="button ghost" id="guard-refresh" type="button">Refresh</button>
                        </div>
                        <div id="guard-rules" class="guard-rules"></div>
                        <div id="guard-test-note" class="suggestion"></div>
                    </div>
                </div>

                <div class="panel guard-card" id="guard-plan-card">
                    <div class="panel-heading">
                        <div><span>ANALYZE RESULT</span><h3>এই Apply কী করবে</h3></div>
                    </div>
                    <div id="guard-plan"></div>
                </div>

                <div class="panel guard-card">
                    <div class="panel-heading">
                        <div><span>ONE USER → ONE MAC</span><h3>Device binding</h3></div>
                    </div>
                    <p class="guard-hint">এক ইউজার শুধু একটি নির্দিষ্ট ডিভাইস থেকে লগইন করবে — MAC বাঁধলে password জানা অন্য কেউ ওই ইউজার ব্যবহার করতে পারবে না।</p>
                    <div class="guard-bind">
                        <label>Hotspot user<select id="guard-user" class="input-select"></select></label>
                        <label>MAC address<input id="guard-mac" placeholder="AA:BB:CC:DD:EE:FF" autocomplete="off"></label>
                        <button class="button primary" id="guard-bind" type="button">Bind MAC</button>
                    </div>
                    <div id="guard-bind-message"></div>
                    <div class="inventory"><h4>সব hotspot user</h4><div id="guard-users"></div></div>
                </div>

                <div class="panel guard-card">
                    <div class="panel-heading">
                        <div><span>LIVE</span><h3>Active sessions</h3></div>
                    </div>
                    <div class="table-wrap"><table class="manager-table" id="guard-active"></table></div>
                </div>
            </div>
        </section>
    </main>
</div>
<div class="modal-backdrop hidden" id="modal-backdrop">
    <div class="modal-panel panel">
        <div class="modal-head">
            <h3 id="modal-title"></h3>
            <button class="button ghost" id="modal-close" type="button">×</button>
        </div>
        <form id="modal-form" class="modal-form"></form>
    </div>
</div>
<div class="toast" id="toast" role="status"></div>
<script src="assets/app.js"></script>
<script src="assets/script.js"></script>
</body>
</html>
