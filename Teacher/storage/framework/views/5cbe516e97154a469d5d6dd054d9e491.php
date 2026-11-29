<?php $__env->startSection('title', __('app.ui.signup') . ' - ' . __('app.brand.first') . __('app.brand.second')); ?>

<?php $__env->startSection('content'); ?>
  <div class="mb-5">
    <h1 class="text-xl font-normal text-slate-900"><?php echo e(__('app.ui.register_title')); ?></h1>
    <p class="text-xs text-slate-500 mt-1"><?php echo e(__('app.ui.register_subtitle')); ?></p>
  </div>

  <form method="POST" action="<?php echo e(route('register')); ?>" class="space-y-3.5">
    <?php echo csrf_field(); ?>

    <div>
      <label for="name" class="block text-xs font-normal text-slate-700 mb-1"><?php echo e(__('app.ui.full_name')); ?></label>
      <div class="relative">
        <i data-lucide="user" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
        <input id="name" name="name" type="text" value="<?php echo e(old('name')); ?>" required autofocus autocomplete="name"
               placeholder="<?php echo e(__('app.ui.name_placeholder')); ?>"
               class="w-full pl-9 pr-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 transition">
      </div>
    </div>

    <div>
      <label for="email" class="block text-xs font-normal text-slate-700 mb-1"><?php echo e(__('app.ui.email')); ?></label>
      <div class="relative">
        <i data-lucide="mail" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
        <input id="email" name="email" type="email" value="<?php echo e(old('email')); ?>" required autocomplete="username"
               placeholder="you@example.com"
               class="w-full pl-9 pr-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 transition">
      </div>
    </div>

    <div>
      <label for="phone" class="block text-xs font-normal text-slate-700 mb-1"><?php echo e(__('app.ui.phone_optional')); ?></label>
      <div class="relative">
        <i data-lucide="phone" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
        <input id="phone" name="phone" type="tel" value="<?php echo e(old('phone')); ?>" autocomplete="tel"
               placeholder="017XXXXXXXX"
               class="w-full pl-9 pr-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 transition">
      </div>
    </div>

    <div>
      <label for="password" class="block text-xs font-normal text-slate-700 mb-1"><?php echo e(__('app.ui.password')); ?></label>
      <div class="relative">
        <i data-lucide="lock" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
        <input id="password" name="password" type="password" required autocomplete="new-password"
               placeholder="<?php echo e(__('app.ui.password_placeholder')); ?>"
               class="w-full pl-9 pr-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 transition">
      </div>
    </div>

    <div>
      <label for="password_confirmation" class="block text-xs font-normal text-slate-700 mb-1"><?php echo e(__('app.ui.confirm_password')); ?></label>
      <div class="relative">
        <i data-lucide="lock" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
               placeholder="<?php echo e(__('app.ui.confirm_placeholder')); ?>"
               class="w-full pl-9 pr-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500 transition">
      </div>
    </div>

    <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white font-normal py-3 rounded-xl text-sm tap-effect transition flex items-center justify-center gap-2 shadow-sm shadow-brand-500/25">
      <i data-lucide="user-plus" class="w-4 h-4"></i> <?php echo e(__('app.ui.signup_btn')); ?>

    </button>
  </form>

  <p class="text-center text-xs text-slate-500 mt-5">
    <?php echo e(__('app.ui.have_account')); ?>

    <a href="<?php echo e(route('login')); ?>" class="font-normal text-brand-600 hover:underline"><?php echo e(__('app.ui.login_link')); ?></a>
  </p>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.auth', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\Teacher\resources\views\auth\register.blade.php ENDPATH**/ ?>