@extends('voyager::master')

@section('page_title', __('voyager::generic.viewing').' '.$dataType->getTranslatedAttribute('display_name_plural'))

@section('page_header')
<div class="container-fluid">
    <h1 class="page-title">
        <i class="{{ $dataType->icon }}"></i> {{ $dataType->getTranslatedAttribute('display_name_plural') }}
    </h1>
    @can('add', app($dataType->model_name))
        <a href="{{ route('voyager.'.$dataType->slug.'.create') }}" class="btn btn-success btn-add-new">
            <i class="voyager-plus"></i> <span>{{ __('voyager::generic.add_new') }}</span>
        </a>
    @endcan
    @can('delete', app($dataType->model_name))
        @include('voyager::partials.bulk-delete')
    @endcan
    @can('edit', app($dataType->model_name))
        @if(!empty($dataType->order_column) && !empty($dataType->order_display_column))
            <a href="{{ route('voyager.'.$dataType->slug.'.order') }}" class="btn btn-primary btn-add-new">
                <i class="voyager-list"></i> <span>{{ __('voyager::bread.order') }}</span>
            </a>
        @endif
    @endcan
    @include('voyager::multilingual.language-selector')
</div>
@stop

@section('content')
<div class="page-content browse container-fluid">
    @include('voyager::alerts')
    <div class="row">
        <div class="col-md-12">
            <div class="panel panel-bordered">
                <div class="panel-body">
                    @if ($isServerSide)
                        <form method="get" class="form-search">
                            <div id="search-input">
                                <div class="col-2">
                                    <select id="search_key" name="key">
                                        @foreach($searchNames as $key => $name)
                                            <option value="{{ $key }}" @if($search->key == $key || (empty($search->key) && $key == $defaultSearchKey)) selected @endif>{{ $name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-2">
                                    <select id="filter" name="filter">
                                        <option value="contains" @if($search->filter == "contains") selected @endif>{{ __('voyager::generic.contains') }}</option>
                                        <option value="equals" @if($search->filter == "equals") selected @endif>=</option>
                                    </select>
                                </div>
                                <div class="input-group col-md-12">
                                    <input type="text" class="form-control" placeholder="{{ __('voyager::generic.search') }}" name="s" value="{{ $search->value }}">
                                    <span class="input-group-btn">
                                        <button class="btn btn-info btn-lg" type="submit">
                                            <i class="voyager-search"></i>
                                        </button>
                                    </span>
                                </div>
                            </div>
                        </form>
                    @endif

                    <div class="table-responsive">
                        <table id="dataTable" class="table table-hover">
                            <thead>
                                <tr>
                                    @if($showCheckboxColumn)
                                        <th class="dt-not-orderable">
                                            <input type="checkbox" class="select_all">
                                        </th>
                                    @endif
                                    @foreach($dataType->browseRows as $row)
                                    <th>
                                        @if ($isServerSide && in_array($row->field, $sortableColumns))
                                            <a href="{{ $row->sortByUrl($orderBy, $sortOrder) }}">
                                        @endif
                                        {{ $row->getTranslatedAttribute('display_name') }}
                                        @if ($isServerSide)
                                            @if ($row->isCurrentSortField($orderBy))
                                                @if ($sortOrder == 'asc')
                                                    <i class="voyager-angle-up pull-right"></i>
                                                @else
                                                    <i class="voyager-angle-down pull-right"></i>
                                                @endif
                                            @endif
                                            </a>
                                        @endif
                                    </th>
                                    @endforeach
                                    <th class="actions text-right dt-not-orderable">{{ __('voyager::generic.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($dataTypeContent as $data)
                                <tr>
                                    @if($showCheckboxColumn)
                                        <td>
                                            <input type="checkbox" name="row_id" id="checkbox_{{ $data->getKey() }}" value="{{ $data->getKey() }}">
                                        </td>
                                    @endif

                                    @foreach($dataType->browseRows as $row)
                                        @php
                                        if ($data->{$row->field.'_browse'}) {
                                            $data->{$row->field} = $data->{$row->field.'_browse'};
                                        }
                                        @endphp
                                        <td>
                                            {{-- Здесь все стандартные проверки типа image, text, file --}}
                                            @if($row->type == 'image')
                                                <img src="@if( !filter_var($data->{$row->field}, FILTER_VALIDATE_URL)){{ Voyager::image($data->{$row->field}) }}@else{{ $data->{$row->field} }}@endif" style="width:100px">
                                            @else
                                                {{ $data->{$row->field} }}
                                            @endif
                                        </td>
                                    @endforeach

                                    {{-- Actions --}}
                                    <td class="no-sort no-click bread-actions">
                                        @foreach($actions as $action)
                                            @if (!method_exists($action, 'massAction'))
                                                @include('voyager::bread.partials.actions', ['action' => $action])
                                            @endif
                                        @endforeach

                                        {{-- Новая кнопка Переместить --}}
                                        <button class="btn btn-warning btn-move" data-id="{{ $data->id }}">
                                            <i class="voyager-move"></i> Переместить
                                        </button>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($isServerSide)
                        <div class="pull-left">
                            <div role="status" class="show-res" aria-live="polite">{{ trans_choice(
                                'voyager::generic.showing_entries', $dataTypeContent->total(), [
                                    'from' => $dataTypeContent->firstItem(),
                                    'to' => $dataTypeContent->lastItem(),
                                    'all' => $dataTypeContent->total()
                                ]) }}</div>
                        </div>
                        <div class="pull-right">
                            {{ $dataTypeContent->appends([
                                's' => $search->value,
                                'filter' => $search->filter,
                                'key' => $search->key,
                                'order_by' => $orderBy,
                                'sort_order' => $sortOrder,
                            ])->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Модалка перемещения --}}
<div class="modal fade" id="moveModal" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-sm" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Переместить товар</h5>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>
      <div class="modal-body">
        <label>Найти товар, после которого вставить:</label>
        <input type="text" id="move_search" class="form-control" placeholder="Введите имя товара">
        <input type="hidden" id="move_product_id">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-primary" id="move_first">Сделать первым</button>
        <button type="button" class="btn btn-success" id="move_after">Поставить после выбранного</button>
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Отмена</button>
      </div>
    </div>
  </div>
</div>

@stop

@section('javascript')
<script>
$(document).ready(function () {
    var moveProductId;

    $('.btn-move').click(function() {
        moveProductId = $(this).data('id');
        $('#move_product_id').val(moveProductId);
        $('#moveModal').modal('show');
    });

    $('#move_first').click(function() {
        $.post('/admin/products/' + moveProductId + '/move', {
            _token: '{{ csrf_token() }}',
            position: 'first'
        }, function() {
            location.reload();
        });
    });

    $('#move_after').click(function() {
        var afterId = prompt("ID товара, после которого поставить:"); 
        $.post('/admin/products/' + moveProductId + '/move', {
            _token: '{{ csrf_token() }}',
            position: 'after',
            after_product_id: afterId
        }, function() {
            location.reload();
        });
    });
});
</script>
@stop