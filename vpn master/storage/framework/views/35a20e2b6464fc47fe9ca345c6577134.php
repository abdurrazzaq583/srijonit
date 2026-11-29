<?php $__env->startSection('title', 'VPN Accounts'); ?>

<?php $__env->startSection('content'); ?>
<div class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <h1 class="text-2xl font-bold text-brand">👥 VPN Accounts <span class="text-slate-400 text-sm font-normal">(<?php echo e(count($accounts)); ?>)</span></h1>
    <div class="flex gap-2">
        <a href="<?php echo e(route('accounts.create')); ?>" class="bg-brand hover:bg-brand-light text-white px-4 py-2 rounded-lg text-sm font-semibold">+ New Account</a>
        <a href="<?php echo e(route('accounts.export')); ?>" class="bg-slate-700 hover:bg-slate-600 text-white px-4 py-2 rounded-lg text-sm font-semibold">⬇️ Export XLSX</a>
        <form method="POST" action="<?php echo e(route('accounts.import')); ?>" enctype="multipart/form-data" class="flex items-center gap-2">
            <?php echo csrf_field(); ?>
            <input type="file" name="file" accept=".xlsx" required class="text-sm">
            <button type="submit" class="bg-emerald-600 hover:bg-emerald-500 text-white px-4 py-2 rounded-lg text-sm font-semibold">⬆️ Import</button>
            <a href="<?php echo e(route('accounts.template')); ?>" onclick="event.preventDefault(); openDemoModal(); return false;" class="bg-amber-500 hover:bg-amber-400 text-white px-4 py-2 rounded-lg text-sm font-semibold">📄 Demo Format</a>
        </form>
        <form method="POST" action="<?php echo e(route('accounts.sync')); ?>">
            <?php echo csrf_field(); ?>
            <button type="submit" class="bg-blue-600 hover:bg-blue-500 text-white px-4 py-2 rounded-lg text-sm font-semibold">🔄 Sync</button>
        </form>
    </div>
</div>

<?php if($demoMode): ?>
    <div class="mb-5 px-4 py-3 bg-amber-100 border border-amber-300 text-amber-800 rounded-lg text-sm">
        ⚠️ VPN সার্ভারের সাথে connect হলো না — এখন offline/demo মোডে database-এর account গুলো দেখানো হচ্ছে। Live status দেখতে <a href="<?php echo e(route('settings')); ?>" class="underline font-semibold">Settings</a>-এ server configure করুন।
    </div>
<?php endif; ?>

<form method="GET" action="<?php echo e(route('accounts.index')); ?>" class="mb-5 flex flex-wrap items-end gap-4 bg-white border border-slate-200 rounded-xl shadow-sm p-3">
    <div>
        <label class="block text-xs font-semibold text-slate-500 mb-1">Connection Status</label>
        <select name="status" class="border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white">
            <option value="all" <?php if($status === 'all'): echo 'selected'; endif; ?>>All</option>
            <option value="online" <?php if($status === 'online'): echo 'selected'; endif; ?>>🟢 Online</option>
            <option value="offline" <?php if($status === 'offline'): echo 'selected'; endif; ?>>● Offline</option>
        </select>
    </div>
    <div>
        <label class="block text-xs font-semibold text-slate-500 mb-1">Account State</label>
        <select name="state" class="border border-slate-300 rounded-lg px-3 py-2 text-sm bg-white">
            <option value="all" <?php if($state === 'all'): echo 'selected'; endif; ?>>All</option>
            <option value="enabled" <?php if($state === 'enabled'): echo 'selected'; endif; ?>>✅ Enabled</option>
            <option value="disabled" <?php if($state === 'disabled'): echo 'selected'; endif; ?>>⛔ Disabled</option>
        </select>
    </div>
    <div class="flex-1 min-w-[220px]">
        <label class="block text-xs font-semibold text-slate-500 mb-1">🔎 Search</label>
        <div class="flex gap-2">
            <input type="text" name="search" value="<?php echo e($search); ?>" placeholder="Name, Pass, IP, Port, Company, Phone..." class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
            <button type="submit" class="bg-brand hover:bg-brand-light text-white px-5 py-2 rounded-lg text-sm font-semibold whitespace-nowrap">🔍 Filter</button>
        </div>
    </div>
    <?php if($status !== 'all' || $state !== 'all' || $search !== ''): ?>
        <a href="<?php echo e(route('accounts.index')); ?>" class="text-sm text-slate-500 hover:text-brand py-2">✕ Clear filter</a>
    <?php endif; ?>
