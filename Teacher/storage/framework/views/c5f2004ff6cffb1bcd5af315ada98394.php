<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm">
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 border-b border-slate-100">
    <div class="relative w-full sm:max-w-sm">
      <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
      <input id="adminSearch" oninput="Admin.search()" placeholder="<?php echo e($searchPlaceholder); ?>" class="w-full pl-9 pr-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-brand-500/30 focus:border-brand-500">
    </div>
    <button onclick="Admin.openCreate()" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-brand-600 hover:bg-brand-700 text-white rounded-xl text-sm font-normal tap-effect transition">
      <i data-lucide="plus" class="w-4 h-4"></i> <?php echo e($addLabel); ?>

    </button>
  </div>

  <div class="overflow-x-auto">
    <table class="w-full text-sm min-w-[640px]">
      <thead id="adminThead" class="bg-slate-50 text-slate-500 text-[11px] uppercase tracking-wide"></thead>
      <tbody id="adminTbody" class="divide-y divide-slate-100"></tbody>
    </table>
  </div>

  <div id="adminEmpty" class="hidden py-12 text-center">
    <div class="w-14 h-14 bg-slate-100 text-slate-400 rounded-full flex items-center justify-center mx-auto mb-3">
      <i data-lucide="inbox" class="w-7 h-7"></i>
    </div>
    <p class="text-sm font-normal text-slate-600"><?php echo e(__('app.ui.crud_empty_title')); ?></p>
    <p class="text-xs text-slate-400 mt-1"><?php echo e(__('app.ui.crud_empty_text')); ?></p>
  </div>

  <div class="flex items-center justify-between px-4 py-3 border-t border-slate-100 text-xs text-slate-400">
    <span id="adminCount"></span>
    <span><?php echo e(__('app.ui.admin_brand')); ?></span>
  </div>
</div>
<?php /**PATH C:\xampp\htdocs\Teacher\resources\views\admin\_crud.blade.php ENDPATH**/ ?>