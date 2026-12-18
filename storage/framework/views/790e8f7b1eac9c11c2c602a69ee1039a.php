<?php $__env->startSection('title'); ?>
    ЮК-ДАСУ - Список модемов
<?php $__env->stopSection(); ?>

<?php $__env->startSection('description'); ?>
    ЮК-ДАСУ - Список модемов
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="col-sm-9 col-sm-offset-3 col-md-10 col-md-offset-2 main">
        <ol class="breadcrumb">
            <li>Список модемов</li>
        </ol>

        <div class="row page-header">
            <h2>Список модемов</h2>
        </div>

        <table id="modems-table" class="table table-bordered table-responsive">
            <thead>
            <tr>
                <th>IMEI</th>
                <th>IP Адрес</th>
                <th>Порт</th>
                <th>Узел</th>
            </tr>
            </thead>
            <tbody>
            <?php $__currentLoopData = $modems; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $modem): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <td><?php echo e($modem->imei?->imei); ?></td>
                    <td><?php echo e($modem->ip_address); ?></td>
                    <td><?php echo e($modem->port); ?></td>
                    <td><?php echo e($modem->node?->name); ?></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>
    </div>
<?php $__env->stopSection(); ?>
<?php $__env->startSection('scripts'); ?>
    <script>
        $(document).ready(function() {
            $("#modems-table").DataTable($lang);
        });
    </script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('admin.layouts.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/nikitadragunov/code/laravel/teplouchet/resources/views/admin/modem/index.blade.php ENDPATH**/ ?>