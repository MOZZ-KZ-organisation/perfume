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
                        <div class="form-group">
                            <label>Пользователь</label>
                            <select name="user_id" class="form-control">
                                @foreach($users as $user)
                                    <option value="{{ $user->id }}">{{ $user->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Тип</label>
                            <select name="type" class="form-control">
                                <option value="cash">Cash</option>
                                <option value="promo">Promo</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Сумма</label>
                            <input type="number" name="amount" class="form-control" step="0.01">
                        </div>
                        <div class="form-group">
                            <label>Причина</label>
                            <input type="text" name="reason" class="form-control">
                        </div>
                        <div class="form-group">
                            <label>Срок действия (в днях)</label>
                            <input type="number" name="days_valid" class="form-control" min="1">
                        </div>
                        <input type="hidden" name="expire_at" id="expire_at">
                        <button type="submit" class="btn btn-success">Сохранить</button>
                    </form>
                    <script>
                    document.querySelector('form').addEventListener('submit', function (e) {
                        const daysValid = document.querySelector('input[name="days_valid"]').value;
                        if (daysValid) {
                            const now = new Date();
                            now.setDate(now.getDate() + parseInt(daysValid));
                            const year  = now.getFullYear();
                            const month = String(now.getMonth() + 1).padStart(2, '0');
                            const day   = String(now.getDate()).padStart(2, '0');
                            document.getElementById('expire_at').value = `${year}-${month}-${day}`;
                        }
                    });
                    </script>
                </div>
            </div>
        </div>
    </div>
</div>
@stop
