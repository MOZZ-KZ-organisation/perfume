@php
use Illuminate\Database\Eloquent\Collection;
if ($dataTypeContent instanceof Collection) {
    $segment = $data;
} else {
    $segment = $dataTypeContent;
}
$users = $segment?->users ?? collect();
@endphp
<div class="panel panel-bordered">
    <div class="panel-body">
        <h4>Пользователи сегмента: {{ $segment->name ?? 'Без названия' }}</h4>
        @if($users->isEmpty())
            <p class="text-muted">Нет пользователей в этом сегменте.</p>
        @else
            <ul class="list-group" style="margin-bottom: 15px;">
                @foreach($users as $user)
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <a href="{{ route('voyager.users.index', ['segment_id' => $segment->id]) }}#user-{{ $user->id }}">
                            {{ $user->name }} ({{ $user->email }})
                        </a>
                        <small>ID: {{ $user->id }}</small>
                    </li>
                @endforeach
            </ul>
        @endif
        <a href="{{ route('voyager.users.index', ['segment_id' => $segment->id]) }}"
           class="btn btn-primary btn-sm">
            Перейти к пользователям сегмента
        </a>
        <a href="{{ route('voyager.bonus-transactions.mass', ['segment_id' => $segment->id]) }}"
           class="btn btn-success btn-sm">
            Начислить бонусы пользователям
        </a>
    </div>
</div>