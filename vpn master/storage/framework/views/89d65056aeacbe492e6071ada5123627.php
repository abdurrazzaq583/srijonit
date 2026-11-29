<?php $__env->startSection('title', 'Login'); ?>

<?php $__env->startSection('content'); ?>
<div class="min-h-[70vh] flex items-center justify-center">
    <div class="w-full max-w-sm">
        <div class="bg-brand rounded-t-lg px-6 py-5">
            <div class="text-white font-bold text-xl">VPN MASTER</div>
            <div class="text-slate-400 text-xs mt-1">MikroTik SSTP Server Management</div>
        </div>
        <form method="POST" action="<?php echo e(route('login')); ?>" class="bg-white border border-t-0 border-slate-200 rounded-b-lg shadow p-6 space-y-4">
            <?php echo csrf_field(); ?>
            <div>
                <label class="block text-sm font-medium mb-1">Email</label>
                <input type="email" name="email" value="<?php echo e(old('email')); ?>" required autofocus class="w-full border border-slate-300 rounded px-3 py-2 text-sm" placeholder="admin@vpnmaster.local">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Password</label>
                <input type="password" name="password" required class="w-full border border-slate-300 rounded px-3 py-2 text-sm" placeholder="••••••••">
            </div>
            <button type="submit" class="w-full bg-brand hover:bg-brand-light text-white font-semibold py-2.5 rounded text-sm">Login</button>
        </form>
    </div>
</div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('admin.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\vpn master\resources\views/admin/auth/login.blade.php ENDPATH**/ ?>