@extends('admin.layouts.master')

@section('title')
    ЮК-ДАСУ - Список узлов
@stop

@section('description')
    ЮК-ДАСУ - Список узлов
@stop

@section('content')
    <div class="col-sm-9 col-sm-offset-3 col-md-10 col-md-offset-2 main">
        <ol class="breadcrumb">
            <li>Список узлов</li>
        </ol>

        <div class="row page-header">
            <h2>Список узлов</h2>
        </div>

        <table id="nodes-table" class="table table-bordered table-responsive">
            <thead>
            <tr>
                <th>Наименование узла</th>
                <th>Тип прибора</th>
                <th>№ прибора</th>
                <th>Модем</th>
                <th>Статус</th>
                <th>Дата снятия</th>
                <th data-sortable="false">Действия</th>
            </tr>
            </thead>
            <tbody>
            @foreach($nodes as $node)
                @if ($node->fail_readings)
                    @if ($node->fail && $node->modem)
                        <tr class="orange-row">
                    @else
                        <tr class="red-row">
                    @endif
                @elseif ($node->fail && $node->modem)
                    <tr class="yellow-row">
                @else
                    <tr>
                @endif
                    <td>{{ $node->name }}</td>
                    <td>{{ $node->device['name'] }}</td>
                    <td>{{ $node->mark }}</td>
                    @if ($node->modem['imei'])
                        <td>{{ $node->modem['ip_address'].' IMEI: '.$node->modem['imei']['imei']  }}</td>
                    @else
                        <td>{{ $node->modem['ip_address'] }}</td>
                    @endif
                    <td>{{ $node->message_reading }}</td>
                    <td>{{ date("d.m.Y", $node->date_reading) }}</td>
                    <td style="text-align: center">
                        <a href="/admin/nodes/{{ $node->mark_hash }}" class="btn btn-xs btn-info btn-block">
                            <i class="fa fa-eye"></i>Подробности
                        </a>
                        <a href="/admin/nodes/{{ $node->mark_hash }}/edit" class="btn btn-xs btn-warning btn-block">
                            <i class="fa fa-edit"></i>Редактирование
                        </a>
                        <a href="/admin/nodes/{{ $node->mark_hash }}/dailyreadings" class="btn btn-xs btn-info btn-block">
                            <i class="fa fa-list"></i>Показания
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
            $("#nodes-table").DataTable({
                language: $lang.language,
                "paging":   false,
                "order": []
            });
        });
    </script>
@endsection