</form>

<?php if(count($accounts) === 0): ?>
    <div class="bg-white border border-slate-200 rounded-xl p-10 text-center text-slate-500 text-sm">
        <?php if($status === 'all' && $state === 'all' && $search === ''): ?>
            কোনো account নাই। “Sync Now” চেপে সার্ভার থেকে load করুন, নয়তো নতুন account যোগ করুন।
        <?php else: ?>
            এই ফিল্টারের সাথে মিলে এমন কোনো account নাই।
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-slate-500 text-xs">
                <tr>
                    <th class="text-left px-4 py-3">User</th>
                    <th class="text-left px-4 py-3">Assign User</th>
                    <th class="text-left px-4 py-3">Status</th>
                    <th class="text-left px-4 py-3">Fixed IP</th>
                    <th class="text-left px-4 py-3">API Port</th>
                    <th class="text-left px-4 py-3">Winbox Port</th>
                    <th class="text-left px-4 py-3">Web Port</th>
                    <th class="text-center px-4 py-3">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php $__currentLoopData = $accounts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php
                        $live = $liveMap[$a->name] ?? null;
                        $status = $a->disabled ? 'disabled' : ($live ? 'live' : 'offline');
                    ?>
                    <tr class="hover:bg-slate-50" data-acc-id="<?php echo e($a->id); ?>">
                        <td class="px-4 py-3">
                            <div class="text-xs font-semibold text-slate-400">User</div>
                            <div class="font-medium"><?php echo e($a->name); ?></div>
                            <div class="text-xs text-slate-500"><span class="font-semibold text-slate-400">Pass:</span> <?php echo e($a->password); ?></div>
                            <?php if($a->web_port): ?>
                                <div class="text-xs mt-0.5"><a href="https://<?php echo e($a->connect_to); ?>:<?php echo e($a->web_port); ?>" target="_blank" class="text-blue-600 hover:underline">🌐 <?php echo e($a->connect_to); ?>:<?php echo e($a->web_port); ?></a></div>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3" data-assign-cell>
                            <?php if($a->company_name || $a->proprietor_name || $a->phone): ?>
                                <div class="text-slate-800"><?php echo e($a->company_name ?: '—'); ?></div>
                                <div class="text-xs text-slate-500"><?php echo e($a->proprietor_name); ?></div>
                                <div class="text-xs text-slate-400"><?php echo e($a->phone); ?></div>
                            <?php else: ?>
                                <span class="text-slate-300">বরাদ্দ হয়নি</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3">
                            <?php if($status === 'live'): ?>
                                <span class="inline-block px-2 py-0.5 rounded-full bg-green-100 text-green-700 text-xs font-semibold">🟢 LIVE · <?php echo e($live['uptime']); ?></span>
                            <?php elseif($status === 'disabled'): ?>
                                <span class="inline-block px-2 py-0.5 rounded-full bg-slate-200 text-slate-600 text-xs font-semibold">⛔ Disabled</span>
                            <?php else: ?>
                                <span class="inline-block px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 text-xs font-semibold">● Offline</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 font-mono text-xs"><?php echo e($a->fixed_ip ?: '—'); ?></td>
                        <td class="px-4 py-3 font-mono text-xs"><?php echo e($a->api_port ?: '—'); ?> <span class="text-slate-400">→<?php echo e($a->api_to); ?></span></td>
                        <td class="px-4 py-3 font-mono text-xs"><?php echo e($a->winbox_port ?: '—'); ?> <span class="text-slate-400">→<?php echo e($a->winbox_to); ?></span></td>
                        <td class="px-4 py-3 font-mono text-xs"><?php echo e($a->web_port ?: '—'); ?> <span class="text-slate-400">→<?php echo e($a->web_to); ?></span></td>
                        <td class="px-4 py-3">
                            <div class="grid grid-cols-2 gap-1.5 justify-items-center">
                                <button type="button" onclick="openAssign('<?php echo e($a->id); ?>', <?php echo e(json_encode($a->company_name)); ?>, <?php echo e(json_encode($a->proprietor_name)); ?>, <?php echo e(json_encode($a->phone)); ?>)" class="px-2.5 py-1 bg-violet-50 hover:bg-violet-100 text-violet-700 rounded text-xs font-semibold">Assign</button>
                                <a href="<?php echo e(route('accounts.edit', $a)); ?>" class="px-2.5 py-1 bg-blue-50 hover:bg-blue-100 text-blue-700 rounded text-xs font-semibold">Edit</a>
                                <form method="POST" action="<?php echo e(route('accounts.toggle', $a)); ?>">
                                    <?php echo csrf_field(); ?>
                                    <button type="submit" class="px-2.5 py-1 <?php echo e($a->disabled ? 'bg-green-50 hover:bg-green-100 text-green-700' : 'bg-slate-100 hover:bg-slate-200 text-slate-600'); ?> rounded text-xs font-semibold"><?php echo e($a->disabled ? 'Enable' : 'Disable'); ?></button>
                                </form>
                                <form method="POST" action="<?php echo e(route('accounts.destroy', $a)); ?>" onsubmit="return confirm('Delete <?php echo e($a->name); ?>?')">
                                    <?php echo csrf_field(); ?>
                                    <?php echo method_field('DELETE'); ?>
                                    <button type="submit" class="px-2.5 py-1 bg-red-50 hover:bg-red-100 text-red-700 rounded text-xs font-semibold">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>


