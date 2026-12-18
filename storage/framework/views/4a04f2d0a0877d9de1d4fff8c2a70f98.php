

<?php $__env->startSection('content'); ?>
    <div class="col-sm-9 col-sm-offset-3 col-md-10 col-md-offset-2 main">
        <ol class="breadcrumb">
            <li><a href="/admin/employees">Список обслуживающего персонала</a></li>
            <li class="active">Просмотр записи работника</li>
        </ol>

        <div class="row page-header">
            <h2>Просмотр записи работника</h2>
        </div>


        <div class="row">
            <div class="col-md-8 col-md-offset-2">
                <table class="table table-hover">
                    <thead><h4>Данные работника</h4></thead>
                    <tbody>
                    <tr>
                        <td><strong>Ф.И.О. Работника:</strong></td>
                        <td><?php echo e($employee->name); ?></td>
                    </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="row">
            <div class="col-md-10 col-md-offset-1">
                <?php echo $__env->make('admin.employee._additional', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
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
<?php echo $__env->make('admin.layouts.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/nikitadragunov/code/laravel/teplouchet/resources/views/admin/employee/show.blade.php ENDPATH**/ ?>