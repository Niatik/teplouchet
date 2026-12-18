<div class="row">
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">Список узлов пользователя</h3>
            </div>
        </div>
        <table id="node-table" class="table table-bordered table-responsive">
            <thead>
                <tr>
                    <th>Наименование</th>
                    <th>Адрес</th>
                    <th>№ прибора</th>
                    <th>Тип прибора</th>

                    <th data-sortable="false">
                        <a href="#" class="btn btn-sm btn-info btn-block" data-toggle="modal" data-target="#modal-node">
                            <i class="fa fa-link"></i>Присоединить
                        </a>
                    </th>
                </tr>
            </thead>

            <tbody>
                @foreach($user->nodes as $node)
                    <tr>
                        <td>{{ $node->name }}</td>
                        <td>{{ $node->address}}</td>
                        <td>{{ $node->mark }}</td>
                        <td>{{ $node->device['name'] }}</td>
                        <td>
                            <a href="#modal-detach-node" class="btn btn-sm btn-danger btn-block" data-toggle="modal"
                                data-question="Вы уверены что хотите отсоединить узел {{ $node->name }} от пользователя {{$user->name}}?" data-link="/admin/users/{{$user->id}}/nodes/{{$node->mark_hash}}">
                                <i class="fa fa-unlink"></i>Отсоединить
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- Attach Node Modal ialog --}}
<div class="modal fade" id="modal-node" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="/admin/users/{{ $user->id }}/nodes/">

                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">
                        &times;
                    </button>
                    <h4 class="modal-title">Присоединение узла</h4>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Узел
                            <select name="mark_hash" id="mark" class="form-control">
                                @foreach($nodes as $node)
                                    <option value="{{ $node->mark_hash }}">
                                        {{$node->name.' '.$node->address.' '.$node->mark}}
                                    </option>
                                @endforeach
                            </select>
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <input type="hidden" name="_token" value="{{ csrf_token() }}">
                    <button type="button" class="btn btn-default" data-dismiss="modal">
                        <i class="fa fa-close"></i>Закрыть
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-link"></i>Присоединить
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Detach Node Modal Dialog --}}
    <div class="modal fade" id="modal-detach-node" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">
                        &times;
                    </button>
                    <h4 class="modal-title">Пожалуйста подтвердите</h4>
                </div>
                <div class="modal-body">
                    <span class="question-text">
                        <i class="fa fa-question-circle fa-lg"></i> &nbsp;
                        Вы уверены что хотите отсоединить узел от пользователя {{$user->name}}?
                    </span>
                </div>
                <div class="modal-footer">
                    <form id="modal-method" method="POST" action=" ">
                        <input type="hidden" name="_token" value="{{ csrf_token() }}">
                        <input type="hidden" name="_method" value="DELETE">
                        <button type="button" class="btn btn-default" data-dismiss="modal">
                            <i class="fa fa-close"></i>Закрыть
                        </button>
                        <button type="submit" class="btn btn-danger">
                            <i class="fa fa-unlink"></i>Отсоединить
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
