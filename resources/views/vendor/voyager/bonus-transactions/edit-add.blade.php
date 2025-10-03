@extends('voyager::master')

@section('page_title', __('voyager::generic.'.(isset($dataTypeContent->id) ? 'edit' : 'add')) . ' ' . $dataType->display_name_singular)

@section('content')
<div class="page-content container-fluid">
    <div class="row">
        <div class="col-md-12">
            <div class="panel panel-bordered">
                <div class="panel-body">

                    <form action="{{ isset($dataTypeContent->id) 
                                        ? route('voyager.'.$dataType->slug.'.update', $dataTypeContent->id) 
                                        : route('voyager.'.$dataType->slug.'.store') }}"
                          method="POST">
                        @csrf
                        @if(isset($dataTypeContent->id))
                            @method('PUT')
                        @endif

                        {{-- Скрытые --}}
                        <input type="hidden" name="user_id" value="{{ request('user_id', $dataTypeContent->user_id ?? '') }}">
                        <input type="hidden" name="type" value="promo">

                        {{-- Сумма --}}
                        <div class="form-group">
                            <label for="amount">Сумма бонуса</label>
                            <input type="number" step="0.01" name="amount" class="form-control" 
                                   value="{{ old('amount', $dataTypeContent->amount ?? '') }}" required>
                        </div>

                        {{-- Причина --}}
                        <div class="form-group">
                            <label for="reason">Причина начисления</label>
                            <input type="text" name="reason" class="form-control" 
                                   value="{{ old('reason', $dataTypeContent->reason ?? '') }}" required>
                        </div>

                        {{-- Дата окончания --}}
                        <div class="form-group">
                            <label for="expire_at">Дата окончания действия</label>
                            <input type="date" name="expire_at" class="form-control" 
                                   value="{{ old('expire_at', isset($dataTypeContent->expire_at) ? $dataTypeContent->expire_at->format('Y-m-d') : '') }}">
                        </div>

                        <button type="submit" class="btn btn-primary">
                            {{ isset($dataTypeContent->id) ? 'Обновить' : 'Создать' }}
                        </button>
                        <a href="{{ route('voyager.'.$dataType->slug.'.index') }}" class="btn btn-default">
                            Отмена
                        </a>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>
@stop
