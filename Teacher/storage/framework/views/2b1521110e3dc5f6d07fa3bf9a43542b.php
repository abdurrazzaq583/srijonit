<!DOCTYPE html>
<html lang="<?php echo e(__('app.html_lang')); ?>" class="h-full">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
  <meta name="theme-color" content="#0000ff">
  <title><?php echo $__env->yieldContent('title', __('app.ui.admin_panel')); ?> - <?php echo e(__('app.brand.first')); ?><?php echo e(__('app.brand.second')); ?></title>

  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="/css/solaimanlipi.css" rel="stylesheet">
  <script src="https://unpkg.com/lucide@latest"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: { sans: ['"SolaimanLipi"', '"Hind Siliguri"', 'sans-serif'] },
          colors: {
            brand: { 50:'#ededff',100:'#dadaff',200:'#b8b8ff',300:'#9494ff',400:'#5c5cff',500:'#3333ff',600:'#0000ff',700:'#0000cc',800:'#0000a6',900:'#000080' }
          }
        }
      }
    }
  </script>
  <style>
    ::-webkit-scrollbar { width: 6px; height: 6px; }
    ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 9999px; }
    @keyframes fadeIn { from { opacity:0; transform:translateY(6px);} to {opacity:1; transform:translateY(0);} }
    .animate-fadeIn { animation: fadeIn .18s ease-out; }
    .nav-link.active { background:#ededff; color:#0000cc; font-weight:500; }
    b, strong { font-weight: 400; }
  </style>
</head>
<body class="bg-slate-100 font-sans text-slate-800 antialiased">
  <div class="flex min-h-screen">
    <!-- Sidebar -->
    <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 w-64 bg-white border-r border-slate-200 transform -translate-x-full lg:translate-x-0 transition-transform flex flex-col">
      <div class="h-16 flex items-center gap-2.5 px-5 border-b border-slate-100">
        <div class="w-9 h-9 rounded-xl bg-gradient-to-tr from-brand-700 to-brand-500 flex items-center justify-center text-white">
          <i data-lucide="graduation-cap" class="w-5 h-5"></i>
        </div>
        <div>
          <div class="font-normal text-slate-900 leading-none"><?php echo e(__('app.brand.first')); ?><span class="text-brand-600"><?php echo e(__('app.brand.second')); ?></span></div>
          <div class="text-[11px] text-slate-400 mt-0.5"><?php echo e(__('app.ui.admin_panel')); ?></div>
        </div>
      </div>
      <nav class="flex-1 p-3 space-y-1 text-sm">
        <a href="<?php echo e(route('admin.dashboard')); ?>" class="nav-link <?php echo e(request()->routeIs('admin.dashboard') ? 'active' : ''); ?> flex items-center gap-3 px-3 py-2.5 rounded-xl text-slate-600 hover:bg-slate-50 transition">
          <i data-lucide="layout-dashboard" class="w-4 h-4"></i> <?php echo e(__('app.ui.nav_dashboard')); ?>

        </a>
        <a href="<?php echo e(route('admin.jobs.index')); ?>" class="nav-link <?php echo e(request()->routeIs('admin.jobs.*') ? 'active' : ''); ?> flex items-center gap-3 px-3 py-2.5 rounded-xl text-slate-600 hover:bg-slate-50 transition">
          <i data-lucide="file-text" class="w-4 h-4"></i> <?php echo e(__('app.ui.nav_jobs')); ?>

        </a>
        <a href="<?php echo e(route('admin.tutors.index')); ?>" class="nav-link <?php echo e(request()->routeIs('admin.tutors.*') ? 'active' : ''); ?> flex items-center gap-3 px-3 py-2.5 rounded-xl text-slate-600 hover:bg-slate-50 transition">
          <i data-lucide="users" class="w-4 h-4"></i> <?php echo e(__('app.ui.nav_tutors')); ?>

        </a>
        <a href="<?php echo e(route('admin.locations.index')); ?>" class="nav-link <?php echo e(request()->routeIs('admin.locations.*') ? 'active' : ''); ?> flex items-center gap-3 px-3 py-2.5 rounded-xl text-slate-600 hover:bg-slate-50 transition">
          <i data-lucide="map-pin" class="w-4 h-4"></i> <?php echo e(__('app.ui.nav_locations')); ?>

        </a>
        <a href="<?php echo e(route('admin.applications.index')); ?>" class="nav-link <?php echo e(request()->routeIs('admin.applications.*') ? 'active' : ''); ?> flex items-center gap-3 px-3 py-2.5 rounded-xl text-slate-600 hover:bg-slate-50 transition">
          <i data-lucide="send" class="w-4 h-4"></i> <?php echo e(__('app.ui.nav_applications')); ?>

        </a>
      </nav>
      <div class="p-3 border-t border-slate-100 space-y-1">
        <a href="/" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-slate-600 hover:bg-slate-50 transition text-sm">
          <i data-lucide="external-link" class="w-4 h-4"></i> <?php echo e(__('app.ui.view_site')); ?>

        </a>
        <form method="POST" action="<?php echo e(route('logout')); ?>">
          <?php echo csrf_field(); ?>
          <button type="submit" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-rose-600 hover:bg-rose-50 transition text-sm">
            <i data-lucide="log-out" class="w-4 h-4"></i> <?php echo e(__('app.ui.logout')); ?>

          </button>
        </form>
      </div>
    </aside>

    <div id="sidebarOverlay" class="fixed inset-0 bg-slate-900/40 z-30 hidden lg:hidden"></div>

    <!-- Content -->
    <div class="flex-1 lg:ml-64 flex flex-col min-w-0">
      <header class="h-16 bg-white/95 backdrop-blur border-b border-slate-200 flex items-center justify-between px-4 sm:px-6 sticky top-0 z-20">
        <div class="flex items-center gap-3">
          <button onclick="toggleSidebar()" class="lg:hidden p-2 rounded-xl hover:bg-slate-100 text-slate-600"><i data-lucide="menu" class="w-5 h-5"></i></button>
          <h1 class="font-normal text-slate-900 text-base sm:text-lg"><?php echo $__env->yieldContent('heading', __('app.ui.nav_dashboard')); ?></h1>
        </div>
        <div class="relative flex items-center gap-2">
          <?php echo $__env->make('partials.lang-switch', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
          <div class="hidden sm:block text-right leading-tight">
            <p class="text-xs font-normal text-slate-700 max-w-[140px] truncate"><?php echo e(auth()->user()->name); ?></p>
            <p class="text-[10px] text-slate-400"><?php echo e(auth()->user()->roleLabel()); ?></p>
          </div>
          <button onclick="document.getElementById('adminUserMenu').classList.toggle('hidden')" class="w-9 h-9 rounded-full bg-brand-100 text-brand-700 flex items-center justify-center font-normal hover:bg-brand-200 transition"><?php echo e(mb_substr(auth()->user()->name, 0, 1)); ?></button>
          <div id="adminUserMenu" class="hidden absolute right-0 top-12 w-52 bg-white rounded-2xl border border-slate-200 shadow-xl p-2 z-50">
            <div class="px-3 py-2 border-b border-slate-100">
              <p class="text-sm font-normal text-slate-800 truncate"><?php echo e(auth()->user()->name); ?></p>
              <p class="text-[11px] text-slate-500 truncate"><?php echo e(auth()->user()->email); ?></p>
            </div>
            <a href="<?php echo e(route('dashboard')); ?>" class="flex items-center gap-2 px-3 py-2 rounded-xl text-xs font-normal text-slate-700 hover:bg-slate-50"><i data-lucide="user" class="w-4 h-4 text-slate-500"></i> <?php echo e(__('app.ui.dashboard')); ?></a>
            <a href="/" class="flex items-center gap-2 px-3 py-2 rounded-xl text-xs font-normal text-slate-700 hover:bg-slate-50"><i data-lucide="external-link" class="w-4 h-4 text-slate-500"></i> <?php echo e(__('app.ui.website')); ?></a>
            <form method="POST" action="<?php echo e(route('logout')); ?>">
              <?php echo csrf_field(); ?>
              <button type="submit" class="w-full flex items-center gap-2 px-3 py-2 rounded-xl text-xs font-normal text-rose-600 hover:bg-rose-50"><i data-lucide="log-out" class="w-4 h-4"></i> <?php echo e(__('app.ui.logout')); ?></button>
            </form>
          </div>
        </div>
      </header>

      <main class="p-4 sm:p-6 flex-1">
        <?php echo $__env->yieldContent('content'); ?>
      </main>
    </div>
  </div>

  <!-- Confirm delete modal -->
  <div id="confirmModal" class="fixed inset-0 z-[60] bg-slate-900/50 backdrop-blur-sm hidden items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-sm w-full p-5 shadow-2xl animate-fadeIn">
      <div class="w-11 h-11 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center mb-3"><i data-lucide="trash-2" class="w-5 h-5"></i></div>
      <h3 class="font-normal text-slate-900"><?php echo e(__('app.ui.confirm_title')); ?></h3>
      <p class="text-xs text-slate-500 mt-1"><?php echo e(__('app.ui.confirm_text')); ?></p>
      <div class="flex gap-2 mt-4">
        <button onclick="closeConfirm()" class="flex-1 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-normal"><?php echo e(__('app.ui.cancel')); ?></button>
        <button id="confirmDeleteBtn" class="flex-1 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-normal"><?php echo e(__('app.ui.delete_btn')); ?></button>
      </div>
    </div>
  </div>

  <!-- Toast -->
  <div id="toast" class="fixed bottom-5 right-5 z-[70] hidden items-center gap-2 px-4 py-3 rounded-xl shadow-2xl text-sm font-normal"></div>

  <script>
    window.ADMIN_T = <?php echo json_encode(array_merge(__('app.ui'), __('app.js')), 512) ?>;
    window.ADMIN_LOCALE = "<?php echo e(app()->getLocale()); ?>";
  </script>
  <script src="/js/admin.js?v=4"></script>
  <?php echo $__env->yieldPushContent('scripts'); ?>
</body>
</html>
<?php /**PATH C:\xampp\htdocs\Teacher\resources\views\admin\layout.blade.php ENDPATH**/ ?>