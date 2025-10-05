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
                    @if ($isServerSide)
                        <form method="get" class="form-search mb-3">
                            <div id="search-input" class="d-flex flex-wrap gap-2">
                                <select id="search_key" name="key" class="form-control w-auto">
                                    @foreach($searchNames as $key => $name)
                                        <option value="{{ $key }}" @if($search->key == $key || (empty($search->key) && $key == $defaultSearchKey)) selected @endif>
                                            {{ $name }}
                                        </option>
                                    @endforeach
                                </select>

                                <select id="filter" name="filter" class="form-control w-auto">
                                    <option value="contains" @if($search->filter == "contains") selected @endif>{{ __('voyager::generic.contains') }}</option>
                                    <option value="equals" @if($search->filter == "equals") selected @endif>=</option>
                                </select>

                                <div class="input-group w-auto">
                                    <input type="text" class="form-control" placeholder="{{ __('voyager::generic.search') }}" name="s" value="{{ $search->value }}">
                                    <span class="input-group-btn">
                                        <button class="btn btn-info" type="submit">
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
                                        <th><input type="checkbox" class="select_all"></th>
                                    @endif
                                    @foreach($dataType->browseRows as $row)
                                        @continue($row->field === 'type') 
                                        @if ($row->field === 'user_id' && request()->has('user_id'))
                                            @continue 
                                        @endif
                                        <th>
                                            @if($row->field === 'user_id')
                                                Пользователь
                                            @else
                                                {{ $row->getTranslatedAttribute('display_name') }}
                                            @endif
                                        </th>
                                    @endforeach

                                    <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                </tr>
                            </thead>

                            <tbody>
                                @forelse($dataTypeContent as $data)
                                    <tr>
                                        @if($showCheckboxColumn)
                                            <td>
                                                <input type="checkbox" name="row_id" value="{{ $data->getKey() }}">
                                            </td>
                                        @endif

                                        @foreach($dataType->browseRows as $row)
                                            @continue($row->field === 'type')
                                            @if ($row->field === 'user_id' && request()->has('user_id'))
                                                @continue 
                                            @endif
                                            <td>
                                                @if ($row->field === 'user_id')
                                                    {{ $data->user?->name ?? '—' }}
                                                @elseif (Str::endsWith($row->field, '_at') && !empty($data->{$row->field}))
                                                    {{ \Carbon\Carbon::parse($data->{$row->field})->format('Y-m-d') }}
                                                @else
                                                    {{ $data->{$row->field} }}
                                                @endif
                                            </td>
                                        @endforeach

                                        <td class="no-sort no-click bread-actions text-right">
                                            @foreach($actions as $action)
                                                @if (!method_exists($action, 'massAction'))
                                                    @include('voyager::bread.partials.actions', ['action' => $action])
                                                @endif
                                            @endforeach
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="100%" class="text-center text-muted py-4">
                                            Нет бонусных транзакций
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($isServerSide)
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <div class="small text-muted">
                                {{ trans_choice('voyager::generic.showing_entries', $dataTypeContent->total(), [
                                    'from' => $dataTypeContent->firstItem(),
                                    'to' => $dataTypeContent->lastItem(),
                                    'all' => $dataTypeContent->total()
                                ]) }}
                            </div>
                            <div>
                                {{ $dataTypeContent->appends(request()->except('page'))->links() }}
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@stop

@section('javascript')
    @if(!$dataType->server_side && config('dashboard.data_tables.responsive'))
        <script src="{{ voyager_asset('lib/js/dataTables.responsive.min.js') }}"></script>
    @endif
    <script>
        $(document).ready(function () {
            @if (!$dataType->server_side)
                var table = $('#dataTable').DataTable({!! json_encode(
                    array_merge([
                        "order" => $orderColumn,
                        "language" => __('voyager::datatable'),
                        "columnDefs" => [
                            ['targets' => 'dt-not-orderable', 'searchable' =>  false, 'orderable' => false],
                        ],
                    ],
                    config('voyager.dashboard.data_tables', []))
                , true) !!});
            @else
                $('#search-input select').select2({
                    minimumResultsForSearch: Infinity
                });
            @endif

            @if ($isModelTranslatable)
                $('.side-body').multilingual();
                //Reinitialise the multilingual features when they change tab
                $('#dataTable').on('draw.dt', function(){
                    $('.side-body').data('multilingual').init();
                })
            @endif
            $('.select_all').on('click', function(e) {
                $('input[name="row_id"]').prop('checked', $(this).prop('checked')).trigger('change');
            });
        });


        var deleteFormAction;
        $('td').on('click', '.delete', function (e) {
            $('#delete_form')[0].action = '{{ route('voyager.'.$dataType->slug.'.destroy', '__id') }}'.replace('__id', $(this).data('id'));
            $('#delete_modal').modal('show');
        });

        @if($usesSoftDeletes)
            @php
                $params = [
                    's' => $search->value,
                    'filter' => $search->filter,
                    'key' => $search->key,
                    'order_by' => $orderBy,
                    'sort_order' => $sortOrder,
                ];
            @endphp
            $(function() {
                $('#show_soft_deletes').change(function() {
                    if ($(this).prop('checked')) {
                        $('#dataTable').before('<a id="redir" href="{{ (route('voyager.'.$dataType->slug.'.index', array_merge($params, ['showSoftDeleted' => 1]), true)) }}"></a>');
                    }else{
                        $('#dataTable').before('<a id="redir" href="{{ (route('voyager.'.$dataType->slug.'.index', array_merge($params, ['showSoftDeleted' => 0]), true)) }}"></a>');
                    }

                    $('#redir')[0].click();
                })
            })
        @endif
        $('input[name="row_id"]').on('change', function () {
            var ids = [];
            $('input[name="row_id"]').each(function() {
                if ($(this).is(':checked')) {
                    ids.push($(this).val());
                }
            });
            $('.selected_ids').val(ids);
        });
        $('#confirm_delete').on('click', function () {
            $('#delete_form').submit();
        });
    </script>
    <!-- Delete Modal -->
    <div class="modal fade modal-danger" id="delete_modal" tabindex="-1" role="dialog">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                    <h4 class="modal-title"><i class="voyager-trash"></i> Удаление записи</h4>
                </div>
                <div class="modal-body">
                    <p class="confirm_delete_name">Вы уверены, что хотите удалить эту запись?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Отмена</button>
                    <button type="button" class="btn btn-danger" id="confirm_delete">Да, удалить</button>
                </div>
            </div>
        </div>
    </div>
    <form action="" id="delete_form" method="POST" style="display:none">
        {{ csrf_field() }}
        {{ method_field('DELETE') }}
    </form>
@stop