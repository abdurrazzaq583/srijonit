<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['variant' => 'primary', 'size' => null, 'href' => null, 'type' => 'button', 'soft' => false, 'outline' => false, 'block' => false, 'circle' => false, 'square' => false]));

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

foreach (array_filter((['variant' => 'primary', 'size' => null, 'href' => null, 'type' => 'button', 'soft' => false, 'outline' => false, 'block' => false, 'circle' => false, 'square' => false]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<?php
    $classes = 'btn btn-'.trim($variant ?? 'primary');
    if ($soft) $classes .= ' btn-soft';
    if ($outline) $classes .= ' btn-outline';
    if ($size) $classes .= ' btn-'.trim($size);
    if ($block) $classes .= ' btn-block';
    if ($circle) $classes .= ' btn-circle';
    if ($square) $classes .= ' btn-square';
?>
<?php if($href): ?>
    <a href="<?php echo e($href); ?>" <?php echo e($attributes->merge(['class' => $classes])); ?>><?php echo e($slot); ?></a>
<?php else: ?>
    <button type="<?php echo e($type); ?>" <?php echo e($attributes->merge(['class' => $classes])); ?>><?php echo e($slot); ?></button>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\fullisp\resources\views/components/btn.blade.php ENDPATH**/ ?>