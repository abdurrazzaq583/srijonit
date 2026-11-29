<?php $__env->startSection('title', $account ? 'Edit '.$account->name : 'New Account'); ?>

<?php $__env->startSection('content'); ?>
<div class="max-w-2xl">
    <div class="flex items-center justify-between mb-6">
        <h1 class="text-2xl font-bold text-brand"><?php echo e($account ? '✏️ Edit '.$account->name : '➕ New VPN Account'); ?></h1>
        <a href="<?php echo e(route('accounts.index')); ?>" class="text-sm text-slate-500 hover:text-brand">← Back</a>
    </div>

    <?php if($account): ?>
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <div id="fieldMsg"></div>

    <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-6">
        <div class="text-xs text-slate-400 mb-4">যে field-টি বদলাতে চান তার পাশের ✏️ icon-এ ক্লিক করুন — edit-টি খুলবে। একাধিক field খুলতে পারবেন, তারপর নিচের <b>Save All</b> বাটনে একসাথে save হবে।</div>

        <div class="flex items-center justify-between py-2.5 border-b border-slate-100">
            <div>
                <div class="text-xs text-slate-500">VPN User</div>
                <div class="font-mono text-sm text-slate-800 mt-0.5"><?php echo e($account->name); ?></div>
            </div>
            <span class="text-xs bg-slate-100 text-slate-500 px-2 py-1 rounded">লকড 🔒</span>
        </div>

        <div class="flex items-center justify-between py-2.5 border-b border-slate-100">
            <div>
                <div class="text-xs text-slate-500">Connect To (Server IP)</div>
                <div class="font-mono text-sm text-slate-800 mt-0.5"><?php echo e($account->connect_to ?? $connectTo); ?></div>
            </div>
            <span class="text-xs bg-slate-100 text-slate-500 px-2 py-1 rounded">লকড 🔒</span>
        </div>

        <?php $__currentLoopData = [
            ['password', '🔑 VPN Password', $account->password ?? '', 'text'],
            ['fixed_ip', '📌 Fixed IP', $account->fixed_ip ?? '', 'text'],
            ['api_port', '🔌 API Port (সার্ভার)', $account->api_port, 'number'],
            ['winbox_port', '🔌 Winbox Port (সার্ভার)', $account->winbox_port, 'number'],
            ['web_port', '🔌 Web Port (সার্ভার)', $account->web_port, 'number'],
            ['api_to', '🖥️ API → (ইউজার)', $account->api_to, 'number'],
            ['winbox_to', '🖥️ Winbox → (ইউজার)', $account->winbox_to, 'number'],
            ['web_to', '🖥️ Web → (ইউজার)', $account->web_to, 'number'],
        ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$key, $label, $val, $type]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="flex items-center justify-between gap-3 py-2.5 border-b border-slate-100 group">
            <div class="flex-1 min-w-0">
                <div class="text-xs text-slate-500"><?php echo e($label); ?></div>
                <div class="font-mono text-sm text-slate-800 mt-0.5" data-view="<?php echo e($key); ?>"><?php echo e($val === null || $val === '' ? '—' : $val); ?></div>
                <input type="<?php echo e($type); ?>" data-input="<?php echo e($key); ?>" value="<?php echo e($val); ?>" min="1" max="65535" class="hidden w-full border border-slate-300 rounded px-3 py-1.5 text-sm font-mono">
            </div>
            <button type="button" onclick="toggleEdit('<?php echo e($key); ?>')" id="pencil-<?php echo e($key); ?>" class="shrink-0 text-slate-400 hover:text-brand" title="Edit <?php echo e($key); ?>">✏️</button>
        </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

        <div class="pt-4 flex items-center gap-3">
            <button type="button" id="saveAll" onclick="saveAll()" disabled class="disabled:opacity-50 bg-brand hover:bg-brand-light text-white px-6 py-2.5 rounded-lg text-sm font-semibold">✓ Save All</button>
            <a href="<?php echo e(route('accounts.index')); ?>" class="bg-slate-100 hover:bg-slate-200 text-slate-600 px-6 py-2.5 rounded-lg text-sm font-semibold">Cancel</a>
        </div>
    </div>

    <script>
        const ACCOUNT_ID = <?php echo e($account->id); ?>;
        const CSRF = document.querySelector('meta[name="csrf-token"]').content;

        function openInputs() {
            return [...document.querySelectorAll('[data-input]:not(.hidden)')];
        }

        function refresh() {
            const n = openInputs().length;
            const btn = document.getElementById('saveAll');
            btn.disabled = n === 0;
            btn.textContent = n > 0 ? '✓ Save All (' + n + ')' : '✓ Save All';
        }

        function toggleEdit(key) {
            const input = document.querySelector('[data-input="' + key + '"]');
            const open = input.classList.contains('hidden');
            if (open) {
                document.querySelector('[data-view="' + key + '"]').classList.add('hidden');
                input.classList.remove('hidden');
                input.focus();
                document.getElementById('pencil-' + key).classList.add('text-brand');
            } else {
                document.querySelector('[data-view="' + key + '"]').classList.remove('hidden');
                input.classList.add('hidden');
                document.getElementById('pencil-' + key).classList.remove('text-brand');
            }
            refresh();
        }

        function closeAll() {
            openInputs().forEach((inp) => {
                const key = inp.dataset.input;
                inp.classList.add('hidden');
                document.querySelector('[data-view="' + key + '"]').classList.remove('hidden');
                document.getElementById('pencil-' + key).classList.remove('text-brand');
            });
            refresh();
        }

        function flash(msg, ok) {
            const el = document.getElementById('fieldMsg');
            el.className = 'mb-4 px-4 py-3 rounded-lg text-sm ' + (ok ? 'bg-green-100 border border-green-300 text-green-800' : 'bg-red-100 border border-red-300 text-red-800');
            el.textContent = msg;
            setTimeout(() => { el.className = ''; el.textContent = ''; }, 5000);
        }

        async function saveAll() {
            const inputs = openInputs();
            if (!inputs.length) return;
            const btn = document.getElementById('saveAll');
            const original = btn.textContent;
            btn.disabled = true;
            btn.textContent = '⏳ Saving...';

            const failed = [];
            for (const inp of inputs) {
                const key = inp.dataset.input;
                try {
                    const res = await fetch('/accounts/' + ACCOUNT_ID + '/field', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
                        body: JSON.stringify({ field: key, value: inp.value }),
                    });
                    const j = await res.json();
                    if (j.ok) {
                        const view = document.querySelector('[data-view="' + key + '"]');
                        view.textContent = j.value === '' || j.value === null ? '—' : j.value;
                    } else {
                        failed.push(key);
                    }
                } catch (e) {
                    failed.push(key);
                }
            }

            const done = inputs.length - failed.length;
            if (done > 0 && failed.length === 0) {
                flash(done + ' টি field আপডেট হয়েছে ✅', true);
                closeAll();
            } else if (failed.length > 0) {
                inputs.forEach((inp) => {
                    if (!failed.includes(inp.dataset.input)) { toggleEdit(inp.dataset.input); }
                });
                flash(done > 0 ? done + ' টি field হয়েছে ✅, কিন্তু ব্যর্থ: ' + failed.join(', ') + ' (এগুলো খোলা রইল)' : 'আপডেট ব্যর্থ: ' + failed.join(', '), false);
            }
            btn.textContent = original;
            refresh();
        }

        document.querySelectorAll('[data-input]').forEach((inp) => {
            inp.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') { e.preventDefault(); saveAll(); }
                if (e.key === 'Escape') { toggleEdit(inp.dataset.input); }
            });
        });
    </script>

    <?php else: ?>

    <form method="POST" action="<?php echo e(route('accounts.store')); ?>" class="bg-white border border-slate-200 rounded-xl shadow-sm p-6 space-y-5">
        <?php echo csrf_field(); ?>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1">VPN User <span class="text-red-500">*</span></label>
                <input type="text" name="name" value="<?php echo e(old('name')); ?>" required class="w-full border border-slate-300 rounded px-3 py-2 text-sm" placeholder="torongo101">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">VPN Password</label>
                <input type="text" name="password" value="<?php echo e(old('password')); ?>" class="w-full border border-slate-300 rounded px-3 py-2 text-sm" placeholder="খালি রাখলে = user নাম">
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1">Connect To (Server IP)</label>
                <input type="text" name="connect_to" value="<?php echo e(old('connect_to', $connectTo)); ?>" class="w-full border border-slate-300 rounded px-3 py-2 text-sm" placeholder="130.94.54.182">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Fixed IP</label>
                <input type="text" name="fixed_ip" value="<?php echo e(old('fixed_ip', $suggestedIp)); ?>" class="w-full border border-slate-300 rounded px-3 py-2 text-sm font-mono" placeholder="10.10.10.xxx">
            </div>
        </div>

        <div class="border-t border-slate-200 pt-4">
            <div class="text-sm font-semibold text-brand mb-3">🔌 VPN Server End Ports <span class="font-normal text-slate-400 text-xs">(এই port দিয়ে client শেষ হবে)</span></div>
            <div class="grid grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1">API Port</label>
                    <input type="number" name="api_port" value="<?php echo e(old('api_port')); ?>" min="1" max="65535" class="w-full border border-slate-300 rounded px-3 py-2 text-sm" placeholder="20001">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Winbox Port</label>
                    <input type="number" name="winbox_port" value="<?php echo e(old('winbox_port')); ?>" min="1" max="65535" class="w-full border border-slate-300 rounded px-3 py-2 text-sm" placeholder="20101">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Web Port</label>
                    <input type="number" name="web_port" value="<?php echo e(old('web_port')); ?>" min="1" max="65535" class="w-full border border-slate-300 rounded px-3 py-2 text-sm" placeholder="20201">
                </div>
            </div>
        </div>

        <div class="border-t border-slate-200 pt-4">
            <div class="text-sm font-semibold text-brand mb-3">🖥️ User Mikrotik End Ports <span class="font-normal text-slate-400 text-xs">(সার্ভারে ঢোকার port)</span></div>
            <div class="grid grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1">API →</label>
                    <input type="number" name="api_to" value="<?php echo e(old('api_to', 8728)); ?>" min="1" max="65535" class="w-full border border-slate-300 rounded px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Winbox →</label>
                    <input type="number" name="winbox_to" value="<?php echo e(old('winbox_to', 8291)); ?>" min="1" max="65535" class="w-full border border-slate-300 rounded px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Web →</label>
                    <input type="number" name="web_to" value="<?php echo e(old('web_to', 80)); ?>" min="1" max="65535" class="w-full border border-slate-300 rounded px-3 py-2 text-sm">
                </div>
            </div>
        </div>

        <div class="flex gap-2 pt-2">
            <button type="submit" class="bg-brand hover:bg-brand-light text-white px-6 py-2.5 rounded-lg text-sm font-semibold">Create Account</button>
            <a href="<?php echo e(route('accounts.index')); ?>" class="bg-slate-100 hover:bg-slate-200 text-slate-600 px-6 py-2.5 rounded-lg text-sm font-semibold">Cancel</a>
        </div>
    </form>

    <?php endif; ?>
</div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('admin.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\vpn master\resources\views/admin/vpn/form.blade.php ENDPATH**/ ?>