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
            <li><a href="/admin/users">Список пользователей</a></li>
            <li class="active">Просмотр данных пользователя</li>
        </ol>

        <div class="row page-header">
            <h2>Просмотр данных пользователя</h2>
        </div>

        <table class="table table-hover">
            <thead><h4>Данные пользователя</h4></thead>
            <tbody>
            <tr>
                <td><strong>Имя пользователя:</strong></td>
                <td>{{$user->name}}</td>
            </tr>
            <tr>
                <td><strong>E-mail Адрес</strong></td>
                <td>{{$user->email}}</td>
            </tr>
            <tr>
                <td><strong>Администратор</strong></td>
                @if ($user->is_admin)
                    <td>Да</td>
                @else
                    <td>Нет</td>
                @endif
            </tr>
            <tr>
                <td><strong>Срок контракта</strong></td>
                @if ($user->profile)
                    <td>{{ date("d.m.Y", strtotime($user->profile->contract_date)) }}</td>
                @else
                    <td></td>
                @endif
            </tr>
            </tbody>
        </table>

        <div class="row">
            <div class="col-md-10 col-md-offset-1">
                @include('admin.user._additional')
            </div>
        </div>

    </div>
@endsection
@section('scripts')
    <script>
        $(document).ready(function() {
            $("#node-table").DataTable($lang);
            $('#modal-detach-node').on('show.bs.modal', function(e) {

                //get data-id attribute of the clicked element
                var link = $(e.relatedTarget).data('link');
                var question = $(e.relatedTarget).data('question');
                $(".question-text").html('<i class="fa fa-question-circle fa-lg"></i> &nbsp;' + question);

                $("#modal-method").attr("action", link);
            });

        });
    </script>
@endsection