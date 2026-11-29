<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $__env->yieldContent('title', 'VPN Master'); ?> — <?php echo e(config('app.name')); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config = { theme: { extend: { colors: { brand: { DEFAULT: '#0f172a', light: '#1e293b', lime: '#84cc16' } } } } };</script>
</head>
<body class="bg-slate-100 text-slate-800">
<div class="flex min-h-screen">
    <?php if(auth()->guard()->check()): ?>
    <aside class="w-60 bg-brand text-slate-300 flex flex-col shrink-0">
        <div class="px-5 py-5 border-b border-slate-700">
            <div class="text-white font-bold text-lg tracking-wide">VPN MASTER</div>
            <div class="text-[11px] text-slate-400 mt-0.5">MikroTik SSTP Manager</div>
        </div>
        <nav class="flex-1 py-4 px-3 space-y-1 text-sm">
            <a href="<?php echo e(route('dashboard')); ?>" class="block px-3 py-2 rounded hover:bg-slate-800 <?php if(request()->routeIs('dashboard')): ?> bg-slate-800 text-white <?php endif; ?>">📊 Dashboard</a>
            <a href="<?php echo e(route('accounts.index')); ?>" class="block px-3 py-2 rounded hover:bg-slate-800 <?php if(request()->routeIs('accounts.*')): ?> bg-slate-800 text-white <?php endif; ?>">👥 VPN Accounts</a>
            <a href="<?php echo e(route('settings')); ?>" class="block px-3 py-2 rounded hover:bg-slate-800 <?php if(request()->routeIs('settings')): ?> bg-slate-800 text-white <?php endif; ?>">⚙️ Settings</a>
        </nav>
        <div class="p-4 border-t border-slate-700 text-xs">
            <div class="text-white"><?php echo e(auth()->user()->name); ?></div>
            <div class="text-slate-500"><?php echo e(auth()->user()->email); ?></div>
            <a href="<?php echo e(route('logout')); ?>" class="mt-2 inline-block px-3 py-1.5 bg-red-600 hover:bg-red-500 text-white rounded text-xs">Logout</a>
        </div>
    </aside>
    <?php endif; ?>
    <main class="flex-1 p-6 <?php if(auth()->guard()->check()): ?> max-w-[1200px] <?php endif; ?>">
        <?php if(session('success')): ?>
            <div class="mb-4 px-4 py-3 bg-green-100 border border-green-300 text-green-800 rounded-lg text-sm"><?php echo e(session('success')); ?></div>
        <?php endif; ?>
        <?php if(session('error')): ?>
            <div class="mb-4 px-4 py-3 bg-red-100 border border-red-300 text-red-800 rounded-lg text-sm"><?php echo e(session('error')); ?></div>
        <?php endif; ?>
        <?php if($errors->any()): ?>
            <div class="mb-4 px-4 py-3 bg-red-100 border border-red-300 text-red-800 rounded-lg text-sm">
                <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><div>• <?php echo e($e); ?></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        <?php endif; ?>
        <?php echo $__env->yieldContent('content'); ?>
    </main>
</div>
</body>
</html><?php /**PATH C:\xampp\htdocs\vpn master\resources\views/admin/layouts/app.blade.php ENDPATH**/ ?>