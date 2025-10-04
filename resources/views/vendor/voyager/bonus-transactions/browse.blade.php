@extends('voyager::master')

@section('page_title', 'Бонусные транзакции')

@section('content')
    <div class="page-content browse container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title">Бонусные транзакции</h3>
                        <a href="{{ route('voyager.bonus-transactions.create', request()->only('user_id')) }}"
                           class="btn btn-success">
                            <i class="voyager-plus"></i> Добавить
                        </a>
                    </div>

                    <div class="card-body">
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
                                            <th>Создан</th>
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
                                                <td>{{ $transaction->created_at->format('d.m.Y') }}</td>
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
@stop
