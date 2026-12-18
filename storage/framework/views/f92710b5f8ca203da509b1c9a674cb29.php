<div class="form-group">
    <label class="col-md-3 control-label">Имя пользователя</label>
    <div class="col-md-9">
        <input type="text" class="form-control" name="name" value="<?php echo e($user->name); ?>">
    </div>
</div>

<div class="form-group">
    <label class="col-md-3 control-label">E-Mail Адрес</label>
    <div class="col-md-9">
        <input type="email" class="form-control" name="email" value="<?php echo e($user->email); ?>">
    </div>
</div>

<div class="form-group">
    <label class="col-md-3 control-label">Администратор</label>
    <div class="col-md-9">
        <select name="is_admin" id="is_admin" class="form-control">
            <?php if($user->is_admin): ?>
                <option value="0">
                    Нет
                </option>
                <option value="1" selected>
                    Да
                </option>
            <?php else: ?>
                <option value="0" selected>
                    Нет
                </option>
                <option value="1">
                    Да
                </option>
            <?php endif; ?>
        </select>
    </div>
</div>

<div class="form-group">
    <label class="col-md-3 control-label">Срок контракта</label>
        <div class="col-md-9">
            <?php if($user->profile): ?>
                <input type="text" name="contract_date" id="contract_date" class="form-control" value=<?php echo e(date('d.m.Y', strtotime($user->profile?->contract_date))); ?>>
            <?php else: ?>
                <input type="text" name="contract_date" id="contract_date" class="form-control" value=<?php echo e(date("d.m.Y", time())); ?>>
            <?php endif; ?>
        </div>
</div>

<div class="form-group">
    <label class="col-md-3 control-label">Пароль</label>
    <div class="col-md-9">
        <input type="password" class="form-control" name="password" value="password">
    </div>
</div>

<div class="form-group">
    <label class="col-md-3 control-label">Подтверждение пароля</label>
    <div class="col-md-9">
        <input type="password" class="form-control" name="password_confirmation" value="password">
    </div>
</div><?php /**PATH /Users/nikitadragunov/code/laravel/teplouchet/resources/views/admin/user/_form.blade.php ENDPATH**/ ?>