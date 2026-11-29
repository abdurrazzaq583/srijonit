<?php ($cur = app()->getLocale()); ?>
<div class="inline-flex items-center rounded-full border border-slate-200 overflow-hidden text-[11px] font-normal shadow-sm">
  <a href="<?php echo e(route('locale.switch', 'bn')); ?>" class="px-2.5 py-1 <?php echo e($cur === 'bn' ? 'bg-brand-600 text-white' : 'text-slate-600 hover:bg-slate-100'); ?>">বাং</a>
  <a href="<?php echo e(route('locale.switch', 'en')); ?>" class="px-2.5 py-1 <?php echo e($cur === 'en' ? 'bg-brand-600 text-white' : 'text-slate-600 hover:bg-slate-100'); ?>">EN</a>
</div>
<?php /**PATH C:\xampp\htdocs\Teacher\resources\views/partials/lang-switch.blade.php ENDPATH**/ ?>