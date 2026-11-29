<?php $__env->startSection('title', 'Menu — '.config('shop.name')); ?>
<?php $__env->startSection('meta_description', 'Order Kacchi Biryani, Mutton, Beef, Chicken, Add-ons. Filter by category and spice level. Fast home delivery in Dhaka.'); ?>

<?php $__env->startSection('content'); ?>

<section class="bg-brand-50/40 border-b border-brand-100 py-6">
    <div class="container-kk">
        <nav class="text-sm text-base-content/60">
            <a href="<?php echo e(route('home')); ?>" class="hover:text-brand-700">Home</a>
            <span class="mx-2">/</span>
            <span class="text-charcoal">Menu</span>
        </nav>
        <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
            <h1 class="font-display text-2xl font-extrabold text-charcoal sm:text-3xl">Our Menu</h1>
            <p class="text-sm text-base-content/60"><?php echo e($products->total()); ?> items found</p>
        </div>

        <div class="mt-4 flex flex-wrap items-center gap-2">
            <a href="<?php echo e(route('menu.index')); ?>"
               class="badge-kk <?php echo e(request()->missing('category') ? 'bg-brand-600 text-white' : 'bg-white text-charcoal'); ?> border border-brand-100">
                All
            </a>
            <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <a href="<?php echo e(route('menu.index', array_merge(request()->query(), ['category' => $category->slug]))); ?>"
                   class="badge-kk <?php echo e(request('category') === $category->slug ? 'bg-brand-600 text-white' : 'bg-white text-charcoal'); ?> border border-brand-100">
                    <?php echo e($category->name); ?>

                </a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>

        <!-- Filters -->
        <form method="GET" class="mt-5 grid gap-3 rounded-2xl border border-brand-100 bg-white p-3 shadow-soft sm:grid-cols-12">
            <div class="sm:col-span-3">
                <label class="label-kk">Search</label>
                <input type="search" name="q" value="<?php echo e(request('q')); ?>" placeholder="Search biriyani, kacchi..."
                       class="input-kk">
            </div>
            <div class="sm:col-span-2">
                <label class="label-kk">Min Price</label>
                <input type="number" name="min" value="<?php echo e(request('min')); ?>" min="0" step="10" placeholder="0"
                       class="input-kk">
            </div>
            <div class="sm:col-span-2">
                <label class="label-kk">Max Price</label>
                <input type="number" name="max" value="<?php echo e(request('max')); ?>" min="0" step="10" placeholder="1500"
                       class="input-kk">
            </div>
            <div class="sm:col-span-2">
                <label class="label-kk">Sort</label>
                <select name="sort" class="select-kk">
                    <option value="">Featured</option>
                    <option value="popular" <?php if(request('sort')==='popular'): echo 'selected'; endif; ?>>Most Popular</option>
                    <option value="rating" <?php if(request('sort')==='rating'): echo 'selected'; endif; ?>>Top Rated</option>
                    <option value="price_asc" <?php if(request('sort')==='price_asc'): echo 'selected'; endif; ?>>Price: Low to High</option>
                    <option value="price_desc" <?php if(request('sort')==='price_desc'): echo 'selected'; endif; ?>>Price: High to Low</option>
                </select>
            </div>
            <div class="sm:col-span-3">
                <label class="label-kk">Spice</label>
                <select name="spice" class="select-kk">
                    <option value="">Any</option>
                    <option value="1" <?php if(request('spice')==='1'): echo 'selected'; endif; ?>>Mild</option>
                    <option value="2" <?php if(request('spice')==='2'): echo 'selected'; endif; ?>>Medium</option>
                    <option value="3" <?php if(request('spice')==='3'): echo 'selected'; endif; ?>>Hot</option>
                    <option value="4" <?php if(request('spice')==='4'): echo 'selected'; endif; ?>>Extra Hot</option>
                </select>
            </div>
            <div class="flex items-end gap-2 sm:col-span-12 sm:justify-end">
                <a href="<?php echo e(route('menu.index')); ?>" class="btn btn-ghost btn-sm">Reset</a>
                <button class="btn-brand btn-sm px-6">
                    <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'filter','class' => 'h-4 w-4']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'filter','class' => 'h-4 w-4']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?> Apply Filters
                </button>
            </div>
        </form>
    </div>
</section>

<section class="section-pad">
    <div class="container-kk">
        <?php if($products->isEmpty()): ?>
            <div class="card-kk p-10 text-center">
                <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-brand-50 text-brand-500">
                    <?php if (isset($component)) { $__componentOriginalce262628e3a8d44dc38fd1f3965181bc = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.icon','data' => ['name' => 'search','class' => 'h-7 w-7']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['name' => 'search','class' => 'h-7 w-7']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $attributes = $__attributesOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__attributesOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc)): ?>
<?php $component = $__componentOriginalce262628e3a8d44dc38fd1f3965181bc; ?>
<?php unset($__componentOriginalce262628e3a8d44dc38fd1f3965181bc); ?>
<?php endif; ?>
                </span>
                <h2 class="mt-4 font-display text-xl font-extrabold text-charcoal">No items found</h2>
                <p class="mt-1 text-sm text-base-content/60">Try a different category, search term or clear your filters.</p>
                <a href="<?php echo e(route('menu.index')); ?>" class="btn-outline-brand btn-sm mt-4">
                    Clear Filters
                </a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                <?php $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php if (isset($component)) { $__componentOriginal3fd2897c1d6a149cdb97b41db9ff827a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal3fd2897c1d6a149cdb97b41db9ff827a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.product-card','data' => ['product' => $product]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('product-card'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['product' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($product)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal3fd2897c1d6a149cdb97b41db9ff827a)): ?>
<?php $attributes = $__attributesOriginal3fd2897c1d6a149cdb97b41db9ff827a; ?>
<?php unset($__attributesOriginal3fd2897c1d6a149cdb97b41db9ff827a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal3fd2897c1d6a149cdb97b41db9ff827a)): ?>
<?php $component = $__componentOriginal3fd2897c1d6a149cdb97b41db9ff827a; ?>
<?php unset($__componentOriginal3fd2897c1d6a149cdb97b41db9ff827a); ?>
<?php endif; ?>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>

            <div class="mt-8">
                <?php echo e($products->links()); ?>

            </div>
        <?php endif; ?>
    </div>
</section>

<?php if (isset($component)) { $__componentOriginalf98e5b0d307298d57d89652c01f7719a = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalf98e5b0d307298d57d89652c01f7719a = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.why-us','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('why-us'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalf98e5b0d307298d57d89652c01f7719a)): ?>
<?php $attributes = $__attributesOriginalf98e5b0d307298d57d89652c01f7719a; ?>
<?php unset($__attributesOriginalf98e5b0d307298d57d89652c01f7719a); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalf98e5b0d307298d57d89652c01f7719a)): ?>
<?php $component = $__componentOriginalf98e5b0d307298d57d89652c01f7719a; ?>
<?php unset($__componentOriginalf98e5b0d307298d57d89652c01f7719a); ?>
<?php endif; ?>

<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\kacchiking\resources\views/menu/index.blade.php ENDPATH**/ ?>