<!DOCTYPE html>
<html lang="<?php echo e(__('app.html_lang')); ?>" class="h-full">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
  <meta name="theme-color" content="#0000ff">
  <link rel="manifest" href="/manifest.webmanifest">
  <link rel="icon" href="/icons/icon-192.png">
  <link rel="apple-touch-icon" href="/icons/icon-192.png">
  <title><?php echo $__env->yieldContent('title', __('app.ui.title_account')); ?></title>

  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="/css/solaimanlipi.css" rel="stylesheet">
  <script src="https://unpkg.com/lucide@latest"></script>

  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: { sans: ['"SolaimanLipi"', '"Hind Siliguri"', 'sans-serif'] },
          colors: {
            brand: {
              50: '#ededff', 100: '#dadaff', 200: '#b8b8ff', 300: '#9494ff',
              400: '#5c5cff', 500: '#3333ff', 600: '#0000ff', 700: '#0000cc',
              800: '#0000a6', 900: '#000080'
            }
          }
        }
      }
    }
  </script>
  <style>
    .tap-effect:active { transform: scale(0.98); transition: transform 0.1s ease; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: translateY(0); } }
    .animate-fadeIn { animation: fadeIn .2s ease-out; }
    b, strong { font-weight: 400; }
  </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-slate-100 via-brand-50 to-slate-100 font-sans text-slate-800 antialiased flex flex-col">

  <header class="w-full">
    <div class="max-w-md mx-auto px-4 pt-6 flex flex-col items-center text-center">
      <div class="self-end -mb-4"><?php echo $__env->make('partials.lang-switch', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
      <a href="<?php echo e(url('/')); ?>" class="flex items-center gap-2.5">
        <div class="w-11 h-11 rounded-2xl bg-gradient-to-tr from-brand-700 to-brand-500 flex items-center justify-center text-white shadow-md shadow-brand-500/25">
          <i data-lucide="graduation-cap" class="w-6 h-6"></i>
        </div>
        <span class="font-normal text-xl text-slate-900 tracking-tight leading-none"><?php echo e(__('app.brand.first')); ?><span class="text-brand-600"><?php echo e(__('app.brand.second')); ?></span></span>
      </a>
      <p class="text-xs text-slate-500 mt-2 font-medium"><?php echo e(__('app.ui.tagline')); ?></p>
    </div>
  </header>

  <main class="flex-1 w-full max-w-md mx-auto px-4 py-6 flex flex-col justify-center">
    <div class="bg-white rounded-3xl border border-slate-200 shadow-xl shadow-slate-200/50 p-6 sm:p-7 animate-fadeIn">

      <?php if(session('status')): ?>
        <div class="mb-4 flex items-start gap-2 p-3 bg-brand-50 border border-brand-200 rounded-xl text-xs text-brand-800">
          <i data-lucide="check-circle" class="w-4 h-4 shrink-0 text-brand-600"></i>
          <span><?php echo e(session('status')); ?></span>
        </div>
      <?php endif; ?>

      <?php if($errors->any()): ?>
        <div class="mb-4 flex items-start gap-2 p-3 bg-rose-50 border border-rose-200 rounded-xl text-xs text-rose-800">
          <i data-lucide="alert-circle" class="w-4 h-4 shrink-0 text-rose-600"></i>
          <ul class="space-y-0.5">
            <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
              <li><?php echo e($error); ?></li>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
          </ul>
        </div>
      <?php endif; ?>

      <?php echo $__env->yieldContent('content'); ?>
    </div>

    <p class="text-center text-[11px] text-slate-400 mt-5">
      &copy; <?php echo e(date('Y')); ?> <?php echo e(__('app.brand.first')); ?><?php echo e(__('app.brand.second')); ?> · <a href="<?php echo e(url('/')); ?>" class="text-brand-600 hover:underline font-normal"><?php echo e(__('app.ui.back_home')); ?></a>
    </p>
  </main>

  <script>if (window.lucide) window.lucide.createIcons();</script>
</body>
</html>
<?php /**PATH C:\xampp\htdocs\Teacher\resources\views\layouts\auth.blade.php ENDPATH**/ ?>