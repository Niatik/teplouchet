

<?php $__env->startSection('title'); ?>
    ЮК-ДАСУ - Список пользователей
<?php $__env->stopSection(); ?>

<?php $__env->startSection('description'); ?>
    ЮК-ДАСУ - Список пользователей
<?php $__env->stopSection(); ?>


<?php $__env->startSection('content'); ?>
    <div class="col-sm-9 col-sm-offset-3 col-md-10 col-md-offset-2 main">
        <ol class="breadcrumb">
            <li>Список пользователей</li>
        </ol>

        <div class="row">
            <div class="page-header col-md-6">
                <h2>Список пользователей</h2>
            </div>
            <div class="col-md-6 text-right">
                <a href="/admin/users/create" class="btn btn-success btn-md">
                    <i class="fa fa-plus-circle"></i> Новый пользователь
                </a>
            </div>

        </div>

        <table id="users-table" class="table table-bordered table-responsive">
            <thead>
                <tr>
                    <th>Имя пользователя</th>
                    <th>E-mail</th>
                    <th>Адмнистратор</th>
                    <th>Срок договора</th>
                    <th data-sortable="false">Действия</th>
                </tr>
            </thead>
            <tbody>
            <?php $__currentLoopData = $users; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $user): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <td><?php echo e($user->name); ?></td>
                    <td><?php echo e($user->email); ?></td>
                    <?php if($user->is_admin): ?>
                        <td>Да</td>
                    <?php else: ?>
                        <td>Нет</td>
                    <?php endif; ?>
                    <?php if($user->profile): ?>
                        <td><?php echo e(date("d.m.Y", strtotime($user->profile->contract_date))); ?></td>
                    <?php else: ?>
                        <td></td>
                    <?php endif; ?>
                    <td>
                        <a href="/admin/users/<?php echo e($user->id); ?>" class="btn btn-sm btn-info">
                            <i class="fa fa-eye"></i>
                        </a>
                        <a href="/admin/users/<?php echo e($user->id); ?>/edit" class="btn btn-sm btn-warning">
                            <i class="fa fa-edit"></i>
                        </a>
                        <a href="/admin/users/<?php echo e($user->id); ?>/log" class="btn btn-sm btn-info">
                            <i class="fa fa-clock-o"></i>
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
            $("#users-table").DataTable($lang);
        });
    </script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('admin.layouts.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/nikitadragunov/Code/laravel/teplouchet/resources/views/admin/user/index.blade.php ENDPATH**/ ?>