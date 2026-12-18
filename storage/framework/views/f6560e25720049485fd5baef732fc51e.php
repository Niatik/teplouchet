<?php if(count($errors) > 0): ?>
    <div class="alert alert-danger">
        <strong>Опа!</strong>
        Есть некоторые проблемы с введенными данными.
        <ul>
            <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <li><?php echo e($error); ?></li>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </ul>
    </div>
<?php endif; ?><?php /**PATH /Users/nikitadragunov/Code/laravel/teplouchet/resources/views/partials/errors.blade.php ENDPATH**/ ?>