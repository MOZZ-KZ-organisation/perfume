@extends('voyager::master')
@section('page_title', __('voyager::generic.'.(isset($dataTypeContent->id) ? 'edit' : 'add')) . ' ' . $dataType->display_name_singular)
@section('content')
<div class="page-content container-fluid">
    <div class="row">
        <div class="col-md-12">
            <div class="panel panel-bordered">
                <div class="panel-body">
                    <form method="POST" 
                          action="{{ isset($dataTypeContent->id) 
                            ? route('voyager.bonus-transactions.update', $dataTypeContent->id)
                            : route('voyager.bonus-transactions.store') }}">
                        @csrf
                        @if(isset($dataTypeContent->id))
                            @method('PUT')
                        @endif
                        @php
                            use Carbon\Carbon;
                            $singleUser = request('user_id') 
                                ? App\Models\User::find(request('user_id')) 
                                : ($dataTypeContent->user ?? null);
                            $daysValid = isset($dataTypeContent->expire_at, $dataTypeContent->created_at)
                                ? Carbon::parse($dataTypeContent->created_at)
                                    ->diffInDays(Carbon::parse($dataTypeContent->expire_at))
                                : null;
                        @endphp
                        @if($singleUser)
                            <input type="hidden" name="user_id" value="{{ $singleUser->id }}">
                            <div class="form-group">
                                <label>Пользователь</label>
                                <input type="text" class="form-control" value="{{ $singleUser->name }}" disabled>
                            </div>
                        @else
                            <div class="form-group">
                                <label for="user_id">Пользователь</label>
                                <select name="user_id" id="user_id" class="form-control select2" required>
                                    <option value="">Выберите пользователя</option>
                                    @foreach(App\Models\User::orderBy('name')->get() as $user)
                                        <option value="{{ $user->id }}" 
                                            {{ old('user_id', $dataTypeContent->user_id ?? null) == $user->id ? 'selected' : '' }}>
                                            {{ $user->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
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
                                   value="{{ old('days_valid', $daysValid) }}" required>
                            @if(isset($dataTypeContent->expire_at))
                                <small class="text-muted">
                                    Создано: {{ \Carbon\Carbon::parse($dataTypeContent->created_at)->format('d.m.Y H:i') }},
                                    истекает: {{ \Carbon\Carbon::parse($dataTypeContent->expire_at)->format('d.m.Y H:i') }}
                                </small>
                            @endif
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
@section('javascript')
<script>
    $(document).ready(function() {
        $('.select2').select2({
            placeholder: "Выберите пользователя",
            allowClear: true
        });
    });
</script>
@stop
