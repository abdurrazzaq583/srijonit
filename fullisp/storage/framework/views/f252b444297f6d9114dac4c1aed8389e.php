<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['src' => null, 'name' => '', 'size' => 'w-8']));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter((['src' => null, 'name' => '', 'size' => 'w-8']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<div <?php echo e($attributes->merge(['class' => 'avatar placeholder'])); ?>>
    <div class="<?php echo e($size); ?> rounded-full bg-primary text-primary-content">
        <?php if($src): ?>
            <img src="<?php echo e($src); ?>" alt="<?php echo e($name); ?>" class="h-full w-full object-cover">
        <?php else: ?>
            <span class="text-sm font-bold"><?php echo e(strtoupper(mb_substr($name ?: '?', 0, 1))); ?></span>
        <?php endif; ?>
    </div>
</div>
<?php /**PATH C:\xampp\htdocs\fullisp\resources\views/components/avatar.blade.php ENDPATH**/ ?>