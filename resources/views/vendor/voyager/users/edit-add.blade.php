@extends('voyager::master')

@section('content')
@php
$roles = \TCG\Voyager\Models\Role::all();
@endphp

<div class="page-content container-fluid">

    <div class="row">
        <div class="col-md-8 col-md-offset-2">

            <div class="panel panel-bordered">
                <div class="panel-heading">
                    <h3 class="panel-title">Редактирование пользователя</h3>
                </div>

                <div class="panel-body">

                    <form method="POST"
                          action="{{ route('voyager.users.update', $dataTypeContent->id) }}">

                        @csrf
                        @method('PUT')

                        {{-- NAME --}}
                        <div class="form-group">
                            <label>Имя</label>
                            <input type="text"
                                   value="{{ $dataTypeContent->name }}"
                                   class="form-control"
                                   readonly>
                            <input type="hidden" name="name" value="{{ $dataTypeContent->name }}">
                        </div>

                        {{-- EMAIL --}}
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email"
                                   value="{{ $dataTypeContent->email }}"
                                   class="form-control"
                                   readonly>
                            <input type="hidden" name="email" value="{{ $dataTypeContent->email }}">
                        </div>

                        <input type="hidden" name="promo_bonus" value="{{ $dataTypeContent->promo_bonus }}">

                        {{-- ROLE --}}
                        <div class="form-group">
                            <label>Роль</label>

                            <select name="role_id" class="form-control">
                                @foreach($roles as $role)
                                    <option value="{{ $role->id }}"
                                        {{ $dataTypeContent->role_id == $role->id ? 'selected' : '' }}>
                                        {{ $role->display_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- BUTTONS --}}
                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">
                                Сохранить
                            </button>

                            <a href="{{ route('voyager.users.index') }}"
                               class="btn btn-default">
                                Назад
                            </a>
                        </div>

                    </form>

                </div>
            </div>

        </div>
    </div>

</div>

@endsection