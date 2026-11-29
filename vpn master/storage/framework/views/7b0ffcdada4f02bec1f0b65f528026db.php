<?php $__env->startSection('title', 'Settings'); ?>

<?php $__env->startSection('content'); ?>
<div class="max-w-2xl">
    <h1 class="text-2xl font-bold text-brand mb-6">⚙️ Server Settings</h1>

    <form method="POST" action="<?php echo e(route('settings.update')); ?>" id="settingsForm" class="bg-white border border-slate-200 rounded-xl shadow-sm p-6 space-y-4">
        <?php echo csrf_field(); ?>
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1">VPN Server Host (IP)</label>
                <input type="text" name="server_host" id="server_host" value="<?php echo e(old('server_host', $settings['host'])); ?>" required class="w-full border border-slate-300 rounded px-3 py-2 text-sm" placeholder="130.94.54.182">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">API Port</label>
                <input type="number" name="server_port" id="server_port" value="<?php echo e(old('server_port', $settings['port'])); ?>" required min="1" max="65535" class="w-full border border-slate-300 rounded px-3 py-2 text-sm">
            </div>
        </div>
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1">API User</label>
                <input type="text" name="server_user" id="server_user" value="<?php echo e(old('server_user', $settings['user'])); ?>" required class="w-full border border-slate-300 rounded px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">API Password</label>
                <input type="text" name="server_password" id="server_password" value="<?php echo e(old('server_password', $settings['password'])); ?>" class="w-full border border-slate-300 rounded px-3 py-2 text-sm">
            </div>
        </div>

        <div class="flex gap-2 pt-2">
            <button type="submit" class="bg-brand hover:bg-brand-light text-white px-5 py-2.5 rounded-lg text-sm font-semibold">💾 Save</button>
            <button type="button" id="btnTest" class="bg-emerald-600 hover:bg-emerald-500 text-white px-5 py-2.5 rounded-lg text-sm font-semibold">🔌 Test Connection</button>
        </div>
    </form>

    <div id="testResult" class="mt-4 hidden px-4 py-3 rounded-lg text-sm"></div>

    <div class="mt-6 bg-white border border-slate-200 rounded-xl shadow-sm p-5 text-sm text-slate-600 space-y-1">
        <div class="font-semibold text-brand mb-1">ℹ️ Tips</div>
        <div>• Sync বাটন সার্ভার থেকে সব account (secret + NAT port) load করে database-এ রাখে।</div>
        <div>• Add/Edit/Delete সরাসরি MikroTik-এ apply হয় — আলাদা করে login করতে হয় না।</div>
        <div>• Export XLSX আপনার <code class="bg-slate-100 px-1 rounded">vpn server soft.xlsx</code> ফরম্যাটেই বানায়।</div>
        <div>• Default login: <code class="bg-slate-100 px-1 rounded">admin@vpnmaster.local</code> / <code class="bg-slate-100 px-1 rounded">admin123</code></div>
    </div>
</div>

<script>
document.getElementById('btnTest').addEventListener('click', async function() {
    const btn = this, box = document.getElementById('testResult');
    btn.disabled = true; btn.textContent = 'Testing…';
    box.classList.remove('hidden');
    const host = document.getElementById('server_host').value,
          port = document.getElementById('server_port').value,
          user = document.getElementById('server_user').value,
          pass = document.getElementById('server_password').value;
    try {
        const r = await fetch("<?php echo e(route('settings.test')); ?>", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '<?php echo e(csrf_token()); ?>',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ server_host: host, server_port: port, server_user: user, server_password: pass })
        });
        const d = await r.json();
        box.classList.remove('bg-green-100','border','border-green-300','text-green-800','bg-red-100','border-red-300','text-red-800');
        if (d.ok) box.classList.add('bg-green-100','border','border-green-300','text-green-800');
        else box.classList.add('bg-red-100','border','border-red-300','text-red-800');
        box.textContent = d.message;
    } catch (e) {
        box.classList.add('bg-red-100','border','border-red-300','text-red-800');
        box.textContent = 'Test failed: ' + e.message;
    } finally {
        btn.disabled = false; btn.textContent = '🔌 Test Connection';
    }
});
</script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('admin.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\vpn master\resources\views/admin/settings/index.blade.php ENDPATH**/ ?>