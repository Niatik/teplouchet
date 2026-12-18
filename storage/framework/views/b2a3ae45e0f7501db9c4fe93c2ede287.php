<?php if(Session::has('success')): ?>
<div class="alert alert-success">
    <button type="button" class="close" data-dismiss="alert">&times;</button>
    <strong>
        <i class="fa fa-check-circle fa-lg fa-fw"></i> Success. &nbsp;
    </strong>
    <?php echo e(Session::get('success')); ?>

</div>
<?php endif; ?><?php /**PATH /Users/nikitadragunov/Code/laravel/teplouchet/resources/views/partials/success.blade.php ENDPATH**/ ?>