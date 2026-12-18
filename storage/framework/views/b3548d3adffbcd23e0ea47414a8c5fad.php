

<?php $__env->startSection('title'); ?>
    Teplouchet.kz - Список узлов
<?php $__env->stopSection(); ?>

<?php $__env->startSection('description'); ?>
    Teplouchet.kz - Список узлов
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="container">
        <ol class="breadcrumb">
            <li>Список узлов</li>
        </ol>

        <div class="row page-header">
            <h2>Список узлов</h2>
        </div>

        <div class="row">
            <div class="col-sm-12 col-md-16 col-lg-12">
                <table id="nodes-table" class="table table-bordered table-responsive">
                    <thead>
                    <tr>
                        <th>Наименование узла</th>
                        <th>Адрес</th>
                        <th>Тип прибора</th>
                        <th>№ прибора</th>
                        <th>Обслуживающий</th>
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
                            <td><?php echo e($node->address); ?></td>
                            <td><?php echo e($node->device?->name); ?></td>
                            <td><?php echo e($node->mark); ?></td>
                            <td><?php echo e($node->employee?->name); ?></td>
                            <td><?php echo e($node->message_reading); ?></td>
                            <td><?php echo e(date("d.m.Y", $node->date_reading)); ?></td>
                                <td style="text-align: center">
                                <a href="/nodes/<?php echo e($node->mark_hash); ?>/dailyreadings" class="btn btn-sm btn-info btn-block">
                                    <i class="fa fa-list"></i>Показания
                                </a>
                                <?php if($node->mark_hash == '1404290'): ?>
                                        <a href="/nodes/<?php echo e($node->mark_hash); ?>/hourlyreadings" class="btn btn-sm btn-info btn-block">
                                            <i class="fa fa-list"></i>Час. показания
                                        </a>
                                <?php endif; ?>
                                <a href="/nodes/<?php echo e($node->mark_hash); ?>" class="btn btn-sm btn-info btn-block">
                                    <i class="fa fa-eye"></i>Подробности
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>
<?php $__env->startSection('scripts'); ?>
    <script>
        $(document).ready(function() {
            $("#nodes-table").DataTable($lang);
        });
    </script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/nikitadragunov/Code/laravel/teplouchet/resources/views/node/index.blade.php ENDPATH**/ ?>