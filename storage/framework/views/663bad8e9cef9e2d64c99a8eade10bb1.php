

<?php $__env->startSection('title'); ?>
    ЮК-ДАСУ - Создание записи о работнике
<?php $__env->stopSection(); ?>

<?php $__env->startSection('description'); ?>
    ЮК-ДАСУ - Создание записи о работнике
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="col-sm-9 col-sm-offset-3 col-md-10 col-md-offset-2 main">
        <ol class="breadcrumb">
            <li><a href="/admin/employees">Список обслуживающего персонала</a></li>
            <li class="active">Создание записи о работнике</li>
        </ol>

        <div class="row page-header">
            <h2>Создание записи о работнике</h2>
        </div>

        <div class="row">
            <div class="col-md-8 col-md-offset-2">
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h3 class="panel-title">Новый работник</h3>
                    </div>
                    <div class="panel-body">
                        <?php echo $__env->make('partials.errors', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                        <form class="form-horizontal" role="form" method="post" action="/admin/employees">
                            <input type="hidden" name="_token" value="<?php echo e(csrf_token()); ?>">

                            <?php echo $__env->make('admin.employee._form', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

                            <div class="form-group">
                                <div class="col-md-6 col-md-offset-4">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fa fa-plus-circle"></i>
                                        &nbsp; Создать запись о работнике
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('admin.layouts.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/nikitadragunov/code/laravel/teplouchet/resources/views/admin/employee/create.blade.php ENDPATH**/ ?>