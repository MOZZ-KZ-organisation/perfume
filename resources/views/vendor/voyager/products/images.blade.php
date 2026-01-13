@php
    $item = $data ?? $dataTypeContent;
    $isEditOrAdd = in_array(Route::currentRouteName(), [
        'voyager.products.edit', 'voyager.products.create'
    ]);
@endphp
@if(!empty($item->images) && $item->images->count())
    <div id="existing-images" style="display:flex; gap:5px; flex-wrap:wrap; align-items:flex-start;">
        @foreach($item->images()->orderBy('position')->get() as $img)
            <div class="image-item" style="position:relative;" data-image-id="{{ $img->id }}" data-position="{{ $img->position }}">
                <img src="{{ Voyager::image($img->path) }}" width="100" height="70" style="object-fit:cover; border-radius:8px;">
                @if($isEditOrAdd)
                    <button type="button"
                            onclick="markForDeletion({{ $img->id }}, this)"
                            style="position:absolute; top:-6px; right:-6px; background:#f00; color:#fff; border:none; border-radius:50%; width:18px; height:18px; cursor:pointer;">×
                    </button>
                    <div style="position:absolute; bottom:2px; left:2px; display:flex; gap:2px;">
                        <button type="button" class="btn-move-left btn btn-sm btn-light" style="padding:0 4px; color:#000">←</button>
                        <button type="button" class="btn-move-right btn btn-sm btn-light" style="padding:0 4px; color:#000">→</button>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
@else
    <span class="text-muted">Нет фото</span>
@endif
@if($isEditOrAdd)
    <div style="margin-top:10px;">
        <label for="images_upload">Добавить фото:</label>
        <input type="file" id="images_upload" name="images[]" multiple accept="image/*">
    </div>
    <input type="hidden" id="deleted_images" name="deleted_images" value="[]">
    <script>
        function markForDeletion(id, el) {
            el.closest('div[data-image-id]').remove();
            let field = document.getElementById('deleted_images');
            let deleted = JSON.parse(field.value);
            deleted.push(id);
            field.value = JSON.stringify(deleted);
        }
        document.addEventListener('DOMContentLoaded', function() {
            const container = document.getElementById('existing-images');
            container.addEventListener('click', function(e) {
                if(e.target.classList.contains('btn-move-left') || e.target.classList.contains('btn-move-right')) {
                    const div = e.target.closest('.image-item');
                    const id = div.dataset.imageId;
                    const direction = e.target.classList.contains('btn-move-left') ? 'left' : 'right';
                    fetch(`/admin/images/${id}/move`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({direction})
                    }).then(res => res.json())
                    .then(res => {
                        if(res.success) {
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