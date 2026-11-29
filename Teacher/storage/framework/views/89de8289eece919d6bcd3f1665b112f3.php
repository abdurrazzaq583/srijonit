<!DOCTYPE html>
<html lang="<?php echo e(__('app.html_lang')); ?>" class="h-full">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
  <meta name="theme-color" content="#0000ff">
  <meta name="description" content="<?php echo e(__('app.ui.meta_description')); ?>">
  <link rel="manifest" href="/manifest.webmanifest">
  <link rel="icon" href="/icons/icon-192.png">
  <link rel="apple-touch-icon" href="/icons/icon-192.png">
  <title><?php echo $__env->yieldContent('title', __('app.ui.title_home')); ?></title>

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
          fontSize: {
            'xs': ['0.8125rem', { lineHeight: '1.15rem' }],
            'sm': ['0.9375rem', { lineHeight: '1.45rem' }],
            'base': ['1.0625rem', { lineHeight: '1.6rem' }]
          },
          colors: {
            brand: {
              50: '#ededff', 100: '#dadaff', 200: '#b8b8ff', 300: '#9494ff',
              400: '#5c5cff', 500: '#3333ff', 600: '#0000ff', 700: '#0000cc',
              800: '#0000a6', 900: '#000080'
            },
            bkash: '#e2136e',
            nagad: '#f7941d'
          }
        }
      }
    }
  </script>

  <style>
    ::-webkit-scrollbar { width: 5px; height: 5px; }
    ::-webkit-scrollbar-track { background: #f1f5f9; }
    ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 9999px; }
    ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
    .tap-effect:active { transform: scale(0.97); transition: transform 0.1s ease; }
    @keyframes soundwave { 0%, 100% { height: 4px; } 50% { height: 16px; } }
    .playing-bar:nth-child(1) { animation: soundwave 0.8s infinite ease-in-out; }
    .playing-bar:nth-child(2) { animation: soundwave 0.8s infinite 0.2s ease-in-out; }
    .playing-bar:nth-child(3) { animation: soundwave 0.8s infinite 0.4s ease-in-out; }
    .playing-bar:nth-child(4) { animation: soundwave 0.8s infinite 0.1s ease-in-out; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: translateY(0); } }
    .animate-fadeIn { animation: fadeIn .18s ease-out; }
    [x-cloak] { display: none; }
    b, strong { font-weight: 400; }
  </style>
  <?php echo $__env->yieldPushContent('head'); ?>
</head>
<body class="bg-slate-100 font-sans text-slate-800 antialiased min-h-screen flex flex-col justify-between selection:bg-brand-500 selection:text-white">
  <?php echo $__env->yieldContent('content'); ?>
  <?php echo $__env->yieldPushContent('scripts'); ?>
</body>
</html>
<?php /**PATH C:\xampp\htdocs\Teacher\resources\views/layouts/public.blade.php ENDPATH**/ ?>