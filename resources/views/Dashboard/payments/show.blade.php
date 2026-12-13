@extends('layouts.admin')

@section('title', trans('admin.Payment') . ' ' . $payment->reference)

@section('content')
    <div class="content-header">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">{{ trans('admin.Payment') }} <small class="text-muted">{{ $payment->reference }}</small></h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard.home') }}">{{ trans('admin.Home') }}</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('dashboard.payments.index') }}">{{ trans('admin.Payments') }}</a></li>
                    <li class="breadcrumb-item active">{{ $payment->reference }}</li>
                </ol>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">{{ trans('admin.Transactions') }}</h3>
                    </div>
                    <div class="card-body">
                        @if ($payment->transactions->count())
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped mb-0">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>{{ trans('admin.Type') }}</th>
                                            <th>{{ trans('admin.Status') }}</th>
                                            <th>{{ trans('admin.Reference') }}</th>
                                            <th>{{ trans('admin.Date') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($payment->transactions as $transaction)
                                            <tr>
                                                <td>{{ $transaction->id }}</td>
                                                <td>{{ $transaction->type }}</td>
                                                <td>{{ $transaction->status }}</td>
                                                <td>{{ $transaction->provider_reference }}</td>
                                                <td>{{ $transaction->created_at ? $transaction->created_at->format('Y-m-d H:i') : '' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="text-muted mb-0">—</p>
                        @endif
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h3 class="card-title">{{ trans('admin.Refunds') }}</h3></div>
                    <div class="card-body">
                        @if ($payment->refunds->count())
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped mb-0">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>{{ trans('admin.Amount') }}</th>
                                            <th>{{ trans('admin.Status') }}</th>
                                            <th>{{ trans('admin.Reason') }}</th>
                                            <th>{{ trans('admin.Requested by') }}</th>
                                            <th>{{ trans('admin.Date') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($payment->refunds as $refund)
                                            <tr>
                                                <td>{{ $refund->id }}</td>
                                                <td>{{ number_format($refund->amount, 2) }} {{ $refund->currency }}</td>
                                                <td><span class="badge {{ $refund->status === 'processed' ? 'badge-success' : 'badge-danger' }}">{{ $refund->status }}</span></td>
                                                <td>{{ $refund->reason }}</td>
                                                <td>{{ $refund->requester ? $refund->requester->name : '' }}</td>
                                                <td>{{ $refund->created_at ? $refund->created_at->format('Y-m-d H:i') : '' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="text-muted mb-0">—</p>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header"><h3 class="card-title">{{ trans('admin.Payment') }}</h3></div>
                    <div class="card-body">
                        <dl class="row mb-0">
                            <dt class="col-sm-5">{{ trans('admin.Reference') }}</dt>
                            <dd class="col-sm-7">{{ $payment->reference }}</dd>

                            <dt class="col-sm-5">{{ trans('admin.Provider') }}</dt>
                            <dd class="col-sm-7">{{ trans('storefront.payment.gateways.' . $payment->provider) }}</dd>

                            <dt class="col-sm-5">{{ trans('admin.Status') }}</dt>
                            <dd class="col-sm-7"><span class="badge {{ $payment->status === 'paid' ? 'badge-success' : 'badge-warning' }}">{{ $payment->statusLabel() }}</span></dd>

                            <dt class="col-sm-5">{{ trans('admin.Amount') }}</dt>
                            <dd class="col-sm-7">{{ number_format($payment->amount, 2) }} {{ $payment->currency }}</dd>

                            <dt class="col-sm-5">{{ trans('admin.Refunded') }}</dt>
                            <dd class="col-sm-7">{{ number_format($payment->refundedTotal(), 2) }} {{ $payment->currency }}</dd>

                            @if ($payment->provider_transaction_id)
                                <dt class="col-sm-5">{{ trans('admin.Provider') }} ID</dt>
                                <dd class="col-sm-7">{{ $payment->provider_transaction_id }}</dd>
                            @endif

                            @if ($payment->paid_at)
                                <dt class="col-sm-5">{{ trans('admin.Date') }}</dt>
                                <dd class="col-sm-7">{{ $payment->paid_at->format('Y-m-d H:i') }}</dd>
                            @endif

                            @if ($payment->order)
                                <dt class="col-sm-5">{{ trans('admin.Order') }}</dt>
                                <dd class="col-sm-7"><a href="{{ route('dashboard.orders.show', $payment->order->id) }}">{{ $payment->order->number }}</a></dd>
                            @endif
                        </dl>

                        @if ($payment->provider !== 'cod')
                            <form method="POST" action="{{ route('dashboard.payments.sync', $payment->id) }}" class="mt-3">
                                @csrf
                                <button type="submit" class="btn btn-info btn-block">
                                    <i class="fas fa-sync"></i> {{ trans('admin.Sync status') }}
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                @if (auth('user')->user()->has_permission('create-refunds')
                    && in_array($payment->status, ['paid', 'partially_refunded'], true)
                    && $payment->provider !== 'cod')
                    <div class="card card-danger">
                        <div class="card-header"><h3 class="card-title">{{ trans('admin.Create refund') }}</h3></div>
                        <form method="POST" action="{{ route('dashboard.payments.refund', $payment->id) }}">
                            @csrf
                            <div class="card-body">
                                <div class="form-group">
                                    <label>{{ trans('admin.Refund amount') }}</label>
                                    <input type="number" name="amount" step="0.01" min="0.01"
                                           max="{{ $payment->amount - $payment->refundedTotal() }}"
                                           class="form-control" required value="{{ old('amount') }}">
                                    @error('amount') <span class="text-danger">{{ $message }}</span> @enderror
                                </div>
                                <div class="form-group mb-0">
                                    <label>{{ trans('admin.Reason') }}</label>
                                    <textarea name="reason" class="form-control" rows="2">{{ old('reason') }}</textarea>
                                </div>
                            </div>
                            <div class="card-footer">
                                <button type="submit" class="btn btn-danger btn-block">{{ trans('admin.Create refund') }}</button>
                            </div>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </section>
@endsection
