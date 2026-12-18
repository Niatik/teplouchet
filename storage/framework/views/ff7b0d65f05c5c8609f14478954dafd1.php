

<?php $__env->startSection('title'); ?>
    ЮК-ДАСУ - Список пользователей
<?php $__env->stopSection(); ?>

<?php $__env->startSection('description'); ?>
    ЮК-ДАСУ - Список пользователей
<?php $__env->stopSection(); ?>


<?php $__env->startSection('content'); ?>
    <div class="col-sm-9 col-sm-offset-3 col-md-10 col-md-offset-2 main">
        <ol class="breadcrumb">
            <li><a href="/admin/users">Список пользователей</a></li>
            <li class="active">Просмотр данных пользователя</li>
        </ol>

        <div class="row page-header">
            <h2>Просмотр данных пользователя</h2>
        </div>

        <table class="table table-hover">
            <thead><h4>Данные пользователя</h4></thead>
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
                <td><strong>Администратор</strong></td>
                <?php if($user->is_admin): ?>
                    <td>Да</td>
                <?php else: ?>
                    <td>Нет</td>
                <?php endif; ?>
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

        <div class="row">
            <div class="col-md-10 col-md-offset-1">
                <?php echo $__env->make('admin.user._additional', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            </div>
        </div>

    </div>
<?php $__env->stopSection(); ?>
<?php $__env->startSection('scripts'); ?>
    <script>
        $(document).ready(function() {
            $("#node-table").DataTable($lang);
            $('#modal-detach-node').on('show.bs.modal', function(e) {

                //get data-id attribute of the clicked element
                var link = $(e.relatedTarget).data('link');
                var question = $(e.relatedTarget).data('question');
                $(".question-text").html('<i class="fa fa-question-circle fa-lg"></i> &nbsp;' + question);

                $("#modal-method").attr("action", link);
            });

        });
    </script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('admin.layouts.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/nikitadragunov/code/laravel/teplouchet/resources/views/admin/user/show.blade.php ENDPATH**/ ?>