<div id="demoModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-lg overflow-hidden">
        <div class="px-5 py-4 bg-amber-500 text-white flex items-center justify-between">
            <div class="font-bold text-lg">📄 Demo Format File</div>
            <button type="button" onclick="closeDemoModal()" class="text-amber-100 hover:text-white text-2xl leading-none">×</button>
        </div>
        <div class="p-5 space-y-4 max-h-[70vh] overflow-y-auto">
            <p class="text-sm text-slate-600">ফাইলটা <b>ডাউনলোড করে</b> গুগল শিট/এক্সেলে <b>ডেটা বসিয়ে আবার Upload</b> করবেন। Import করলে প্রতি সারিতে যা হবে:</p>

            <div class="bg-slate-50 border border-slate-200 rounded-xl p-4 space-y-3 text-sm">
                <h3 class="font-bold text-slate-800">✅ Import করলে কী হয়</h3>
                <ul class="space-y-2 text-slate-700">
                    <li>📋 <b>সফটওয়্যারে</b> ডেটা সেভ হবে <span class="text-slate-400">+</span> <b>MikroTik সার্ভারে</b> VPN create/update হবে — একইসাথে, লাইভ</li>
                    <li>🔁 <b>আগে থাকা account</b> → পাসওয়ার্ড/আইপি/পোর্ট আপডেট হয়</li>
                    <li>🆕 <b>নতুন account</b> → ppp secret + ৩টা NAT rule (API/Winbox/Web) বানিয়ে auto fixed IP দেয়</li>
                    <li>👤 <b>Assign</b> (কোম্পানি/মালিক/ফোন) → DB-তে সেভ + রাউটার comment-এও যায়</li>
                </ul>
            </div>

            <div class="bg-amber-50 border border-amber-300 rounded-xl p-4 space-y-2 text-sm">
                <h3 class="font-bold text-amber-900">⚠️ খেয়াল রাখবেন</h3>
                <ul class="space-y-2 text-amber-800">
                    <li>🔑 <b>Pass খালি</b> থাকলে user-এর নামই password হয়</li>
                    <li>🌐 <b>Fixed_IP ফাঁকা</b> → নিজে থেকে ফ্রি IP (10.10.10.x) নেয়</li>
                    <li>🔌 Mikrotik-end পোর্ট ফাঁকা → <b>8728 / 8291 / 80</b> ধরে নেয়</li>
                    <li>🚨 <b>ডেমো সারি edit না করে upload দিলে</b> torongo101–103 নামে <u>সত্যিকারের account</u> বানিয়ে ফেলবে</li>
                    <li>✏️ তাই upload-এর আগে প্রতিটা সারি <b>নিজের need-মতো বদলে নিন</b></li>
                </ul>
            </div>
        </div>
        <div class="px-5 py-4 border-t border-slate-100 flex items-center gap-2">
            <a href="<?php echo e(route('accounts.template')); ?>" class="bg-brand hover:bg-brand-light text-white px-5 py-2.5 rounded-lg text-sm font-bold">⬇️ Demo Format Download</a>
            <button type="button" onclick="closeDemoModal()" class="bg-slate-100 hover:bg-slate-200 text-slate-600 px-5 py-2.5 rounded-lg text-sm font-semibold">Close</button>
        </div>
    </div>
