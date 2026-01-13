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

    @can('delete', app($dataType->model_name))
        @if($usesSoftDeletes)
            <input type="checkbox" @if ($showSoftDeleted) checked @endif id="show_soft_deletes" data-toggle="toggle" data-on="{{ __('voyager::bread.soft_deletes_off') }}" data-off="{{ __('voyager::bread.soft_deletes_on') }}">
        @endif
    @endcan

    @foreach($actions as $action)
        @if (method_exists($action, 'massAction'))
            @include('voyager::bread.partials.actions', ['action' => $action, 'data' => null])
        @endif
    @endforeach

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
                    <div class="table-responsive">
                        <table id="dataTable" class="table table-hover">
                            <thead>
                                <tr>
                                    @if($showCheckboxColumn)
                                        <th class="dt-not-orderable"><input type="checkbox" class="select_all"></th>
                                    @endif
                                    @foreach($dataType->browseRows as $row)
                                        <th>{{ $row->getTranslatedAttribute('display_name') }}</th>
                                    @endforeach
                                    <th class="actions text-right dt-not-orderable">{{ __('voyager::generic.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($dataTypeContent as $data)
                                <tr>
                                    @if($showCheckboxColumn)
                                        <td><input type="checkbox" name="row_id" value="{{ $data->getKey() }}"></td>
                                    @endif
                                    @foreach($dataType->browseRows as $row)
                                        <td>
                                            @if($row->type == 'image')
                                                <img src="@if(!filter_var($data->{$row->field}, FILTER_VALIDATE_URL)){{ Voyager::image($data->{$row->field}) }}@else{{ $data->{$row->field} }}@endif" style="width:100px">
                                            @else
                                                {{ $data->{$row->field} }}
                                            @endif
                                        </td>
                                    @endforeach
                                    <td class="no-sort no-click bread-actions">
                                        @foreach($actions as $action)
                                            @if (!method_exists($action, 'massAction'))
                                                @include('voyager::bread.partials.actions', ['action' => $action])
                                            @endif
                                        @endforeach
                                        <button class="btn btn-success btn-move pull-right" data-id="{{ $data->id }}">
                                            <i class="voyager-move"></i> Переместить
                                        </button>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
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
        <label>Выберите товар, после которого вставить:</label>
        <select id="move_product_select" class="form-control">
            <option value="">-- Выберите продукт --</option>
        </select>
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

@section('css')
@if(!$dataType->server_side && config('dashboard.data_tables.responsive'))
<link rel="stylesheet" href="{{ voyager_asset('lib/css/responsive.dataTables.min.css') }}">
@endif
@stop

@section('javascript')
@if(!$dataType->server_side && config('dashboard.data_tables.responsive'))
<script src="{{ voyager_asset('lib/js/dataTables.responsive.min.js') }}"></script>
@endif
<script>
$(document).ready(function() {
    var moveProductId;

    // DataTable
    @if (!$dataType->server_side)
        $('#dataTable').DataTable({
            "order": {!! json_encode($orderColumn) !!},
            "columnDefs": [{ 'targets': 'dt-not-orderable', 'orderable': false }]
        });
    @endif

    // Перемещение товаров
    $('.btn-move').click(function() {
        moveProductId = $(this).data('id');
        $('#move_product_id').val(moveProductId);

        $('#move_product_select').html('<option value="">-- Выберите продукт --</option>');

        $.get('/admin/products/all', function(products) {
            products.forEach(function(p) {
                $('#move_product_select').append('<option value="'+p.id+'">'+p.name+'</option>');
            });
        });

        $('#moveModal').modal('show');
    });

    $('#move_first').click(function() {
        $.post('/admin/products/' + moveProductId + '/move', {
            _token: '{{ csrf_token() }}',
            position: 'first'
        }, function() { location.reload(); });
    });

    $('#move_after').click(function() {
        var afterId = $('#move_product_select').val();
        if(!afterId) { alert("Выберите товар"); return; }

        $.post('/admin/products/' + moveProductId + '/move', {
            _token: '{{ csrf_token() }}',
            position: 'after',
            after_product_id: afterId
        }, function() { location.reload(); });
    });
});
</script>
@stop