

<?php $__env->startSection('title'); ?>
    Teplouchet.kz - Профиль пользователя
<?php $__env->stopSection(); ?>

<?php $__env->startSection('description'); ?>
    Teplouchet.kz - Профиль пользователя
<?php $__env->stopSection(); ?>


<?php $__env->startSection('content'); ?>
    <div class="container">
        <div class="row page-header">
            <h2>Просмотр профиля пользователя</h2>
        </div>


        <div class="row">
            <div class="col-md-8 col-md-offset-2">
                <table class="table table-hover">
                    <thead><h4>Профиль пользователя</h4></thead>
                    <tbody>
                    <tr>
                        <td><strong>Имя пользователя:</strong></td>
                        <td><?php echo e($user->name); ?></td>
                    </tr>
                    <tr>
                        <td><strong>E-mail Адрес</strong></td>
                        <td><?php echo e($user->email); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Срок контракта</strong></td>
                        <?php if($user->profile): ?>
                            <td><?php echo e(date("d.m.Y", strtotime($user->profile->contract_date))); ?></td>
                        <?php else: ?>
                            <td></td>
                        <?php endif; ?>
                    </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/nikitadragunov/Code/laravel/teplouchet/resources/views/profile/show.blade.php ENDPATH**/ ?>