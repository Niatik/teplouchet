@extends('admin.layouts.master')

@section('title')
    ЮК-ДАСУ - Просмотр посещений пользователя
@stop

@section('description')
    ЮК-ДАСУ - Просмотр посещений пользователя
@stop


@section('content')
    <div class="col-sm-9 col-sm-offset-3 col-md-10 col-md-offset-2 main">
        <ol class="breadcrumb">
            <li><a href="/admin/users">Список пользователей</a></li>
            <li class="active">Просмотр посещений пользователя</li>
        </ol>

        <div class="row page-header">
            <h2>Просмотр посещений пользователя</h2>
        </div>

        <table id="user-logs-table" class="table table-bordered table-responsive">
            <thead>
            <tr>
                <th>IP адрес</th>
                <th>Дата и время</th>
            </tr>
            </thead>
            <tbody>
            @foreach($user->userLogs as $log)
                <tr>
                    <td>{{ $log->ip }}</td>
                    <td>{{ date("d.m.Y H.i.s", strtotime($log->date_login)) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endsection