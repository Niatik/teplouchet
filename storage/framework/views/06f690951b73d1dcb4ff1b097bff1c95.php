

<?php $__env->startSection('title'); ?>
    ЮК-ДАСУ - Список узлов
<?php $__env->stopSection(); ?>

<?php $__env->startSection('description'); ?>
    ЮК-ДАСУ - Список узлов
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="col-sm-9 col-sm-offset-3 col-md-10 col-md-offset-2 main">
        <ol class="breadcrumb">
            <li>Список узлов</li>
        </ol>

        <div class="row page-header">
            <h2>Список узлов</h2>
        </div>

        <table id="nodes-table" class="table table-bordered table-responsive">
            <thead>
            <tr>
                <th>Наименование узла</th>
                <th>Тип прибора</th>
                <th>№ прибора</th>
                <th>Модем</th>
                <th>Статус</th>
                <th>Дата снятия</th>
                <th data-sortable="false">Действия</th>
            </tr>
            </thead>
            <tbody>
            <?php $__currentLoopData = $nodes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $node): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php if($node->fail_readings): ?>
                    <?php if($node->fail && $node->modem): ?>
                        <tr class="orange-row">
                    <?php else: ?>
                        <tr class="red-row">
                    <?php endif; ?>
                <?php elseif($node->fail && $node->modem): ?>
                    <tr class="yellow-row">
                <?php else: ?>
                    <tr>
                <?php endif; ?>
                    <td><?php echo e($node->name); ?></td>
                    <td><?php echo e($node->device?->name); ?></td>
                    <td><?php echo e($node->mark); ?></td>
                    <?php if($node->modem?->imei): ?>
                        <td><?php echo e($node->modem?->ip_address.' IMEI: '.$node->modem?->imei?->imei); ?></td>
                    <?php else: ?>
                        <td><?php echo e($node->modem?->ip_address); ?></td>
                    <?php endif; ?>
                    <td><?php echo e($node->message_reading); ?></td>
                    <td><?php echo e(date("d.m.Y", $node->date_reading)); ?></td>
                    <td style="text-align: center">
                        <a href="/admin/nodes/<?php echo e($node->mark_hash); ?>" class="btn btn-xs btn-info btn-block">
                            <i class="fa fa-eye"></i>Подробности
                        </a>
                        <a href="/admin/nodes/<?php echo e($node->mark_hash); ?>/edit" class="btn btn-xs btn-warning btn-block">
                            <i class="fa fa-edit"></i>Редактирование
                        </a>
                        <a href="/admin/nodes/<?php echo e($node->mark_hash); ?>/dailyreadings" class="btn btn-xs btn-info btn-block">
                            <i class="fa fa-list"></i>Показания
                        </a>
                    </td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>
    </div>
<?php $__env->stopSection(); ?>
<?php $__env->startSection('scripts'); ?>
    <script>
        $(document).ready(function() {
            $("#nodes-table").DataTable({
                language: $lang.language,
                "paging":   false,
                "order": []
            });
        });
    </script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('admin.layouts.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/nikitadragunov/code/laravel/teplouchet/resources/views/admin/node/index.blade.php ENDPATH**/ ?>