<div class="row">
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Список узлов пользователя</h3>
            </div>
        </div>
        <table id="node-table" class="table table-bordered table-responsive">
            <thead>
                <tr>
                    <th>Наименование</th>
                    <th>Адрес</th>
                    <th>№ прибора</th>
                    <th>Тип прибора</th>

                    <th data-sortable="false">
                        <a href="#" class="btn btn-sm btn-info btn-block" data-toggle="modal" data-target="#modal-node">
                            <i class="fa fa-link"></i>Присоединить
                        </a>
                    </th>
                </tr>
            </thead>

            <tbody>
                <?php $__currentLoopData = $user->nodes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $node): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td><?php echo e($node->name); ?></td>
                        <td><?php echo e($node->address); ?></td>
                        <td><?php echo e($node->mark); ?></td>
                        <td><?php echo e($node->device?->name); ?></td>
                        <td>
                            <a href="#modal-detach-node" class="btn btn-sm btn-danger btn-block" data-toggle="modal"
                                data-question="Вы уверены что хотите отсоединить узел <?php echo e($node->name); ?> от пользователя <?php echo e($user->name); ?>?" data-link="/admin/users/<?php echo e($user->id); ?>/nodes/<?php echo e($node->mark_hash); ?>">
                                <i class="fa fa-unlink"></i>Отсоединить
                            </a>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>
    </div>
</div>


<div class="modal fade" id="modal-node" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="/admin/users/<?php echo e($user->id); ?>/nodes/">

                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">
                        &times;
                    </button>
                    <h4 class="modal-title">Присоединение узла</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Узел
                            <select name="mark_hash" id="mark" class="form-control">
                                <?php $__currentLoopData = $nodes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $node): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($node->mark_hash); ?>">
                                        <?php echo e($node->name.' '.$node->address.' '.$node->mark); ?>

                                    </option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <input type="hidden" name="_token" value="<?php echo e(csrf_token()); ?>">
                    <button type="button" class="btn btn-default" data-dismiss="modal">
                        <i class="fa fa-close"></i>Закрыть
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-link"></i>Присоединить
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>


    <div class="modal fade" id="modal-detach-node" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">
                        &times;
                    </button>
                    <h4 class="modal-title">Пожалуйста подтвердите</h4>
                </div>
                <div class="modal-body">
                    <span class="question-text">
                        <i class="fa fa-question-circle fa-lg"></i> &nbsp;
                        Вы уверены что хотите отсоединить узел от пользователя <?php echo e($user->name); ?>?
                    </span>
                </div>
                <div class="modal-footer">
                    <form id="modal-method" method="POST" action=" ">
                        <input type="hidden" name="_token" value="<?php echo e(csrf_token()); ?>">
                        <input type="hidden" name="_method" value="DELETE">
                        <button type="button" class="btn btn-default" data-dismiss="modal">
                            <i class="fa fa-close"></i>Закрыть
                        </button>
                        <button type="submit" class="btn btn-danger">
                            <i class="fa fa-unlink"></i>Отсоединить
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php /**PATH /Users/nikitadragunov/code/laravel/teplouchet/resources/views/admin/user/_additional.blade.php ENDPATH**/ ?>