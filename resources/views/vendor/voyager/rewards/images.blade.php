@php
    $item = $data ?? $dataTypeContent;
    $isEditOrAdd = in_array(Route::currentRouteName(), [
        'voyager.rewards.edit', 'voyager.rewards.create'
    ]);
@endphp
@if(!empty($item->images) && $item->images->count())
    <div id="existing-images"
         style="display:flex; gap:10px; flex-wrap:wrap; align-items:flex-start;">
        @foreach($item->images()->orderBy('position')->get() as $img)
            <div class="image-item"
                 data-image-id="{{ $img->id }}"
                 data-position="{{ $img->position }}"
                 style="position:relative;">
                <img src="{{ Voyager::image($img->path) }}"
                     style="
                        width:180px;
                        height:150px;
                        object-fit:cover;
                        border-radius:10px;
                        border:1px solid #e5e5e5;
                     ">
                @if($isEditOrAdd)
                    <button type="button"
                            onclick="markForDeletion({{ $img->id }}, this)"
                            style="
                                position:absolute;
                                top:-8px;
                                right:-8px;
                                background:#e74c3c;
                                color:#fff;
                                border:none;
                                border-radius:50%;
                                width:22px;
                                height:22px;
                                cursor:pointer;
                                font-weight:bold;
                            ">×
                    </button>
                    <div style="
                        position:absolute;
                        bottom:6px;
                        left:6px;
                        display:flex;
                        gap:6px;
                    ">
                        <button type="button"
                                class="btn-move-left btn btn-xs btn-light"
                                title="Влево">←</button>

                        <button type="button"
                                class="btn-move-right btn btn-xs btn-light"
                                title="Вправо">→</button>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
@else
    <span class="text-muted">Нет фото</span>
@endif
@if($isEditOrAdd)
    <div style="margin-top:12px;">
        <label for="images_upload">Добавить фото:</label>
        <input type="file" id="images_upload" name="images[]" multiple accept="image/*">
    </div>
    <input type="hidden" id="deleted_images" name="deleted_images" value="[]">
    <script>
        function markForDeletion(id, el) {
            el.closest('.image-item').remove();
            let field = document.getElementById('deleted_images');
            let deleted = JSON.parse(field.value);
            deleted.push(id);
            field.value = JSON.stringify(deleted);
        }
        document.addEventListener('DOMContentLoaded', function () {
            const container = document.getElementById('existing-images');
            container.addEventListener('click', function (e) {
                if (
                    e.target.classList.contains('btn-move-left') ||
                    e.target.classList.contains('btn-move-right')
                ) {
                    const div = e.target.closest('.image-item');
                    const id = div.dataset.imageId;
                    const direction = e.target.classList.contains('btn-move-left')
                        ? 'left'
                        : 'right';

                    fetch(`/admin/rewards/images/${id}/move`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({ direction })
                    })
                    .then(res => res.json())
                    .then(res => {
                        if (res.success) {
                            location.reload();
                        } else {
                            alert('Ошибка перемещения');
                        }
                    });
                }
            });
        });
    </script>
@endif