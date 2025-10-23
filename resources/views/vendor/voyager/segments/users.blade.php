@php
    $users = $dataTypeContent->users ?? collect();
@endphp
<div class="panel panel-bordered">
    <div class="panel-body">
        <h4>Пользователи сегмента: {{ $dataTypeContent->name }}</h4>
        @if($users->isEmpty())
            <p class="text-muted">Нет пользователей в этом сегменте.</p>
        @else
            <ul class="list-group">
                @foreach($users as $user)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <a href="{{ route('voyager.users.index', ['segment_id' => $dataTypeContent->id]) }}#user-{{ $user->id }}">
                            {{ $user->name }} ({{ $user->email }})
                        </a>
                        <small>ID: {{ $user->id }}</small>
                    </li>
                @endforeach
            </ul>
        @endif
        <hr>
        <form action="{{ route('admin.segments.bonus.store', $dataTypeContent->id) }}" method="POST" class="mt-3">
            @csrf
            <div class="form-group">
                <label>Сумма бонусов</label>
                <input type="number" name="amount" step="0.01" min="0.01" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Причина начисления</label>
                <input type="text" name="reason" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Срок действия (в днях)</label>
                <input type="number" name="days_valid" value="30" min="1" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-success mt-2">
                <i class="voyager-gift"></i> Начислить бонусы всем пользователям сегмента
            </button>
        </form>
    </div>
</div>