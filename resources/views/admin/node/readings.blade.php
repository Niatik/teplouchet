@extends('layouts.master')

@section('title')
    ЮК-ДАСУ - Показания узла - {{ $node->name }}
@stop

@section('description')
    ЮК-ДАСУ - Показания узла - {{ $node->name }}
@stop

@section('content')
    <div class="container">
        <ol class="breadcrumb">
            <li><a href="/admin/nodes">Список узлов</a></li>
            <li class="active">Показания узла - {{ $node->name }}</li>
        </ol>

        <div class="row page-header">
            <h2>Показания узла - {{ $node->name }}</h2>
        </div>


        <div class="row">
            <div class="col-md-2 col-md-offset-4">
                @if ($is_hourly)
                    <form class="form-inline" method="post" action="/nodes/{{ $node->mark_hash }}/hourlyreport ">
                @else
                    <form class="form-inline" method="post" action="/nodes/{{ $node->mark_hash }}/dailyreport ">
                @endif
                    <input type="hidden" name="_token" value="{{ csrf_token() }}">
                    <input name="date_from" type="hidden" class="form-control" value={{ $date_from }}>
                    <input name="date_to" type="hidden" class="form-control" value={{ $date_to }}>
                    <button class="btn btn-secondary btn-block" type="submit">Отчет</button>
                </form>
            </div>
            <div class="col-md-6">
                <form class="form-inline" method="post" action="/admin/nodes/{{ $node->mark_hash }}/ ">
                    <input type="hidden" name="_token" value="{{ csrf_token() }}">
                    <div class="input-group input-daterange">
                        <input name="date_from" type="text" class="form-control" value={{ $date_from }}>
                        <span class="input-group-addon">до</span>
                        <input name="date_to" type="text" class="form-control" value={{ $date_to }}>
                        <span class="input-group-btn">
                            <button class="btn btn-secondary" type="submit">Применить</button>
                        </span>
                    </div>
                </form>
            </div>
        </div>
        <div class="row">
            <div class="col-sm-12 col-md-16 col-lg-12">
                <table id="readings-table" class="table table-bordered table-responsive"  data-page-length='31'>
                    <thead>
                    <tr>
                        @foreach($col_headers as $col_header)
                            <th data-sortable="false">{{ $col_header }}</th>
                        @endforeach
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($reading_rows as $reading_row)
                        @if ($reading_row[count($reading_row) - 2])
                            <tr class="red-row">
                        @else
                            <tr>
                        @endif
                                @foreach($reading_row as $item)
                                    @if ($item === $reading_row[count($reading_row) - 3])
                                        @if ($item)
                                            <td>
                                                <input class="fail-checkbox" type="checkbox" checked="checked" date={{ $reading_row[count($reading_row) - 1] }} mark={{ $node->mark_hash }}>
                                            </td>
                                        @else
                                            <td>
                                                <input class="fail-checkbox" type="checkbox" date={{ $reading_row[count($reading_row) - 1] }} mark={{ $node->mark_hash }}>
                                                <span>{{ $reading_row[count($reading_row) - 2] }}</span>
                                            </td>
                                        @endif
                                    @else
                                        @if (($item !== $reading_row[count($reading_row) - 2]) && ($item !== $reading_row[count($reading_row) - 3]) && ($item !== $reading_row[count($reading_row) - 1]))
                                            <td>
                                                {{ $item }}
                                            </td>
                                        @endif
                                    @endif
                                @endforeach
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
            $("#readings-table").DataTable({
                language: $lang.language,
                "ordering": false,
                "searching": false
            });
            $('.input-group.input-daterange').datepicker({
                language: "ru"
            });
        });
        $('.fail-checkbox').click(function() {
            var $date = $(this).attr("date");
            var $mark = $(this).attr("mark");
            var $ignore = $(this).prop("checked");
            var $_token = "{{ csrf_token() }}";
            var $p = $(this).parents("tr").first();
            $.ajax({
                url : '/admin/reading/ignore/',
                data : {date: $date, mark: $mark, ignore: $ignore, _token: $_token},
                type : "POST",
                success: function (data) {
                    $p.toggleClass('red-row');
                }
            });
        })
    </script>
@endsection