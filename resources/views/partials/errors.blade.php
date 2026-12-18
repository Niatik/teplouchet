@if (count($errors) > 0)
    <div class="alert alert-danger">
        <strong>Опа!</strong>
        Есть некоторые проблемы с введенными данными.
        <ul>
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif