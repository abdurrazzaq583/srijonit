<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['label' => null, 'hint' => null, 'error' => null, 'required' => false]));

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

foreach (array_filter((['label' => null, 'hint' => null, 'error' => null, 'required' => false]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<fieldset <?php echo e($attributes->merge(['class' => 'fieldset w-full'])); ?>>
    <?php if($label !== null): ?>
        <legend class="fieldset-legend">
            <span><?php echo e($label); ?></span><?php if($required): ?><span class="text-error">*</span><?php endif; ?>
        </legend>
    <?php endif; ?>
    <?php echo e($slot); ?>

    <?php if($error !== null && $error !== ''): ?>
        <p class="text-xs font-medium text-error"><?php echo e($error); ?></p>
    <?php elseif($hint !== null && $hint !== ''): ?>
        <p class="fieldset-label"><?php echo e($hint); ?></p>
    <?php endif; ?>
</fieldset>
<?php /**PATH C:\xampp\htdocs\fullisp\resources\views/components/field.blade.php ENDPATH**/ ?>