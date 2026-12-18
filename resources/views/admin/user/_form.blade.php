<div class="form-group">
    <label class="col-md-3 control-label">Имя пользователя</label>
    <div class="col-md-9">
        <input type="text" class="form-control" name="name" value="{{ $user->name }}">
    </div>
</div>

<div class="form-group">
    <label class="col-md-3 control-label">E-Mail Адрес</label>
    <div class="col-md-9">
        <input type="email" class="form-control" name="email" value="{{ $user->email }}">
    </div>
</div>

<div class="form-group">
    <label class="col-md-3 control-label">Администратор</label>
    <div class="col-md-9">
        <select name="is_admin" id="is_admin" class="form-control">
            @if ($user->is_admin)
                <option value="0">
                    Нет
                </option>
                <option value="1" selected>
                    Да
                </option>
            @else
                <option value="0" selected>
                    Нет
                </option>
                <option value="1">
                    Да
                </option>
            @endif
        </select>
    </div>
</div>

<div class="form-group">
    <label class="col-md-3 control-label">Срок контракта</label>
        <div class="col-md-9">
            @if ($user->profile)
                <input type="text" name="contract_date" id="contract_date" class="form-control" value={{ date('d.m.Y', strtotime($user->profile?->contract_date)) }}>
            @else
                <input type="text" name="contract_date" id="contract_date" class="form-control" value={{ date("d.m.Y", time()) }}>
            @endif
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
</div>