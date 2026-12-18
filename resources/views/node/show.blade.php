@extends ('layouts.master')

@section('title')
    Teplouchet.kz - Редактирование узла
@stop

@section('description')
    Teplouchet.kz - Редактирование узла
@stop

@section('content')
    <div class="container">
        <ol class="breadcrumb">
            <li><a href="/nodes">Список узлов</a></li>
            <li class="active">Просмотр данных узла</li>
        </ol>

        <div class="row page-header">
            <h2>Просмотр данных узла</h2>
        </div>

        <div class="row">
            <div class="col-md-8 col-md-offset-2">
                <div class="panel panel-default">
                    <div class="panel-heading"><h3 class="panel-title">Данные узла</h3></div>
                    <div class="panel-body">

                        <div class="col-md-10 col-md-offset-1">
                            <table class="table table-hover">
                                <tbody>
                                    <tr>
                                        <td><strong>Наименование узла:</strong></td>
                                        <td>{{$node->name}}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Адрес узла:</strong></td>
                                        <td>{{$node->address}}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>№ прибора:</strong></td>
                                        <td>{{$node->mark}}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Тип прибора:</strong></td>
                                        <td>{{$node->device['name']}}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Обслуживающий:</strong></td>
                                        <td>{{ $node->employee['name'] }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Дата последующей поверки:</strong></td>
                                        <td>{{ $node->check_date }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>ТПС №:</strong></td>
                                        <td>{{ $node->tps }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Дата следующей поверки:</strong></td>
                                        <td>{{ $node->tps_date }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Расходомер 1:</strong></td>
                                        <td>{{ $node->rashodomer1 }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Дата следующей поверки:</strong></td>
                                        <td>{{ $node->rashodomer1_date }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Расходомер 2:</strong></td>
                                        <td>{{ $node->rashodomer2 }}</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Дата следующей поверки:</strong></td>
                                        <td>{{ $node->rashodomer2_date }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection