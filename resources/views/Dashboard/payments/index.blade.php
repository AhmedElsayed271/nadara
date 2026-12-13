@extends('layouts.admin')

@section('title', trans('admin.Payments'))

@section('content')
    <div class="content-header">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">{{ trans('admin.Payments') }}</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard.home') }}">{{ trans('admin.Home') }}</a> / {{ trans('admin.Payments') }}</li>
                </ol>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="card">
            <div class="card-header">
                <form method="GET" action="{{ route('dashboard.payments.index') }}" class="form-inline">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control mr-2 mb-2" placeholder="{{ trans('admin.Reference') }} / {{ trans('admin.Order number') }}">

                    <select name="provider" class="form-control mr-2 mb-2">
                        <option value="">{{ trans('admin.Provider') }}: {{ trans('admin.All') }}</option>
                        <option value="paymob" @selected(request('provider') === 'paymob')>Paymob</option>
                        <option value="cod" @selected(request('provider') === 'cod')>{{ trans('storefront.payment.gateways.cod') }}</option>
                    </select>

                    <select name="status" class="form-control mr-2 mb-2">
                        <option value="">{{ trans('admin.Status') }}: {{ trans('admin.All') }}</option>
                        @foreach (['pending', 'processing', 'requires_action', 'paid', 'failed', 'cancelled', 'refunded', 'partially_refunded'] as $value)
                            <option value="{{ $value }}" @selected(request('status') === $value)>{{ trans('storefront.payment_statuses.' . $value) }}</option>
                        @endforeach
                    </select>

                    <button type="submit" class="btn btn-primary mb-2"><i class="fas fa-search"></i> {{ trans('admin.search') }}</button>
                </form>
            </div>

            <div class="card-body">
                @if ($payments->count())
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>{{ trans('admin.Reference') }}</th>
                                    <th>{{ trans('admin.Order') }}</th>
                                    <th>{{ trans('admin.Provider') }}</th>
                                    <th>{{ trans('admin.Amount') }}</th>
                                    <th>{{ trans('admin.Status') }}</th>
                                    <th>{{ trans('admin.Date') }}</th>
                                    <th>{{ trans('admin.Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($payments as $payment)
                                    @php
                                        $badges = [
                                            'pending' => 'badge-warning',
                                            'processing' => 'badge-info',
                                            'requires_action' => 'badge-warning',
                                            'paid' => 'badge-success',
                                            'failed' => 'badge-danger',
                                            'cancelled' => 'badge-danger',
                                            'refunded' => 'badge-dark',
                                            'partially_refunded' => 'badge-dark',
                                        ];
                                    @endphp
                                    <tr>
                                        <td>{{ $payment->id }}</td>
                                        <td><a href="{{ route('dashboard.payments.show', $payment->id) }}">{{ $payment->reference }}</a></td>
                                        <td>
                                            @if ($payment->order)
                                                <a href="{{ route('dashboard.orders.show', $payment->order->id) }}">{{ $payment->order->number }}</a>
                                            @endif
                                        </td>
                                        <td>{{ trans('storefront.payment.gateways.' . $payment->provider) }}</td>
                                        <td>{{ number_format($payment->amount, 2) }} {{ $payment->currency }}</td>
                                        <td><span class="badge {{ $badges[$payment->status] ?? 'badge-secondary' }}">{{ $payment->statusLabel() }}</span></td>
                                        <td>{{ $payment->created_at ? $payment->created_at->format('Y-m-d H:i') : '' }}</td>
                                        <td>
                                            <a href="{{ route('dashboard.payments.show', $payment->id) }}" class="btn btn-sm btn-info" title="{{ trans('admin.Show') }}">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-center">
                        {{ $payments->links() }}
                    </div>
                @else
                    <div class="text-center py-5">
                        <i class="fas fa-credit-card" style="font-size: 54px; color: #b5bcc4;"></i>
                        <h4 class="mt-3 text-muted">{{ trans('admin.No payments found') }}</h4>
                    </div>
                @endif
            </div>
        </div>
    </section>
@endsection
