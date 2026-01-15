@extends('voyager::bread.edit-add')

@section('content')
    @parent
    <div class="col-md-12">
        <div class="panel panel-bordered" id="reward-options"
            style="{{ old('has_options', $dataTypeContent->has_options ?? false) ? '' : 'display:none' }}">
            <div class="panel-heading">
                <h3 class="panel-title">Опции награды</h3>
            </div>
            <div class="panel-body">
                <div id="options-list">
                    @php
                        $options = old(
                            'options',
                            isset($dataTypeContent)
                                ? $dataTypeContent->options->pluck('name')->toArray()
                                : []
                        );
                    @endphp
                    @foreach($options as $option)
                        <div class="option-row" style="margin-bottom:10px;">
                            <input type="text"
                                name="options[]"
                                class="form-control"
                                value="{{ $option }}"
                                placeholder="Название опции">
                            <button type="button"
                                    class="btn btn-danger btn-sm remove-option"
                                    style="margin-top:5px">
                                Удалить
                            </button>
                        </div>
                    @endforeach
                </div>
                <button type="button" class="btn btn-primary" id="add-option">
                    Добавить опцию
                </button>
            </div>
        </div>
    </div>
@endsection
@section('javascript')
<script>
    const hasOptionsCheckbox = document.querySelector('input[name="has_options"]');
    const optionsBlock = document.getElementById('reward-options');
    const optionsList = document.getElementById('options-list');
    hasOptionsCheckbox?.addEventListener('change', function () {
        optionsBlock.style.display = this.checked ? 'block' : 'none';
    });
    document.getElementById('add-option')?.addEventListener('click', () => {
        optionsList.insertAdjacentHTML('beforeend', `
            <div class="option-row" style="margin-bottom:10px;">
                <input type="text" name="options[]" class="form-control" placeholder="Название опции">
                <button type="button" class="btn btn-danger btn-sm remove-option" style="margin-top:5px">
                    Удалить
                </button>
            </div>
        `);
    });
    document.addEventListener('click', function (e) {
        if (e.target.classList.contains('remove-option')) {
            e.target.closest('.option-row').remove();
        }
    });
</script>
@endsection