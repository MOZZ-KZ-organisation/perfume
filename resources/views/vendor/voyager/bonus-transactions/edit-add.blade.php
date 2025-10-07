@extends('voyager::master')

@section('page_title', 'Массовое начисление бонусов')

@section('content')
<div class="page-content container-fluid">
    <div class="row">
        <div class="col-md-12">
            <div class="panel panel-bordered">
                <div class="panel-body">
                    <form method="POST" action="{{ route('voyager.bonus-transactions.massStore') }}">
                        @csrf
                        @php
                            $singleUser = request('user_id') ? App\Models\User::find(request('user_id')) : null;
                        @endphp
                        @if($singleUser)
                            <input type="hidden" name="user_ids[]" value="{{ $singleUser->id }}">
                            <div class="form-group">
                                <label>Пользователь</label>
                                <input type="text" class="form-control" value="{{ $singleUser->name }}" disabled>
                            </div>
                        @else
                            <div class="form-group">
                                <label for="user_ids">Пользователи</label>
                                <select name="user_ids[]" id="user_ids" class="form-control select2" multiple required>
                                    <option value="all">Выбрать всех</option>
                                    @foreach(App\Models\User::orderBy('name')->get() as $user)
                                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                                    @endforeach
                                </select>
                                <small class="text-muted">
                                    Удерживайте <b>Ctrl</b> (или <b>Cmd</b> на Mac), чтобы выбрать нескольких пользователей.
                                </small>
                            </div>
                        @endif
                        <input type="hidden" name="type" value="promo">
                        <div class="form-group">
                            <label for="amount">Сумма бонуса</label>
                            <input type="number" step="0.01" name="amount" class="form-control"
                                   value="{{ old('amount') }}" required>
                        </div>
                        <div class="form-group">
                            <label for="reason">Причина начисления</label>
                            <input type="text" name="reason" class="form-control"
                                   value="{{ old('reason') }}" required>
                        </div>
                        <div class="form-group">
                            <label for="days_valid">Срок действия (в днях)</label>
                            <input type="number" min="1" name="days_valid" class="form-control"
                                   value="{{ old('days_valid') }}" required>
                        </div>
                        <button type="submit" class="btn btn-success">
                            Начислить бонусы
                        </button>
                        <a href="{{ route('voyager.users.index') }}" class="btn btn-default">
                            Отмена
                        </a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@stop
@section('javascript')
@if(!$singleUser)
<script>
$(document).ready(function() {
    $('.select2').select2({
        placeholder: "Выберите одного или нескольких пользователей",
        allowClear: true
    });
    $('#user_ids').on('change', function() {
        if ($(this).val().includes('all')) {
            $(this).val(['all']).trigger('change');
        }
    });
});
</script>
@endif
@stop
