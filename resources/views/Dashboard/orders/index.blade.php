@extends('layouts.admin')

@section('title', trans('admin.Orders'))

@section('content')
    <div class="content-header">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">{{ trans('admin.Orders') }}</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard.home') }}">{{ trans('admin.Home') }}</a> / {{ trans('admin.Orders') }}</li>
                </ol>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="card">
            <div class="card-header">
                <form method="GET" action="{{ route('dashboard.orders.index') }}" class="form-inline">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control mr-2 mb-2" placeholder="{{ trans('admin.Order number') }} / {{ trans('admin.Customer') }}">

                    <select name="status" class="form-control mr-2 mb-2">
                        <option value="">{{ trans('admin.Status') }}: {{ trans('admin.All') }}</option>
                        @foreach (\App\Models\Order::statuses() as $value => $label)
                            <option value="{{ $value }}" @selected(request('status') === $value)>{{ trans('storefront.order_statuses.' . $value) }}</option>
                        @endforeach
                    </select>

                    <select name="payment_status" class="form-control mr-2 mb-2">
                        <option value="">{{ trans('admin.Payment status') }}: {{ trans('admin.All') }}</option>
                        @foreach (['pending', 'processing', 'paid', 'failed', 'refunded', 'partially_refunded'] as $value)
                            <option value="{{ $value }}" @selected(request('payment_status') === $value)>{{ trans('storefront.payment_statuses.' . $value) }}</option>
                        @endforeach
                    </select>

                    <button type="submit" class="btn btn-primary mb-2"><i class="fas fa-search"></i> {{ trans('admin.search') }}</button>
                </form>
            </div>

            <div class="card-body">
                @if ($orders->count())
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>{{ trans('admin.Order number') }}</th>
                                    <th>{{ trans('admin.Customer') }}</th>
                                    <th>{{ trans('admin.Items') }}</th>
                                    <th>{{ trans('admin.Total') }}</th>
                                    <th>{{ trans('admin.Payment status') }}</th>
                                    <th>{{ trans('admin.Status') }}</th>
                                    <th>{{ trans('admin.Date') }}</th>
                                    <th>{{ trans('admin.Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($orders as $order)
                                    @php
                                        $statusBadges = [
                                            'pending_payment' => 'badge-warning',
                                            'paid' => 'badge-success',
                                            'processing' => 'badge-info',
                                            'shipped' => 'badge-primary',
                                            'delivered' => 'badge-success',
                                            'failed' => 'badge-danger',
                                            'cancelled' => 'badge-danger',
                                        ];
                                        $paymentBadges = [
                                            'pending' => 'badge-warning',
                                            'processing' => 'badge-info',
                                            'paid' => 'badge-success',
                                            'failed' => 'badge-danger',
                                            'refunded' => 'badge-dark',
                                            'partially_refunded' => 'badge-dark',
                                        ];
                                    @endphp
                                    <tr>
                                        <td>{{ $order->id }}</td>
                                        <td><a href="{{ route('dashboard.orders.show', $order->id) }}">{{ $order->number }}</a></td>
                                        <td>
                                            {{ $order->customer_name }}
                                            <small class="d-block text-muted">{{ $order->customer_phone }} @if ($order->customer_email) · {{ $order->customer_email }} @endif</small>
                                        </td>
                                        <td>{{ $order->items_count }}</td>
                                        <td>{{ number_format($order->grand_total, 2) }} {{ $order->currency }}</td>
                                        <td><span class="badge {{ $paymentBadges[$order->payment_status] ?? 'badge-secondary' }}">{{ $order->paymentStatusLabel() }}</span></td>
                                        <td><span class="badge {{ $statusBadges[$order->status] ?? 'badge-secondary' }}">{{ $order->statusLabel() }}</span></td>
                                        <td>{{ $order->created_at ? $order->created_at->format('Y-m-d H:i') : '' }}</td>
                                        <td>
                                            <a href="{{ route('dashboard.orders.show', $order->id) }}" class="btn btn-sm btn-info" title="{{ trans('admin.Show') }}">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-center">
                        {{ $orders->links() }}
                    </div>
                @else
                    <div class="text-center py-5">
                        <i class="fas fa-shopping-cart" style="font-size: 54px; color: #b5bcc4;"></i>
                        <h4 class="mt-3 text-muted">{{ trans('admin.No orders found') }}</h4>
                    </div>
                @endif
            </div>
        </div>
    </section>
@endsection
