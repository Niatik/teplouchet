@extends('admin.layouts.master')

@section('title')
    ЮК-ДАСУ - Список пользователей
@stop

@section('description')
    ЮК-ДАСУ - Список пользователей
@stop


@section('content')
    <div class="col-sm-9 col-sm-offset-3 col-md-10 col-md-offset-2 main">
        <ol class="breadcrumb">
            <li>Список пользователей</li>
        </ol>

        <div class="row">
            <div class="page-header col-md-6">
                <h2>Список пользователей</h2>
            </div>
            <div class="col-md-6 text-right">
                <a href="/admin/users/create" class="btn btn-success btn-md">
                    <i class="fa fa-plus-circle"></i> Новый пользователь
                </a>
            </div>

        </div>

        <table id="users-table" class="table table-bordered table-responsive">
            <thead>
                <tr>
                    <th>Имя пользователя</th>
                    <th>E-mail</th>
                    <th>Адмнистратор</th>
                    <th>Срок договора</th>
                    <th data-sortable="false">Действия</th>
                </tr>
            </thead>
            <tbody>
            @foreach($users as $user)
                <tr>
                    <td>{{ $user->name }}</td>
                    <td>{{ $user->email }}</td>
                    @if ($user->is_admin)
                        <td>Да</td>
                    @else
                        <td>Нет</td>
                    @endif
                    @if ($user->profile)
                        <td>{{ date("d.m.Y", strtotime($user->profile->contract_date)) }}</td>
                    @else
                        <td></td>
                    @endif
                    <td>
                        <a href="/admin/users/{{ $user->id }}" class="btn btn-sm btn-info">
                            <i class="fa fa-eye"></i>
                        </a>
                        <a href="/admin/users/{{ $user->id }}/edit" class="btn btn-sm btn-warning">
                            <i class="fa fa-edit"></i>
                        </a>
                        <a href="/admin/users/{{ $user->id }}/log" class="btn btn-sm btn-info">
                            <i class="fa fa-clock-o"></i>
                        </a>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endsection
@section('scripts')
    <script>
        $(document).ready(function() {
            $("#users-table").DataTable($lang);
        });
    </script>
@endsection