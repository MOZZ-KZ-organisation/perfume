@php
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
$route = request()->route()?->getName();
$isBrowse = Str::contains($route, 'voyager.segments.index');
$isRead   = Str::contains($route, ['voyager.segments.show', 'voyager.segments.read']);
$isEdit   = Str::contains($route, 'voyager.segments.edit');
if ($dataTypeContent instanceof Collection) {
    $segment = $data;
} else {
    $segment = $dataTypeContent;
}
$users = $segment?->users ?? collect();
$userNames = $users->pluck('name')->toArray();
$namesString = implode(', ', $userNames);
$shortText = Str::limit($namesString, 30);
@endphp
@if($users->count())
    @if($isBrowse)
        <a href="{{ route('voyager.users.index', ['segment_id' => $segment->id]) }}"
           style="text-decoration:none; color:#208590;">
            <p style="margin:0;">{{ $shortText }}</p>
        </a>
    @elseif($isRead || $isEdit)
        <div style="display:flex; flex-direction:column; gap:4px;">
            @foreach($users as $user)
                <a href="{{ route('voyager.users.show', $user->id) }}"
                   style="text-decoration:none; color:#208590;">
                    <p style="margin:0;">{{ Str::limit($user->name, 50) }} ({{ $user->email }})</p>
                </a>
            @endforeach
        </div>
    @endif
@else
    <span class="text-muted">Нет пользователей</span>
@endif
@if(($isRead || $isBrowse || $isEdit) && $segment)
    <div style="margin-top:8px;">
        <a href="{{ route('voyager.users.massBonus', ['segment_id' => $segment->id]) }}"
           class="btn btn-sm btn-success">
            Начислить бонусы
        </a>
    </div>
@endif