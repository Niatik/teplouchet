@extends('layouts.master')

@section('title')
    Teplouchet.kz - Профиль пользователя
@stop

@section('description')
    Teplouchet.kz - Профиль пользователя
@stop


@section('content')
    <div class="container">
        <div class="row page-header">
            <h2>Просмотр профиля пользователя</h2>
        </div>


        <div class="row">
            <div class="col-md-8 col-md-offset-2">
                <table class="table table-hover">
                    <thead><h4>Профиль пользователя</h4></thead>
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
                        <td><strong>Срок контракта</strong></td>
                        @if ($user->profile)
                            <td>{{ date("d.m.Y", strtotime($user->profile->contract_date)) }}</td>
                        @else
                            <td></td>
                        @endif
                    </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection