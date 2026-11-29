<?php $__env->startSection('title', __('app.ui.nav_dashboard')); ?>
<?php $__env->startSection('heading', __('app.ui.nav_dashboard')); ?>

<?php $__env->startSection('content'); ?>
  <?php
    $cards = [
      ['label' => __('app.ui.stat_jobs'), 'value' => $stats['jobs'], 'sub' => __('app.ui.stat_jobs_sub', ['count' => $stats['active_jobs']]), 'icon' => 'file-text', 'color' => 'brand'],
      ['label' => __('app.ui.stat_tutors'), 'value' => $stats['tutors'], 'sub' => __('app.ui.stat_tutors_sub', ['count' => $stats['verified']]), 'icon' => 'users', 'color' => 'blue'],
      ['label' => __('app.ui.stat_applications'), 'value' => $stats['applications'], 'sub' => __('app.ui.stat_applications_sub'), 'icon' => 'send', 'color' => 'amber'],
      ['label' => __('app.ui.stat_locations'), 'value' => $stats['locations'], 'sub' => __('app.ui.stat_locations_sub'), 'icon' => 'map-pin', 'color' => 'rose'],
    ];
    $colorMap = [
      'brand' => 'bg-brand-50 text-brand-700',
      'blue'  => 'bg-blue-50 text-blue-700',
      'amber' => 'bg-amber-50 text-amber-700',
      'rose'  => 'bg-rose-50 text-rose-700',
    ];
  ?>

  <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-6">
    <?php $__currentLoopData = $cards; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $card): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
      <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm">
        <div class="flex items-center justify-between mb-3">
          <div class="w-10 h-10 rounded-xl <?php echo e($colorMap[$card['color']]); ?> flex items-center justify-center">
            <i data-lucide="<?php echo e($card['icon']); ?>" class="w-5 h-5"></i>
          </div>
        </div>
        <div class="text-2xl font-normal text-slate-900"><?php echo e($card['value']); ?></div>
        <div class="text-xs font-normal text-slate-600 mt-0.5"><?php echo e($card['label']); ?></div>
        <div class="text-[11px] text-slate-400 mt-0.5"><?php echo e($card['sub']); ?></div>
      </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
  </div>

  <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm">
      <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100">
        <h2 class="font-normal text-slate-800 text-sm flex items-center gap-2"><i data-lucide="send" class="w-4 h-4 text-brand-600"></i> <?php echo e(__('app.ui.recent_applications')); ?></h2>
        <a href="<?php echo e(route('admin.applications.index')); ?>" class="text-xs font-normal text-brand-700 hover:underline"><?php echo e(__('app.ui.all_view')); ?></a>
      </div>
      <div class="divide-y divide-slate-100">
        <?php $__empty_1 = true; $__currentLoopData = $recentApplications; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $app): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
          <div class="px-5 py-3 flex items-center justify-between gap-3">
            <div class="min-w-0">
              <div class="text-sm font-normal text-slate-800 truncate"><?php echo e($app->applicant_name); ?></div>
              <div class="text-xs text-slate-400 truncate"><?php echo e(optional($app->tuitionJob)->title ?? __('app.ui.deleted_circular')); ?></div>
            </div>
            <span class="text-[11px] px-2 py-0.5 rounded-full font-normal <?php echo e($app->status === 'accepted' ? 'bg-brand-50 text-brand-700' : ($app->status === 'rejected' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700')); ?>">
              <?php echo e(__('app.ui.status_' . ($app->status === 'approved' ? 'accepted' : $app->status))); ?>

            </span>
          </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
          <div class="px-5 py-8 text-center text-xs text-slate-400"><?php echo e(__('app.ui.no_applications_yet')); ?></div>
        <?php endif; ?>
      </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm">
      <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100">
        <h2 class="font-normal text-slate-800 text-sm flex items-center gap-2"><i data-lucide="file-text" class="w-4 h-4 text-brand-600"></i> <?php echo e(__('app.ui.recent_jobs')); ?></h2>
        <a href="<?php echo e(route('admin.jobs.index')); ?>" class="text-xs font-normal text-brand-700 hover:underline"><?php echo e(__('app.ui.all_view')); ?></a>
      </div>
      <div class="divide-y divide-slate-100">
        <?php $__empty_1 = true; $__currentLoopData = $recentJobs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $job): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
          <div class="px-5 py-3">
            <div class="text-sm font-normal text-slate-800 truncate"><?php echo e($job->title); ?></div>
            <div class="text-xs text-slate-400"><?php echo e($job->city); ?> > <?php echo e($job->thana); ?> • <?php echo e($job->salary); ?></div>
          </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
          <div class="px-5 py-8 text-center text-xs text-slate-400"><?php echo e(__('app.ui.no_jobs_yet')); ?></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\Teacher\resources\views\admin\dashboard.blade.php ENDPATH**/ ?>