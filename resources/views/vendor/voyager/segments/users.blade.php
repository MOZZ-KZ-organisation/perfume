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
    <div style="margin-top:8px; display:flex; flex-wrap:wrap; gap:8px;">
        <form id="massBonusSegmentForm" style="display:inline-block;">
            <button type="button"
                    class="btn btn-sm btn-success openSegmentBonusModal"
                    data-segment-id="{{ $segment->id }}"
                    data-segment-name="{{ $segment->name }}">
                <i class="voyager-gift"></i> Начислить бонусы
            </button>
        </form>
        <form id="massPushSegmentForm" style="display:inline-block;">
            <button type="button"
                    class="btn btn-sm btn-primary openSegmentPushModal"
                    data-segment-id="{{ $segment->id }}"
                    data-segment-name="{{ $segment->name }}">
                <i class="voyager-bell"></i> Отправить уведомление
            </button>
        </form>
    </div>
    {{-- Модалка для начисления бонусов (без изменений) --}}
    <div class="modal fade" id="massBonusModal" tabindex="-1" role="dialog" aria-labelledby="massBonusModalLabel">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form id="massBonusModalForm" method="POST" action="{{ route('voyager.users.massBonus') }}">
                    @csrf
                    <div class="modal-header">
                        <h4 class="modal-title" id="massBonusModalLabel">
                            <i class="voyager-gift"></i> Начислить бонусы выбранным пользователям
                        </h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="segment_id" value="">
                        <div class="form-group">
                            <label for="bonus-amount">Сумма бонуса</label>
                            <input type="number" name="amount" id="bonus-amount" class="form-control" required placeholder="Введите сумму">
                        </div>
                        <div class="form-group">
                            <label for="bonus-reason">Причина</label>
                            <input type="text" name="reason" id="bonus-reason" class="form-control" required placeholder="Например: Активность или подарок">
                        </div>
                        <div class="form-group">
                            <label for="bonus-days">Срок действия (в днях)</label>
                            <input type="number" name="days_valid" id="bonus-days" class="form-control" required value="30">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Отмена</button>
                        <button type="submit" class="btn btn-success">Начислить</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    {{-- Новая модалка для отправки уведомления --}}
    <div class="modal fade" id="massPushModal" tabindex="-1" role="dialog" aria-labelledby="massPushModalLabel">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form id="massPushModalForm" method="POST" action="{{ route('voyager.users.massPush') }}">
                    @csrf
                    <div class="modal-header">
                        <h4 class="modal-title" id="massPushModalLabel">
                            <i class="voyager-bell"></i> Отправить уведомление сегменту
                        </h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="segment_id" value="">
                        <div class="form-group">
                            <label for="push-title">Заголовок уведомления</label>
                            <input type="text" name="title" id="push-title" class="form-control" required placeholder="Введите заголовок">
                        </div>
                        <div class="form-group">
                            <label for="push-body">Текст уведомления</label>
                            <textarea name="body" id="push-body" class="form-control" rows="3" required placeholder="Введите сообщение"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Отмена</button>
                        <button type="submit" class="btn btn-primary">Отправить</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endif
@section('javascript')
<script>
$(document).on('click', '.openSegmentBonusModal', function() {
    const segmentId = $(this).data('segment-id');
    const segmentName = $(this).data('segment-name');
    $('#massBonusModalForm').find('input[name="segment_id"]').val(segmentId);
    $('#massBonusModalLabel').text(`Начислить бонусы сегменту: ${segmentName}`);
    $('#massBonusModal').modal('show');
});
// Открытие модалки для уведомления
$(document).on('click', '.openSegmentPushModal', function() {
    const segmentId = $(this).data('segment-id');
    const segmentName = $(this).data('segment-name');
    $('#massPushModalForm').find('input[name="segment_id"]').val(segmentId);
    $('#massPushModalLabel').text(`Отправить уведомление сегменту: ${segmentName}`);
    $('#massPushModal').modal('show');
});
</script>
@stop