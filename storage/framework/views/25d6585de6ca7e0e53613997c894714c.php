

<?php $__env->startSection('title'); ?>
    ЮК-ДАСУ - Просмотр посещений пользователя
<?php $__env->stopSection(); ?>

<?php $__env->startSection('description'); ?>
    ЮК-ДАСУ - Просмотр посещений пользователя
<?php $__env->stopSection(); ?>


<?php $__env->startSection('content'); ?>
    <div class="col-sm-9 col-sm-offset-3 col-md-10 col-md-offset-2 main">
        <ol class="breadcrumb">
            <li><a href="/admin/users">Список пользователей</a></li>
            <li class="active">Просмотр посещений пользователя</li>
        </ol>

        <div class="row page-header">
            <h2>Просмотр посещений пользователя</h2>
        </div>

        <table id="user-logs-table" class="table table-bordered table-responsive">
            <thead>
            <tr>
                <th>IP адрес</th>
                <th>Дата и время</th>
            </tr>
            </thead>
            <tbody>
            <?php $__currentLoopData = $user->userLogs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $log): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <td><?php echo e($log->ip); ?></td>
                    <td><?php echo e(date("d.m.Y H.i.s", strtotime($log->date_login))); ?></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>
    </div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('admin.layouts.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/nikitadragunov/code/laravel/teplouchet/resources/views/admin/user/logs.blade.php ENDPATH**/ ?>