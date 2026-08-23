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
        {{-- ═══════════════════ FILTER BAR ═══════════════════ --}}
        @php
            $f = $orderFilters ?? [
                'date_from'        => '',
                'date_to'          => '',
                'status_paid'      => false,
                'status_pending'   => false,
                'delivery_pickup'  => false,
                'delivery_courier' => false,
            ];
        @endphp
        <div class="row" style="margin-bottom:10px;">
            <div class="col-md-12">
                <div class="panel panel-bordered" style="margin-bottom:0;">
                    <div class="panel-body" style="padding:12px 18px;">
                        <form method="get" id="order-filter-form" action="{{ route('voyager.'.$dataType->slug.'.index') }}">
                            @foreach(['key','s','filter','order_by','sort_order'] as $qp)
                                @if(request()->has($qp))
                                    <input type="hidden" name="{{ $qp }}" value="{{ request($qp) }}">
                                @endif
                            @endforeach
                            <div style="display:flex;flex-wrap:wrap;align-items:center;gap:16px;">
                                {{-- Date range --}}
                                <div style="display:flex;align-items:center;gap:8px;">
                                    <label style="margin:0;font-weight:600;color:#555;white-space:nowrap;">
                                        <i class="voyager-calendar" style="margin-right:3px;"></i> Период:
                                    </label>
                                    <input type="date" name="date_from" class="form-control input-sm" style="width:138px;"
                                           value="{{ $f['date_from'] }}" placeholder="От">
                                    <span style="color:#999;">—</span>
                                    <input type="date" name="date_to" class="form-control input-sm" style="width:138px;"
                                           value="{{ $f['date_to'] }}" placeholder="До">
                                </div>
                                <div style="width:1px;height:28px;background:#ddd;"></div>
                                {{-- Payment status --}}
                                <div style="display:flex;align-items:center;gap:10px;">
                                    <label style="margin:0;font-weight:600;color:#555;">Оплата:</label>
                                    <label class="of-filter-lbl" style="margin:0;">
                                        <input type="checkbox" name="status_paid" value="1"
                                               {{ $f['status_paid'] ? 'checked' : '' }} class="of-trigger">
                                        <span class="of-badge of-green">Оплачен</span>
                                    </label>
                                    <label class="of-filter-lbl" style="margin:0;">
                                        <input type="checkbox" name="status_pending" value="1"
                                               {{ $f['status_pending'] ? 'checked' : '' }} class="of-trigger">
                                        <span class="of-badge of-orange">Ожидает оплаты</span>
                                    </label>
                                </div>
                                <div style="width:1px;height:28px;background:#ddd;"></div>
                                {{-- Delivery type --}}
                                <div style="display:flex;align-items:center;gap:10px;">
                                    <label style="margin:0;font-weight:600;color:#555;">Доставка:</label>
                                    <label class="of-filter-lbl" style="margin:0;">
                                        <input type="checkbox" name="delivery_pickup" value="1"
                                               {{ $f['delivery_pickup'] ? 'checked' : '' }} class="of-trigger">
                                        <span class="of-badge of-blue">Самовывоз</span>
                                    </label>
                                    <label class="of-filter-lbl" style="margin:0;">
                                        <input type="checkbox" name="delivery_courier" value="1"
                                               {{ $f['delivery_courier'] ? 'checked' : '' }} class="of-trigger">
                                        <span class="of-badge of-purple">Курьер</span>
                                    </label>
                                </div>
                                <div style="flex:1;"></div>
                                {{-- Action buttons --}}
                                <div style="display:flex;gap:8px;">
                                    <button type="submit" class="btn btn-info btn-sm">
                                        <i class="voyager-search"></i> Применить
                                    </button>
                                    <a href="{{ route('voyager.'.$dataType->slug.'.index') }}" class="btn btn-default btn-sm">
                                        <i class="voyager-x"></i> Сбросить
                                    </a>
                                    <a href="{{ route('voyager.orders.export') }}" id="of-export-btn" class="btn btn-success btn-sm">
                                        <i class="voyager-download"></i> Экспорт Excel
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        {{-- ════════════════ END FILTER BAR ════════════════════ --}}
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
                                @if (Request::has('sort_order') && Request::has('order_by'))
                                    <input type="hidden" name="sort_order" value="{{ Request::get('sort_order') }}">
                                    <input type="hidden" name="order_by" value="{{ Request::get('order_by') }}">
                                @endif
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
                                                @if (isset($row->details->view_browse))
                                                    @include($row->details->view_browse, ['row' => $row, 'dataType' => $dataType, 'dataTypeContent' => $dataTypeContent, 'content' => $data->{$row->field}, 'view' => 'browse', 'options' => $row->details])
                                                @elseif (isset($row->details->view))
                                                    @include($row->details->view, ['row' => $row, 'dataType' => $dataType, 'dataTypeContent' => $dataTypeContent, 'content' => $data->{$row->field}, 'action' => 'browse', 'view' => 'browse', 'options' => $row->details])
                                                @elseif($row->type == 'image')
                                                    <img src="@if( !filter_var($data->{$row->field}, FILTER_VALIDATE_URL)){{ Voyager::image( $data->{$row->field} ) }}@else{{ $data->{$row->field} }}@endif" style="width:100px">
                                                @elseif($row->type == 'relationship')
                                                    @include('voyager::formfields.relationship', ['view' => 'browse','options' => $row->details])
                                                @elseif($row->type == 'select_multiple')
                                                    @if(property_exists($row->details, 'relationship'))

                                                        @foreach($data->{$row->field} as $item)
                                                            {{ $item->{$row->field} }}
                                                        @endforeach

                                                    @elseif(property_exists($row->details, 'options'))
                                                        @if (!empty(json_decode($data->{$row->field})))
                                                            @foreach(json_decode($data->{$row->field}) as $item)
                                                                @if (@$row->details->options->{$item})
                                                                    {{ $row->details->options->{$item} . (!$loop->last ? ', ' : '') }}
                                                                @endif
                                                            @endforeach
                                                        @else
                                                            {{ __('voyager::generic.none') }}
                                                        @endif
                                                    @endif

                                                    @elseif($row->type == 'multiple_checkbox' && property_exists($row->details, 'options'))
                                                        @if (@count(json_decode($data->{$row->field}, true)) > 0)
                                                            @foreach(json_decode($data->{$row->field}) as $item)
                                                                @if (@$row->details->options->{$item})
                                                                    {{ $row->details->options->{$item} . (!$loop->last ? ', ' : '') }}
                                                                @endif
                                                            @endforeach
                                                        @else
                                                            {{ __('voyager::generic.none') }}
                                                        @endif

                                                @elseif(($row->type == 'select_dropdown' || $row->type == 'radio_btn') && property_exists($row->details, 'options'))

                                                    {!! $row->details->options->{$data->{$row->field}} ?? '' !!}

                                                @elseif($row->type == 'date' || $row->type == 'timestamp')
                                                    @if ( property_exists($row->details, 'format') && !is_null($data->{$row->field}) )
                                                        {{ \Carbon\Carbon::parse($data->{$row->field})->format('Y-m-d H:i:s') }}
                                                    @else
                                                        {{ $data->{$row->field} }}
                                                    @endif
                                                @elseif($row->type == 'checkbox')
                                                    @if(property_exists($row->details, 'on') && property_exists($row->details, 'off'))
                                                        @if($data->{$row->field})
                                                            <span class="label label-info">{{ $row->details->on }}</span>
                                                        @else
                                                            <span class="label label-primary">{{ $row->details->off }}</span>
                                                        @endif
                                                    @else
                                                    {{ $data->{$row->field} }}
                                                    @endif
                                                @elseif($row->type == 'color')
                                                    <span class="badge badge-lg" style="background-color: {{ $data->{$row->field} }}">{{ $data->{$row->field} }}</span>
                                                @elseif($row->type == 'text')
                                                    @include('voyager::multilingual.input-hidden-bread-browse')
                                                    <div>{{ mb_strlen( $data->{$row->field} ) > 200 ? mb_substr($data->{$row->field}, 0, 200) . ' ...' : $data->{$row->field} }}</div>
                                                @elseif($row->type == 'text_area')
                                                    @include('voyager::multilingual.input-hidden-bread-browse')
                                                    <div>{{ mb_strlen( $data->{$row->field} ) > 200 ? mb_substr($data->{$row->field}, 0, 200) . ' ...' : $data->{$row->field} }}</div>
                                                @elseif($row->type == 'file' && !empty($data->{$row->field}) )
                                                    @include('voyager::multilingual.input-hidden-bread-browse')
                                                    @if(json_decode($data->{$row->field}) !== null)
                                                        @foreach(json_decode($data->{$row->field}) as $file)
                                                            <a href="{{ Storage::disk(config('voyager.storage.disk'))->url($file->download_link) ?: '' }}" target="_blank">
                                                                {{ $file->original_name ?: '' }}
                                                            </a>
                                                            <br/>
                                                        @endforeach
                                                    @else
                                                        <a href="{{ Storage::disk(config('voyager.storage.disk'))->url($data->{$row->field}) }}" target="_blank">
                                                            {{ __('voyager::generic.download') }}
                                                        </a>
                                                    @endif
                                                @elseif($row->type == 'rich_text_box')
                                                    @include('voyager::multilingual.input-hidden-bread-browse')
                                                    <div>{{ mb_strlen( strip_tags($data->{$row->field}, '<b><i><u>') ) > 200 ? mb_substr(strip_tags($data->{$row->field}, '<b><i><u>'), 0, 200) . ' ...' : strip_tags($data->{$row->field}, '<b><i><u>') }}</div>
                                                @elseif($row->type == 'coordinates')
                                                    @include('voyager::partials.coordinates-static-image')
                                                @elseif($row->type == 'multiple_images')
                                                    @php $images = json_decode($data->{$row->field}); @endphp
                                                    @if($images)
                                                        @php $images = array_slice($images, 0, 3); @endphp
                                                        @foreach($images as $image)
                                                            <img src="@if( !filter_var($image, FILTER_VALIDATE_URL)){{ Voyager::image( $image ) }}@else{{ $image }}@endif" style="width:50px">
                                                        @endforeach
                                                    @endif
                                                @elseif($row->type == 'media_picker')
                                                    @php
                                                        if (is_array($data->{$row->field})) {
                                                            $files = $data->{$row->field};
                                                        } else {
                                                            $files = json_decode($data->{$row->field});
                                                        }
                                                    @endphp
                                                    @if ($files)
                                                        @if (property_exists($row->details, 'show_as_images') && $row->details->show_as_images)
                                                            @foreach (array_slice($files, 0, 3) as $file)
                                                            <img src="@if( !filter_var($file, FILTER_VALIDATE_URL)){{ Voyager::image( $file ) }}@else{{ $file }}@endif" style="width:50px">
                                                            @endforeach
                                                        @else
                                                            <ul>
                                                            @foreach (array_slice($files, 0, 3) as $file)
                                                                <li>{{ $file }}</li>
                                                            @endforeach
                                                            </ul>
                                                        @endif
                                                        @if (count($files) > 3)
                                                            {{ __('voyager::media.files_more', ['count' => (count($files) - 3)]) }}
                                                        @endif
                                                    @elseif (is_array($files) && count($files) == 0)
                                                        {{ trans_choice('voyager::media.files', 0) }}
                                                    @elseif ($data->{$row->field} != '')
                                                        @if (property_exists($row->details, 'show_as_images') && $row->details->show_as_images)
                                                            <img src="@if( !filter_var($data->{$row->field}, FILTER_VALIDATE_URL)){{ Voyager::image( $data->{$row->field} ) }}@else{{ $data->{$row->field} }}@endif" style="width:50px">
                                                        @else
                                                            {{ $data->{$row->field} }}
                                                        @endif
                                                    @else
                                                        {{ trans_choice('voyager::media.files', 0) }}
                                                    @endif
                                                @else
                                                    @include('voyager::multilingual.input-hidden-bread-browse')
                                                    <span>{{ $data->{$row->field} }}</span>
                                                @endif
                                            </td>
                                        @endforeach
                                        <td class="no-sort no-click bread-actions">
                                            <button
                                                class="btn btn-primary btn-sm pull-right"
                                                data-toggle="modal"
                                                data-target="#productsModal-{{ $data->id }}">
                                                Товары
                                            </button>
                                            @if ($data->status === 'paid' && $data->delivery_type === 'courier')
                                                <button
                                                    class="btn btn-danger btn-sm pull-right"
                                                    style="margin-right:6px"
                                                    data-toggle="modal"
                                                    data-target="#cancelModal-{{ $data->id }}">
                                                    Отменить заказ
                                                </button>
                                            @endif
                                            @foreach($actions as $action)
                                                @if (!method_exists($action, 'massAction'))
                                                    @include('voyager::bread.partials.actions', ['action' => $action])
                                                @endif
                                            @endforeach
                                        </td>
                                    </tr>
                                    @if ($data->status === 'paid' && $data->delivery_type === 'courier')
                                    <div class="modal modal-danger fade" tabindex="-1" id="cancelModal-{{ $data->id }}" role="dialog">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                                                    <h4 class="modal-title">Отменить заказ #{{ $data->id }}?</h4>
                                                </div>
                                                <div class="modal-body">
                                                    <p>Будет выполнено:</p>
                                                    <ul>
                                                        @if ($data->bonus_used > 0)
                                                            <li>Возврат списанных бонусов: <strong>{{ number_format($data->bonus_used, 0, '.', ' ') }} ₸</strong></li>
                                                        @endif
                                                        @if ($data->cashback_earned > 0)
                                                            <li>Отмена начисленного кэшбэка: <strong>{{ number_format($data->cashback_earned, 0, '.', ' ') }} ₸</strong></li>
                                                        @endif
                                                        <li>Удаление неиспользованных жетонов за этот заказ</li>
                                                    </ul>
                                                </div>
                                                <div class="modal-footer">
                                                    <form action="{{ route('voyager.orders.cancel', $data->id) }}" method="POST">
                                                        @csrf
                                                        <button type="button" class="btn btn-default" data-dismiss="modal">Отмена</button>
                                                        <button type="submit" class="btn btn-danger">Подтвердить отмену</button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    @endif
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
                                    's'                => $search->value,
                                    'filter'           => $search->filter,
                                    'key'              => $search->key,
                                    'order_by'         => $orderBy,
                                    'sort_order'       => $sortOrder,
                                    'showSoftDeleted'  => $showSoftDeleted,
                                    'date_from'        => request('date_from'),
                                    'date_to'          => request('date_to'),
                                    'status_paid'      => request('status_paid'),
                                    'status_pending'   => request('status_pending'),
                                    'delivery_pickup'  => request('delivery_pickup'),
                                    'delivery_courier' => request('delivery_courier'),
                                ])->links() }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Single delete modal --}}
    <div class="modal modal-danger fade" tabindex="-1" id="delete_modal" role="dialog">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('voyager::generic.close') }}"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title"><i class="voyager-trash"></i> {{ __('voyager::generic.delete_question') }} {{ strtolower($dataType->getTranslatedAttribute('display_name_singular')) }}?</h4>
                </div>
                <div class="modal-footer">
                    <form action="#" id="delete_form" method="POST">
                        {{ method_field('DELETE') }}
                        {{ csrf_field() }}
                        <input type="submit" class="btn btn-danger pull-right delete-confirm" value="{{ __('voyager::generic.delete_confirm') }}">
                    </form>
                    <button type="button" class="btn btn-default pull-right" data-dismiss="modal">{{ __('voyager::generic.cancel') }}</button>
                </div>
            </div><!-- /.modal-content -->
        </div><!-- /.modal-dialog -->
    </div><!-- /.modal -->
    @foreach($dataTypeContent as $order)
        <div class="modal fade" id="productsModal-{{ $order->id }}" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">

                    <div class="modal-header">
                        <h4>Заказ #{{ $order->id }}</h4>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>

                    <div class="modal-body">

                        <table class="table table-bordered">
                            <thead>
                            <tr>
                                <th>Товар</th>
                                <th>Кол-во</th>
                                <th>Цена (без скидки)</th>
                                <th>Скидка %</th>
                                <th>Цена со скидкой</th>
                                <th>Сумма</th>
                            </tr>
                            </thead>

                            <tbody>
                            @foreach($order->products as $item)
                                <tr>
                                    <td>
                                        {{ $item->product->name ?? $item->product_name ?? 'Товар' }}
                                    </td>
                                    <td>{{ $item->quantity }}</td>
                                    <td>{{ number_format($item->original_price, 0, '.', ' ') }}</td>
                                    <td>{{ $item->discount_percent }}%</td>
                                    <td>{{ number_format($item->price, 0, '.', ' ') }}</td>
                                    <td>{{ number_format($item->price * $item->quantity, 0, '.', ' ') }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>

                        <hr>

                        @php
                            $discount = $order->total - ($order->paid_money + $order->bonus_used);
                        @endphp

                        <div>
                            <p>Сумма: {{ number_format($order->total, 0, '.', ' ') }}</p>
                            <p>Бонусы примененные: {{ number_format($order->bonus_used, 0, '.', ' ') }}</p>
                            <p>Доставка: {{ number_format($order->delivery_price, 0, '.', ' ') }}</p>
                            <hr>
                            @if($order->status != 'paid')
                                <p>
                                    <b style="color:red">
                                        Оплата не завершена
                                    </b>
                                </p>
                            @else
                                <p>
                                    <b>
                                        Оплачено (включая доставку):
                                        {{ number_format($order->paid_money + $order->delivery_price, 0, '.', ' ') }}
                                    </b>
                                </p>
                            @endif
                            <p>Кэшбэк: {{ number_format($order->cashback_earned, 0, '.', ' ') }}</p>
                        </div>

                    </div>

                    <div class="modal-footer">
                        <button class="btn btn-default" data-dismiss="modal">
                            Закрыть
                        </button>
                    </div>

                </div>
            </div>
        </div>
    @endforeach
@stop

@section('css')
@if(!$dataType->server_side && config('dashboard.data_tables.responsive'))
    <link rel="stylesheet" href="{{ voyager_asset('lib/css/responsive.dataTables.min.css') }}">
@endif
<style>
    .of-filter-lbl { cursor:pointer; user-select:none; }
    .of-filter-lbl input[type="checkbox"] { display:none; }
    .of-badge { display:inline-block; padding:3px 10px; border-radius:12px; font-size:12px; font-weight:600; border:2px solid transparent; transition:all .15s; opacity:.5; }
    .of-filter-lbl input:checked + .of-badge { opacity:1; }
    .of-green  { background:#e8f5e9; border-color:#4caf50; color:#2e7d32; }
    .of-filter-lbl input:checked + .of-green  { background:#4caf50; color:#fff; }
    .of-orange { background:#fff3e0; border-color:#ff9800; color:#e65100; }
    .of-filter-lbl input:checked + .of-orange { background:#ff9800; color:#fff; }
    .of-blue   { background:#e3f2fd; border-color:#2196f3; color:#1565c0; }
    .of-filter-lbl input:checked + .of-blue   { background:#2196f3; color:#fff; }
    .of-purple { background:#f3e5f5; border-color:#9c27b0; color:#6a1b9a; }
    .of-filter-lbl input:checked + .of-purple { background:#9c27b0; color:#fff; }
</style>
@stop

@section('javascript')
    <!-- DataTables -->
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

        // Auto-submit when a filter checkbox is toggled
        $('.of-trigger').on('change', function () {
            $('#order-filter-form').submit();
        });

        // Keep the Export button URL in sync with active filters
        function syncExportUrl() {
            var params = $('#order-filter-form').serialize();
            $('#of-export-btn').attr('href', "{{ route('voyager.orders.export') }}" + '?' + params);
        }
        syncExportUrl();
        $('#order-filter-form input').on('change input', syncExportUrl);
    </script>
@stop