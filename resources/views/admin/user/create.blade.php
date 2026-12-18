@extends('admin.layouts.master')

@section('title')
    ЮК-ДАСУ - Создание пользователя
@stop

@section('description')
    ЮК-ДАСУ - Создание пользователя
@stop

@section('content')
    <div class="col-sm-9 col-sm-offset-3 col-md-10 col-md-offset-2 main">
        <ol class="breadcrumb">
            <li><a href="/admin/users">Список пользователей</a></li>
            <li class="active">Создание пользователя</li>
        </ol>

        <div class="row page-header">
            <h2>Создание пользователя</h2>
        </div>

        <div class="row">
            <div class="col-md-8 col-md-offset-2">
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h3 class="panel-title">Новый пользователь</h3>
                    </div>
                    <div class="panel-body">
                        <form class="form-horizontal" role="form" method="post" action="/admin/users">
                            <input type="hidden" name="_token" value="{{ csrf_token() }}">

                            @include('admin.user._form')

                            <div class="form-group">
                                <div class="col-md-6 col-md-offset-4">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fa fa-plus-circle"></i>
                                        &nbsp; Добавить Нового пользователя
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@section('scripts')
    <script>
        $(document).ready(function() {
            $('#contract_date').datepicker({
                language: "ru"
            });
        });
    </script>
@endsection