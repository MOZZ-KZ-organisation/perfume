@extends('voyager::master')

@section('page_title', __('voyager::generic.'.(isset($dataTypeContent->id) ? 'edit' : 'add')) . ' ' . $dataType->display_name_singular)

@section('content')
<div class="page-content container-fluid">
    <div class="row">
        <div class="col-md-12">
            <div class="panel panel-bordered">
                <div class="panel-body">
                    <form method="POST" action="{{ route('voyager.bonus-transactions.store') }}">
                        @csrf
                        @if(isset($dataTypeContent->id))
                            @method('PUT')
                        @endif
                        <input type="hidden" name="user_id" value="{{ request('user_id', $dataTypeContent->user_id ?? '') }}">
                        <input type="hidden" name="type" value="promo">
                        <div class="form-group">
                            <label for="amount">Сумма бонуса</label>
                            <input type="number" step="0.01" name="amount" class="form-control" 
                                   value="{{ old('amount', $dataTypeContent->amount ?? '') }}" required>
                        </div>
                        <div class="form-group">
                            <label for="reason">Причина начисления</label>
                            <input type="text" name="reason" class="form-control" 
                                   value="{{ old('reason', $dataTypeContent->reason ?? '') }}" required>
                        </div>
                        <div class="form-group">
                            <label for="days_valid">Срок действия (в днях)</label>
                            <input type="number" min="1" name="days_valid" class="form-control" 
                                   value="{{ old('days_valid') }}" required>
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
