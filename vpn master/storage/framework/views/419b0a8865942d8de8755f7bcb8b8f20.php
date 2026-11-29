<?php $__env->startSection('title', 'Dashboard'); ?>

<?php $__env->startSection('content'); ?>
<?php if (! (auth()->check())): ?>
    <script>window.location.href = "<?php echo e(route('login')); ?>";</script>
<?php endif; ?>

<div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-bold text-brand">📊 Dashboard</h1>
    <form method="POST" action="<?php echo e(route('accounts.sync')); ?>">
        <?php echo csrf_field(); ?>
        <button type="submit" class="bg-brand hover:bg-brand-light text-white px-4 py-2 rounded-lg text-sm font-semibold">🔄 Sync Now</button>
    </form>
</div>

<?php if($err): ?>
    <div class="mb-5 px-4 py-3 bg-amber-100 border border-amber-300 text-amber-800 rounded-lg text-sm"><?php echo e($err); ?></div>
<?php endif; ?>

<div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
    <?php
        $cards = [
            ['label' => 'Total Accounts', 'value' => $stats['total'], 'icon' => '🗂️'],
            ['label' => 'Active', 'value' => $stats['active'], 'icon' => '✅'],
            ['label' => 'Disabled', 'value' => $stats['disabled'], 'icon' => '⛔'],
            ['label' => 'Live Now', 'value' => $stats['live'], 'icon' => '🟢'],
            ['label' => 'Last Sync', 'value' => $stats['synced_at'] ?? '—', 'icon' => '🕒'],
        ];
    ?>
    <?php $__currentLoopData = $cards; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-sm">
            <div class="text-2xl"><?php echo e($c['icon']); ?></div>
            <div class="text-2xl font-bold text-brand truncate"><?php echo e($c['value']); ?></div>
            <div class="text-xs text-slate-500 mt-1"><?php echo e($c['label']); ?></div>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>

<div class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 font-semibold text-brand">🟢 Live Active Sessions</div>
        <?php if(count($live) === 0): ?>
            <div class="p-6 text-sm text-slate-500">কোনো live session নাই।</div>
        <?php else: ?>
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-slate-500 text-xs">
                    <tr>
                        <th class="text-left px-5 py-2.5">User</th>
                        <th class="text-left px-5 py-2.5">Tunnel IP</th>
                        <th class="text-left px-5 py-2.5">From</th>
                        <th class="text-left px-5 py-2.5">Uptime</th>
                        <th class="text-left px-5 py-2.5">Service</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php $__currentLoopData = $live; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <tr>
                            <td class="px-5 py-2.5 font-medium"><?php echo e($a['name']); ?></td>
                            <td class="px-5 py-2.5"><?php echo e($a['address']); ?></td>
                            <td class="px-5 py-2.5"><?php echo e($a['caller-id']); ?></td>
                            <td class="px-5 py-2.5"><?php echo e($a['uptime']); ?></td>
                            <td class="px-5 py-2.5"><?php echo e($a['service']); ?></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-5 self-start">
        <div class="font-semibold text-brand mb-3">🖥️ Server Info</div>
        <?php if($serverInfo): ?>
            <dl class="space-y-2 text-sm">
                <?php $__currentLoopData = $serverInfo; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="flex justify-between border-b border-slate-100 pb-1.5">
                        <dt class="text-slate-500 capitalize"><?php echo e(str_replace('-', ' ', $k)); ?></dt>
                        <dd class="font-medium"><?php echo e($v); ?></dd>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </dl>
        <?php else: ?>
            <div class="text-sm text-slate-500">Connect না হলে server info পাওয়া যাবে না।</div>
        <?php endif; ?>
        <a href="<?php echo e(route('accounts.index')); ?>" class="mt-4 inline-block w-full text-center bg-brand-lime text-brand bg-lime-300 hover:bg-lime-400 px-4 py-2.5 rounded-lg text-sm font-semibold">Account List দেখুন</a>
    </div>
</div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('admin.layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\vpn master\resources\views/admin/dashboard/index.blade.php ENDPATH**/ ?>