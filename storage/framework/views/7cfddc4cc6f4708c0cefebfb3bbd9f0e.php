

<?php $__env->startSection('title'); ?>
    ЮК-ДАСУ - Редактирование узла
<?php $__env->stopSection(); ?>

<?php $__env->startSection('description'); ?>
    ЮК-ДАСУ - Редактирование узла
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="col-sm-9 col-sm-offset-3 col-md-10 col-md-offset-2 main">
        <ol class="breadcrumb">
            <li><a href="/admin/nodes">Список узлов</a></li>
            <li class="active">Редактирование узла</li>
        </ol>

        <div class="row page-header">
            <h2>Редактирование узла</h2>
        </div>


        <div class="row">
            <div class="col-md-8 col-md-offset-2">
                <div class="panel panel-default">
                    <div class="panel-heading"><h3 class="panel-title">Редактирование узла</h3></div>
                    <div class="panel-body">
                        <form class="form-horizontal" role="form" method="post" action="/admin/nodes/<?php echo e($node->mark_hash); ?>">
                            <input type="hidden" name="_token" value="<?php echo e(csrf_token()); ?>">
                            <input type="hidden" name="_method" value="PUT">
                            <input type="hidden" name="mark_hash" value="<?php echo e($node->mark_hash); ?>">

                            <div class="col-md-10 col-md-offset-1">
                                <table class="table table-hover">
                                    <thead><h4>Данные узла</h4></thead>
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
                                            <td><strong>№ прибора</strong></td>
                                            <td><?php echo e($node->mark); ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Тип прибора</strong></td>
                                            <td><?php echo e($node->device?->name); ?></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Обслуживающий</strong></td>
                                            <td>
                                                <select name="employee_id" id="employee" class="form-control">
                                                    <?php $__currentLoopData = $employees; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $employee): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                                        <?php if($employee->id == $node->employee_id): ?>
                                                            <option value="<?php echo e($employee->id); ?>" selected>
                                                                <?php echo e($employee->name); ?>

                                                            </option>
                                                        <?php else: ?>
                                                            <option value="<?php echo e($employee->id); ?>">
                                                                <?php echo e($employee->name); ?>

                                                            </option>
                                                        <?php endif; ?>
                                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                                </select>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div class="form-group">
                                <div class="col-md-12 col-md-offset-3">
                                    <button type="submit" class="btn btn-primary btn-md">
                                        <i class="fa fa-save"></i>
                                        &nbsp; Сохранить изменения
                                    </button>
                                    <button type="button" class="btn btn-danger btn-md"
                                            data-toggle="modal" data-target="#modal-delete">
                                        <i class="fa fa-trash"></i>
                                        Удалить
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-10 col-md-offset-1">
                <?php echo $__env->make('admin.node._additional', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            </div>
        </div>

    </div>

    
    <div class="modal fade" id="modal-delete" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">
                        &times;
                    </button>
                    <h4 class="modal-title">Пожалуйста подтвердите</h4>
                </div>
                <div class="modal-body">
                    <i class="fa fa-question-circle fa-lg"></i> &nbsp;
                    Вы уверены что хотите удалить этот узел?
                </div>
                <div class="modal-footer">
                    <form method="POST" action="/admin/nodes/<?php echo e($node->mark_hash); ?>">
                        <input type="hidden" name="_token" value="<?php echo e(csrf_token()); ?>">
                        <input type="hidden" name="_method" value="DELETE">
                        <button type="button" class="btn btn-default" data-dismiss="modal">
                            <i class="fa fa-close"></i>Закрыть
                        </button>
                        <button type="submit" class="btn btn-danger">
                            <i class="fa fa-trash"></i> Удалить
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>
<?php $__env->startSection('scripts'); ?>
    <script>
        $(document).ready(function() {
            $("#node-table").DataTable($lang);
            $('#modal-detach-user').on('show.bs.modal', function(e) {

                //get data-id attribute of the clicked element
                var link = $(e.relatedTarget).data('link');
                var question = $(e.relatedTarget).data('question');
                $(".question-text").html('<i class="fa fa-question-circle fa-lg"></i> &nbsp;' + question);

                $("#modal-method").attr("action", link);
            });
        });
    </script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('admin.layouts.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/nikitadragunov/code/laravel/teplouchet/resources/views/admin/node/edit.blade.php ENDPATH**/ ?>