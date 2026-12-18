@extends('admin.layouts.master')

@section('title')
    ЮК-ДАСУ - Список модемов
@stop

@section('description')
    ЮК-ДАСУ - Список модемов
@stop

@section('content')
    <div class="col-sm-9 col-sm-offset-3 col-md-10 col-md-offset-2 main">
        <ol class="breadcrumb">
            <li>Список модемов</li>
        </ol>

        <div class="row page-header">
            <h2>Список модемов</h2>
        </div>

        <table id="modems-table" class="table table-bordered table-responsive">
            <thead>
            <tr>
                <th>IMEI</th>
                <th>IP Адрес</th>
                <th>Порт</th>
                <th>Узел</th>
                <th data-sortable="false">Действия</th>
            </tr>
            </thead>
            <tbody>
            @foreach($modems as $modem)
                <tr>
                    <td>{{ $modem->imei}}</td>
                    <td>{{ $modem->ip_address }}</td>
                    <td>{{ $modem->port }}</td>
                    <td>{{ $modem->node['name'] }}</td>
                    <td>
                        <a href="/admin/modems/{{ $modem->id }}" class="btn btn-xs btn-info">
                            <i class="fa fa-eye"></i>
                        </a>
                        <a href="/admin/modems/{{ $modem->id }}/edit" class="btn btn-xs btn-warning">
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
            $("#modems-table").DataTable($lang);
        });
    </script>
@endsection