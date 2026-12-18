

<?php $__env->startSection('title'); ?>
    ЮК-ДАСУ - Список обслуживающего персонала
<?php $__env->stopSection(); ?>

<?php $__env->startSection('description'); ?>
    ЮК-ДАСУ - Список обслуживающего персонала
<?php $__env->stopSection(); ?>


<?php $__env->startSection('content'); ?>
    <div class="col-sm-9 col-sm-offset-3 col-md-10 col-md-offset-2 main">
        <ol class="breadcrumb">
            <li>Список обслуживающего персонала</li>
        </ol>

        <div class="row">
            <div class="page-header col-md-6">
                <h2>Список обслуживающего персонала</h2>
            </div>

            <div class="col-md-6 text-right">
                <a href="/admin/employees/create" class="btn btn-success btn-md">
                    <i class="fa fa-plus-circle"></i> Новый работник
                </a>
            </div>
        </div>

        <table id="employees-table" class="table table-bordered table-responsive">
            <thead>
            <tr>
                <th>Фамилия, Имя, Отчество</th>
                <th data-sortable="false">Действия</th>
            </tr>
            </thead>
            <tbody>
            <?php $__currentLoopData = $employees; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $employee): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <td><?php echo e($employee->name); ?></td>
                    <td>
                        <a href="/admin/employees/<?php echo e($employee->id); ?>" class="btn btn-sm btn-info">
                            <i class="fa fa-eye"></i>
                        </a>
                        <a href="/admin/employees/<?php echo e($employee->id); ?>/edit" class="btn btn-sm btn-warning ">
                            <i class="fa fa-edit"></i>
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
            $("#employees-table").DataTable($lang);
        });
    </script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('admin.layouts.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/nikitadragunov/code/laravel/teplouchet/resources/views/admin/employee/index.blade.php ENDPATH**/ ?>