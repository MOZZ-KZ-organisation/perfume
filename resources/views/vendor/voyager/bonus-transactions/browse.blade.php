@extends('voyager::master')

@section('page_title', 'Бонусные транзакции')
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
                        @if(session('message'))
                            <div class="alert alert-{{ session('alert-type', 'info') }}">
                                {{ session('message') }}
                            </div>
                        @endif

                        @if($dataTypeContent->isEmpty())
                            <div class="text-center text-muted py-4">
                                Нет бонусов для отображения.
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            @if (!request()->has('user_id'))
                                                <th>Пользователь</th>
                                            @endif
                                            {{-- <th>Тип</th> --}}
                                            <th>Сумма</th>
                                            <th>Причина</th>
                                            <th>Дата истечения</th>
                                            <th class="actions text-right">Действия</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($dataTypeContent as $transaction)
                                            <tr>
                                                @if (!request()->has('user_id'))
                                                    <td>{{ $transaction->user ? $transaction->user->name : '—' }}</td>
                                                @endif
                                                {{-- <td>{{ $transaction->type }}</td> --}}
                                                <td>{{ number_format($transaction->amount, 2, ',', ' ') }} ₸</td>
                                                <td>{{ $transaction->reason ?? '—' }}</td>
                                                <td>
                                                    @if($transaction->expire_at)
                                                        {{ $transaction->expire_at->format('d.m.Y') }}
                                                        @if($transaction->isExpired())
                                                            <span class="badge badge-danger">Истёк</span>
                                                        @endif
                                                    @else
                                                        —
                                                    @endif
                                                </td>
                                                <td class="no-sort no-click bread-actions text-right">
                                                    @foreach($actions as $action)
                                                        @if (!method_exists($action, 'massAction'))
                                                            @include('voyager::bread.partials.actions', [
                                                                'action' => $action,
                                                                'data' => $transaction,
                                                                'dataType' => $dataType,
                                                                'dataTypeContent' => $dataTypeContent
                                                            ])
                                                        @endif
                                                    @endforeach
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div class="d-flex justify-content-center mt-3">
                                @if($dataTypeContent instanceof \Illuminate\Pagination\AbstractPaginator)
                                    {{ $dataTypeContent->links() }}
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@stop
