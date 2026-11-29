<?php $__env->startSection('title', __('app.ui.nav_jobs')); ?>
<?php $__env->startSection('heading', __('app.ui.heading_jobs')); ?>

<?php $__env->startSection('content'); ?>
  <?php echo $__env->make('admin._crud', [
    'addLabel' => __('app.ui.add_new_job'),
    'searchPlaceholder' => __('app.ui.search_job_ph'),
  ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
  <script>Admin.init('jobs');</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('admin.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\xampp\htdocs\Teacher\resources\views\admin\jobs.blade.php ENDPATH**/ ?>