</div>

<script>
function openDemoModal() {
    document.getElementById('demoModal').classList.remove('hidden');
}
function closeDemoModal() {
    document.getElementById('demoModal').classList.add('hidden');
}
</script>


<div id="assignModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/40">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-md mx-4 overflow-hidden">
        <div class="px-5 py-4 bg-brand text-white flex items-center justify-between">
            <div>
                <div class="font-bold">👤 Assign VPN Account</div>
                <div id="assignUser" class="text-xs text-slate-300 mt-0.5"></div>
            </div>
            <button type="button" onclick="closeAssign()" class="text-slate-300 hover:text-white text-xl leading-none">×</button>
        </div>
        <div class="p-5 space-y-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Company Name</label>
                <input type="text" id="f_company" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm" placeholder="ISP / Company name">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Proprietor Name</label>
                <input type="text" id="f_proprietor" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm" placeholder="Owner name">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Phone Number</label>
                <input type="text" id="f_phone" class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm" placeholder="01XXXXXXXXX">
            </div>
            <div id="assignMsg" class="hidden px-3 py-2 rounded-lg text-sm"></div>
        </div>
        <div class="px-5 py-4 border-t border-slate-100 flex gap-2">
            <button type="button" onclick="saveAssign()" class="bg-brand hover:bg-brand-light text-white px-5 py-2 rounded-lg text-sm font-semibold">💾 Save</button>
            <button type="button" onclick="closeAssign()" class="bg-slate-100 hover:bg-slate-200 text-slate-600 px-5 py-2 rounded-lg text-sm font-semibold">Close</button>
        </div>
    </div>
</div>

<script>
let assignAccountId = null;

function openAssign(id, company, proprietor, phone) {
    assignAccountId = id;
    document.getElementById('assignUser').textContent = 'Account: ' + document.querySelector('[data-acc-id="' + id + '"]')?.textContent.trim() || '';
    document.getElementById('f_company').value = company || '';
    document.getElementById('f_proprietor').value = proprietor || '';
    document.getElementById('f_phone').value = phone || '';
    const msg = document.getElementById('assignMsg');
    msg.classList.add('hidden');
    document.getElementById('assignModal').classList.remove('hidden');
}

function closeAssign() {
    document.getElementById('assignModal').classList.add('hidden');
    assignAccountId = null;
}

async function saveAssign() {
    const msg = document.getElementById('assignMsg');
    const data = {
        company_name: document.getElementById('f_company').value,
        proprietor_name: document.getElementById('f_proprietor').value,
        phone: document.getElementById('f_phone').value,
    };
    try {
        const res = await fetch("<?php echo e(route('accounts.assign', ':id')); ?>".replace(':id', assignAccountId), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '<?php echo e(csrf_token()); ?>', 'Accept': 'application/json' },
            body: JSON.stringify(data),
        });
        const j = await res.json();
        msg.classList.remove('hidden');
        if (j.ok) {
            msg.classList.add('bg-green-100', 'text-green-800');
            msg.textContent = j.message;
            const cell = document.querySelector('[data-acc-id="' + assignAccountId + '"]').closest('tr').querySelector('[data-assign-cell]');
            cell.innerHTML = data.company_name || data.proprietor_name || data.phone
                ? '<div class="text-slate-800">' + (data.company_name || '—') + '</div><div class="text-xs text-slate-500">' + (data.proprietor_name || '') + '</div><div class="text-xs text-slate-400">' + (data.phone || '') + '</div>'
                : '<span class="text-slate-300">বরাদ্দ হয়নি</span>';
            setTimeout(closeAssign, 900);
        } else {
            msg.classList.add('bg-red-100', 'text-red-800');
            msg.textContent = j.message || 'Save করতে পারেনি।';
        }
    } catch (e) {
        msg.classList.remove('hidden');
        msg.classList.add('bg-red-100', 'text-red-800');
        msg.textContent = 'Error: ' + e.message;
    }
}
</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('admin.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\vpn master\resources\views/admin/vpn/index.blade.php ENDPATH**/ ?>