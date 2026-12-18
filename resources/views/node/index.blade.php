@extends('layouts.master')

@section('title')
    Teplouchet.kz - Список узлов
@stop

@section('description')
    Teplouchet.kz - Список узлов
@stop

@section('content')
    <div class="container">
        <ol class="breadcrumb">
            <li>Список узлов</li>
        </ol>

        <div class="row page-header">
            <h2>Список узлов</h2>
        </div>

        <div class="row">
            <div class="col-sm-12 col-md-16 col-lg-12">
                <table id="nodes-table" class="table table-bordered table-responsive">
                    <thead>
                    <tr>
                        <th>Наименование узла</th>
                        <th>Адрес</th>
                        <th>Тип прибора</th>
                        <th>№ прибора</th>
                        <th>Обслуживающий</th>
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
                            <td>{{ $node->address }}</td>
                            <td>{{ $node->device['name'] }}</td>
                            <td>{{ $node->mark }}</td>
                            <td>{{ $node->employee['name'] }}</td>
                            <td>{{ $node->message_reading }}</td>
                            <td>{{ date("d.m.Y", $node->date_reading) }}</td>
                                <td style="text-align: center">
                                <a href="/nodes/{{ $node->mark_hash }}/dailyreadings" class="btn btn-sm btn-info btn-block">
                                    <i class="fa fa-list"></i>Показания
                                </a>
                                @if ($node->mark_hash == '1404290')
                                        <a href="/nodes/{{ $node->mark_hash }}/hourlyreadings" class="btn btn-sm btn-info btn-block">
                                            <i class="fa fa-list"></i>Час. показания
                                        </a>
                                @endif
                                <a href="/nodes/{{ $node->mark_hash }}" class="btn btn-sm btn-info btn-block">
                                    <i class="fa fa-eye"></i>Подробности
                                </a>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
@section('scripts')
    <script>
        $(document).ready(function() {
            $("#nodes-table").DataTable($lang);
        });
    </script>
@endsection