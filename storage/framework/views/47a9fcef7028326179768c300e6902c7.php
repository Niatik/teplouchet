

<?php $__env->startSection('title'); ?>
    Teplouchet.kz - Редактирование узла
<?php $__env->stopSection(); ?>

<?php $__env->startSection('description'); ?>
    Teplouchet.kz - Редактирование узла
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="container">
        <ol class="breadcrumb">
            <li><a href="/nodes">Список узлов</a></li>
            <li class="active">Просмотр данных узла</li>
        </ol>

        <div class="row page-header">
            <h2>Просмотр данных узла</h2>
        </div>

        <div class="row">
            <div class="col-md-8 col-md-offset-2">
                <div class="panel panel-default">
                    <div class="panel-heading"><h3 class="panel-title">Данные узла</h3></div>
                    <div class="panel-body">

                        <div class="col-md-10 col-md-offset-1">
                            <table class="table table-hover">
                                <tbody>
                                    <tr>
                                        <td><strong>Наименование узла:</strong></td>
                                        <td><?php echo e($node->name); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Адрес узла:</strong></td>
                                        <td><?php echo e($node->address); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>№ прибора:</strong></td>
                                        <td><?php echo e($node->mark); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Тип прибора:</strong></td>
                                        <td><?php echo e($node->device?->name); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Обслуживающий:</strong></td>
                                        <td><?php echo e($node->employee?->name); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Дата последующей поверки:</strong></td>
                                        <td><?php echo e($node->check_date); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>ТПС №:</strong></td>
                                        <td><?php echo e($node->tps); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Дата следующей поверки:</strong></td>
                                        <td><?php echo e($node->tps_date); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Расходомер 1:</strong></td>
                                        <td><?php echo e($node->rashodomer1); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Дата следующей поверки:</strong></td>
                                        <td><?php echo e($node->rashodomer1_date); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Расходомер 2:</strong></td>
                                        <td><?php echo e($node->rashodomer2); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Дата следующей поверки:</strong></td>
                                        <td><?php echo e($node->rashodomer2_date); ?></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/nikitadragunov/code/laravel/teplouchet/resources/views/node/show.blade.php ENDPATH**/ ?>