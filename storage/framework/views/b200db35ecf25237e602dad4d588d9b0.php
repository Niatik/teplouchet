

<?php $__env->startSection('title'); ?>
    ЮК-ДАСУ - Редактирование записи работника
<?php $__env->stopSection(); ?>

<?php $__env->startSection('description'); ?>
    ЮК-ДАСУ - Редактирование записи работника
<?php $__env->stopSection(); ?>


<?php $__env->startSection('content'); ?>
    <div class="col-sm-9 col-sm-offset-3 col-md-10 col-md-offset-2 main">
        <ol class="breadcrumb">
             <li><a href="/admin/employees">Список обслуживающего персонала</a></li>
             <li class="active">Редактирование записи работника</li>
        </ol>

        <div class="row page-header">
            <h2>Редактирование записи работника</h2>
        </div>

        <div class="row">
            <div class="col-md-8 col-md-offset-2">
                <div class="panel panel-default">
                    <div class="panel-heading"><h3 class="panel-title">Данные работника</h3></div>
                    <div class="panel-body">
                        <form class="form-horizontal" role="form" method="post" action="/admin/employees/<?php echo e($employee->id); ?>">
                            <input type="hidden" name="_token" value="<?php echo e(csrf_token()); ?>">
                            <input type="hidden" name="_method" value="PUT">
                            <input type="hidden" name="id" value="<?php echo e($employee->id); ?>">

                            <?php echo $__env->make('admin.employee._form', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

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
                <?php echo $__env->make('admin.employee._additional', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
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
                    Вы уверены что хотите удалить этого работника?
                </div>
                <div class="modal-footer">
                    <form method="POST" action="/admin/employees/<?php echo e($employee->id); ?>">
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
<?php echo $__env->make('admin.layouts.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/nikitadragunov/code/laravel/teplouchet/resources/views/admin/employee/edit.blade.php ENDPATH**/ ?>