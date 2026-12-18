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
                                        <td><strong>№ прибора</strong></td>
                                        <td><?php echo e($node->mark); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Тип прибора</strong></td>
                                        <td><?php echo e($node->device?->name); ?></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Обслуживающий</strong></td>
                                        <td><?php echo e($node->employee?->name); ?></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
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
                            Закрыть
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
            $("#node-table").DataTable({
                "language": $lang.language
            });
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
<?php echo $__env->make('admin.layouts.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/nikitadragunov/Code/laravel/teplouchet/resources/views/admin/node/show.blade.php ENDPATH**/ ?>