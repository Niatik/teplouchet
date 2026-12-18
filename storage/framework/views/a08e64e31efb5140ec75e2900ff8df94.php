

<?php $__env->startSection('title'); ?>
    ЮК-ДАСУ - Показания узла - <?php echo e($node->name); ?>

<?php $__env->stopSection(); ?>

<?php $__env->startSection('description'); ?>
    ЮК-ДАСУ - Показания узла - <?php echo e($node->name); ?>

<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
    <div class="container">
        <ol class="breadcrumb">
            <li><a href="/admin/nodes">Список узлов</a></li>
            <li class="active">Показания узла - <?php echo e($node->name); ?></li>
        </ol>

        <div class="row page-header">
            <h2>Показания узла - <?php echo e($node->name); ?></h2>
        </div>


        <div class="row">
            <div class="col-md-2 col-md-offset-4">
                <?php if($is_hourly): ?>
                    <form class="form-inline" method="post" action="/nodes/<?php echo e($node->mark_hash); ?>/hourlyreport ">
                <?php else: ?>
                    <form class="form-inline" method="post" action="/nodes/<?php echo e($node->mark_hash); ?>/dailyreport ">
                <?php endif; ?>
                    <input type="hidden" name="_token" value="<?php echo e(csrf_token()); ?>">
                    <input name="date_from" type="hidden" class="form-control" value=<?php echo e($date_from); ?>>
                    <input name="date_to" type="hidden" class="form-control" value=<?php echo e($date_to); ?>>
                    <button class="btn btn-secondary btn-block" type="submit">Отчет</button>
                </form>
            </div>
            <div class="col-md-6">
                <form class="form-inline" method="post" action="/admin/nodes/<?php echo e($node->mark_hash); ?>/ ">
                    <input type="hidden" name="_token" value="<?php echo e(csrf_token()); ?>">
                    <div class="input-group input-daterange">
                        <input name="date_from" type="text" class="form-control" value=<?php echo e($date_from); ?>>
                        <span class="input-group-addon">до</span>
                        <input name="date_to" type="text" class="form-control" value=<?php echo e($date_to); ?>>
                        <span class="input-group-btn">
                            <button class="btn btn-secondary" type="submit">Применить</button>
                        </span>
                    </div>
                </form>
            </div>
        </div>
        <div class="row">
            <div class="col-sm-12 col-md-16 col-lg-12">
                <table id="readings-table" class="table table-bordered table-responsive"  data-page-length='31'>
                    <thead>
                    <tr>
                        <?php $__currentLoopData = $col_headers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $col_header): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <th data-sortable="false"><?php echo e($col_header); ?></th>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tr>
                    </thead>
                    <tbody>
                    <?php $__currentLoopData = $reading_rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $reading_row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php if($reading_row[count($reading_row) - 2]): ?>
                            <tr class="red-row">
                        <?php else: ?>
                            <tr>
                        <?php endif; ?>
                                <?php $__currentLoopData = $reading_row; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php if($item === $reading_row[count($reading_row) - 3]): ?>
                                        <?php if($item): ?>
                                            <td>
                                                <input class="fail-checkbox" type="checkbox" checked="checked" date=<?php echo e($reading_row[count($reading_row) - 1]); ?> mark=<?php echo e($node->mark_hash); ?>>
                                            </td>
                                        <?php else: ?>
                                            <td>
                                                <input class="fail-checkbox" type="checkbox" date=<?php echo e($reading_row[count($reading_row) - 1]); ?> mark=<?php echo e($node->mark_hash); ?>>
                                                <span><?php echo e($reading_row[count($reading_row) - 2]); ?></span>
                                            </td>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <?php if(($item !== $reading_row[count($reading_row) - 2]) && ($item !== $reading_row[count($reading_row) - 3]) && ($item !== $reading_row[count($reading_row) - 1])): ?>
                                            <td>
                                                <?php echo e($item); ?>

                                            </td>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>
<?php $__env->startSection('scripts'); ?>
    <script>
        $(document).ready(function() {
            $("#readings-table").DataTable({
                language: $lang.language,
                "ordering": false,
                "searching": false
            });
            $('.input-group.input-daterange').datepicker({
                language: "ru"
            });
        });
        $('.fail-checkbox').click(function() {
            var $date = $(this).attr("date");
            var $mark = $(this).attr("mark");
            var $ignore = $(this).prop("checked");
            var $_token = "<?php echo e(csrf_token()); ?>";
            var $p = $(this).parents("tr").first();
            $.ajax({
                url : '/admin/reading/ignore/',
                data : {date: $date, mark: $mark, ignore: $ignore, _token: $_token},
                type : "POST",
                success: function (data) {
                    $p.toggleClass('red-row');
                }
            });
        })
    </script>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.master', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Users/nikitadragunov/code/laravel/teplouchet/resources/views/admin/node/readings.blade.php ENDPATH**/ ?>