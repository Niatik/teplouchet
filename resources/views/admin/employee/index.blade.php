@extends('admin.layouts.master')

@section('title')
    ЮК-ДАСУ - Список обслуживающего персонала
@stop

@section('description')
    ЮК-ДАСУ - Список обслуживающего персонала
@stop


@section('content')
    <div class="col-sm-9 col-sm-offset-3 col-md-10 col-md-offset-2 main">
        <ol class="breadcrumb">
            <li>Список обслуживающего персонала</li>
        </ol>

        <div class="row">
            <div class="page-header col-md-6">
                <h2>Список обслуживающего персонала</h2>
            </div>

            <div class="col-md-6 text-right">
                <a href="/admin/employees/create" class="btn btn-success btn-md">
                    <i class="fa fa-plus-circle"></i> Новый работник
                </a>
            </div>
        </div>

        <table id="employees-table" class="table table-bordered table-responsive">
            <thead>
            <tr>
                <th>Фамилия, Имя, Отчество</th>
                <th data-sortable="false">Действия</th>
            </tr>
            </thead>
            <tbody>
            @foreach($employees as $employee)
                <tr>
                    <td>{{ $employee->name }}</td>
                    <td>
                        <a href="/admin/employees/{{ $employee->id }}" class="btn btn-sm btn-info">
                            <i class="fa fa-eye"></i>
                        </a>
                        <a href="/admin/employees/{{ $employee->id }}/edit" class="btn btn-sm btn-warning ">
                            <i class="fa fa-edit"></i>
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
            $("#employees-table").DataTable($lang);
        });
    </script>
@endsection