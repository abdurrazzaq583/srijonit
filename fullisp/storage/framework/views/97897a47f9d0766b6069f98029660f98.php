<?php
    use App\Support\BrandTheme;

    $brand = BrandTheme::color();
    $brandFg = BrandTheme::contentColor($brand);
?>
<style>
    :root {
        --color-primary: <?php echo e($brand); ?>;
        --color-primary-content: <?php echo e($brandFg); ?>;
        --primary-color: <?php echo e($brand); ?>;
        --primary-contrast: <?php echo e($brandFg); ?>;
    }
</style>
<?php /**PATH C:\xampp\htdocs\fullisp\resources\views/components/brand-style.blade.php ENDPATH**/ ?>