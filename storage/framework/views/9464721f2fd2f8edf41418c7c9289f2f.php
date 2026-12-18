<div class="row">
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Список пользователей узла</h3>
            </div>
        </div>
        <table id="node-table" class="table table-bordered table-responsive">
            <thead>
            <tr>
                <th>Имя пользователя</th>
                <th>E-mail</th>

                <th data-sortable="false">
                    <a href="#" class="btn btn-sm btn-info btn-block" data-toggle="modal" data-target="#modal-user">
                        <i class="fa fa-link"></i>Присоединить
                    </a>
                </th>
            </tr>
            </thead>

            <tbody>
            <?php $__currentLoopData = $node->users; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $user): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <td><?php echo e($user->name); ?></td>
                    <td><?php echo e($user->email); ?></td>
                    <td>
                        <a href="#modal-detach-user" class="btn btn-sm btn-danger btn-block" data-toggle="modal"
                           data-question="Вы уверены что хотите отсоединить пользователя <?php echo e($user->name); ?> от узла <?php echo e($node->name); ?>?" data-link="/admin/nodes/<?php echo e($node->mark_hash); ?>/users/<?php echo e($user->id); ?>">
                            <i class="fa fa-unlink"></i>Отсоединить
                        </a>
                    </td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>
    </div>
</div>


<div class="modal fade" id="modal-user" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="/admin/nodes/<?php echo e($node->mark_hash); ?>/users/">

                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">
                        &times;
                    </button>
                    <h4 class="modal-title">Присоединение пользователя</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Пользователь
                            <select name="user_id" id="user" class="form-control">
                                <?php $__currentLoopData = $users; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $user): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($user->id); ?>">
                                        <?php echo e($user->name); ?>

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


<div class="modal fade" id="modal-detach-user" tabindex="-1">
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
                        Вы уверены что хотите отсоединить узел <?php echo e($node->name); ?> от пользователя?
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
<?php /**PATH /Users/nikitadragunov/code/laravel/teplouchet/resources/views/admin/node/_additional.blade.php ENDPATH**/ ?>