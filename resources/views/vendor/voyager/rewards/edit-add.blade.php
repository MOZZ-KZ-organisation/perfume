@extends('voyager::master')

@section('page_title')
    {{ $dataTypeContent->id ? __('voyager::generic.edit') : __('voyager::generic.add') }}
    {{ $dataType->display_name_singular }}
@endsection

@section('page_header')
    <h1 class="page-title">
        <i class="{{ $dataType->icon }}"></i>
        {{ $dataTypeContent->id ? __('voyager::generic.edit') : __('voyager::generic.add') }}
        {{ $dataType->display_name_singular }}
    </h1>
@stop

@section('content')
<div class="page-content edit-add container-fluid">
    <div class="row">
        <div class="col-md-12">

            <form
                role="form"
                class="form-edit-add"
                action="{{ $dataTypeContent->id
                    ? route('voyager.' . $dataType->slug . '.update', $dataTypeContent->id)
                    : route('voyager.' . $dataType->slug . '.store') }}"
                method="POST"
                enctype="multipart/form-data"
            >
                @csrf
                @if($dataTypeContent->id)
                    @method('PUT')
                @endif

                {{-- hidden fields --}}
                <input type="hidden" name="id" value="{{ $dataTypeContent->id ?? '' }}">

                <div class="panel panel-bordered">

                    <div class="panel-body">

                        {{-- STANDARD VOYAGER FIELDS --}}
                        @php
                            $rows = $dataTypeContent->id
                                ? $dataType->editRows
                                : $dataType->addRows;
                        @endphp

                        @foreach($rows as $row)
                            <div class="form-group">
                                <label>
                                    {{ $row->display_name }}
                                    @if($row->required)
                                        <span class="text-danger">*</span>
                                    @endif
                                </label>

                                {{-- 🔴 ВАЖНО: relationship --}}
                                @if($row->type === 'relationship')
                                    @include('voyager::formfields.relationship', [
                                        'row' => $row,
                                        'dataType' => $dataType,
                                        'dataTypeContent' => $dataTypeContent,
                                    ])
                                @else
                                    {!! app('voyager')->formField($row, $dataType, $dataTypeContent) !!}
                                @endif

                                {{-- description / hint --}}
                                @if(isset($row->details->description))
                                    <small class="text-muted">
                                        {{ $row->details->description }}
                                    </small>
                                @endif

                                {{-- кастомные view --}}
                                @if (isset($row->details->view))
                                    @include($row->details->view)
                                @endif
                            </div>
                        @endforeach
                        {{-- REWARD OPTIONS PANEL --}}
                        <div
                            class="panel panel-bordered"
                            id="reward-options"
                            style="{{ old('has_options', $dataTypeContent->has_options ?? false) ? '' : 'display:none' }}"
                        >
                            <div class="panel-heading">
                                <h3 class="panel-title">Опции награды</h3>
                            </div>

                            <div class="panel-body">
                                <div id="options-list">
                                    @php
                                        $options = old(
                                            'options',
                                            $dataTypeContent->exists
                                                ? $dataTypeContent->options->pluck('name')->toArray()
                                                : []
                                        );
                                    @endphp

                                    @foreach($options as $option)
                                        <div class="option-row" style="margin-bottom:10px;">
                                            <input
                                                type="text"
                                                name="options[]"
                                                class="form-control"
                                                value="{{ $option }}"
                                                placeholder="Название опции"
                                            >
                                            <button
                                                type="button"
                                                class="btn btn-danger btn-sm remove-option"
                                                style="margin-top:5px"
                                            >
                                                Удалить
                                            </button>
                                        </div>
                                    @endforeach
                                </div>

                                <button type="button" class="btn btn-primary" id="add-option">
                                    Добавить опцию
                                </button>

                                <p class="text-muted" style="margin-top:10px;">
                                    Опции используются, если включён переключатель «Есть опции»
                                </p>
                            </div>
                        </div>

                    </div>

                    <div class="panel-footer">
                        <button type="submit" class="btn btn-success save">
                            {{ __('voyager::generic.save') }}
                        </button>
                    </div>

                </div>
            </form>

        </div>
    </div>
</div>
@stop

@section('javascript')
<script>
document.addEventListener('DOMContentLoaded', function () {

    const hasOptionsInput = document.querySelector('input[name="has_options"]');
    const optionsBlock = document.getElementById('reward-options');
    const optionsList = document.getElementById('options-list');
    const addButton = document.getElementById('add-option');

    if (hasOptionsInput) {
        hasOptionsInput.addEventListener('change', function () {
            optionsBlock.style.display = this.checked ? 'block' : 'none';
        });
    }

    addButton?.addEventListener('click', function () {
        optionsList.insertAdjacentHTML('beforeend', `
            <div class="option-row" style="margin-bottom:10px;">
                <input
                    type="text"
                    name="options[]"
                    class="form-control"
                    placeholder="Название опции"
                >
                <button
                    type="button"
                    class="btn btn-danger btn-sm remove-option"
                    style="margin-top:5px"
                >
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
});
</script>
@stop