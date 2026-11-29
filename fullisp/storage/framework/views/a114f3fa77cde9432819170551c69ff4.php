<script>
    (function () {
        var saved = null;
        try { saved = localStorage.getItem('hotspot-theme'); } catch (e) {}
        var theme = saved || (window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark');
        document.documentElement.setAttribute('data-theme', theme);
        window.toggleTheme = function () {
            var t = document.documentElement.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
            document.documentElement.setAttribute('data-theme', t);
            try { localStorage.setItem('hotspot-theme', t); } catch (e) {}
            window.dispatchEvent(new Event('themechange'));
        };
    })();
</script>
<?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
<?php if (isset($component)) { $__componentOriginal71c7cadba257325c1a6de3614f80d5ea = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal71c7cadba257325c1a6de3614f80d5ea = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.brand-style','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('brand-style'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal71c7cadba257325c1a6de3614f80d5ea)): ?>
<?php $attributes = $__attributesOriginal71c7cadba257325c1a6de3614f80d5ea; ?>
<?php unset($__attributesOriginal71c7cadba257325c1a6de3614f80d5ea); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal71c7cadba257325c1a6de3614f80d5ea)): ?>
<?php $component = $__componentOriginal71c7cadba257325c1a6de3614f80d5ea; ?>
<?php unset($__componentOriginal71c7cadba257325c1a6de3614f80d5ea); ?>
<?php endif; ?>
<style>
    [x-cloak] { display: none !important; }
</style>
<?php /**PATH C:\xampp\htdocs\fullisp\resources\views/components/theme-head.blade.php ENDPATH**/ ?>