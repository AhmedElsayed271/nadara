@extends('layouts.admin')

@section('title', trans('admin.Order') . ' ' . $order->number)

@section('content')
    <div class="content-header">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">{{ trans('admin.Order') }} <small class="text-muted">{{ $order->number }}</small></h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard.home') }}">{{ trans('admin.Home') }}</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('dashboard.orders.index') }}">{{ trans('admin.Orders') }}</a></li>
                    <li class="breadcrumb-item active">{{ $order->number }}</li>
                </ol>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="row">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <div class="d-flex justify-content-between align-items-center flex-wrap">
                            <h3 class="card-title mb-0">{{ trans('admin.Items') }}</h3>
                            <div>
                                <span class="badge {{ $order->payment_status === 'paid' ? 'badge-success' : 'badge-warning' }}">{{ $order->paymentStatusLabel() }}</span>
                                <span class="badge badge-primary">{{ $order->statusLabel() }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped mb-0">
                                <thead>
                                    <tr>
                                        <th>{{ trans('admin.Products') }}</th>
                                        <th>{{ trans('admin.Vendors') }}</th>
                                        <th>{{ trans('admin.Price') }}</th>
                                        <th>{{ trans('admin.Quantity') }}</th>
                                        <th>{{ trans('admin.Total') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($order->items as $item)
                                        <tr>
                                            <td>
                                                @if ($item->image_url)
                                                    <img src="{{ $item->image_url }}" alt="" style="width:40px;height:40px;object-fit:cover;border-radius:6px;" class="mr-2">
                                                @endif
                                                {{ $item->product_title }}
                                                @if ($item->sku) <small class="d-block text-muted">SKU: {{ $item->sku }}</small> @endif
                                            </td>
                                            <td>{{ $item->vendor_name }}</td>
                                            <td>{{ number_format($item->unit_price, 2) }}</td>
                                            <td>{{ $item->quantity }}</td>
                                            <td>{{ number_format($item->line_total, 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="4" class="text-right"><strong>{{ trans('admin.Total') }}</strong></td>
                                        <td><strong>{{ number_format($order->grand_total, 2) }} {{ $order->currency }}</strong></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h3 class="card-title">{{ trans('admin.Status history') }}</h3></div>
                    <div class="card-body">
                        @if ($order->statusHistories->count())
                            <ul class="list-unstyled mb-0">
                                @foreach ($order->statusHistories as $history)
                                    <li class="mb-2">
                                        <span class="badge badge-info">{{ trans('storefront.order_statuses.' . $history->status) }}</span>
                                        @if ($history->note) <span>{{ $history->note }}</span> @endif
                                        <small class="d-block text-muted">
                                            {{ $history->created_at ? $history->created_at->format('Y-m-d H:i') : '' }}
                                            @if ($history->creator) · {{ $history->creator->name }} @endif
                                        </small>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="text-muted mb-0">—</p>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header"><h3 class="card-title">{{ trans('admin.Customer') }}</h3></div>
                    <div class="card-body">
                        <p class="mb-1"><strong>{{ $order->customer_name }}</strong></p>
                        <p class="mb-1 text-muted">{{ $order->customer_phone }}</p>
                        @if ($order->customer_email) <p class="mb-1 text-muted">{{ $order->customer_email }}</p> @endif
                        <p class="mb-0 text-muted">{{ trans('admin.Date') }}: {{ $order->placed_at ? $order->placed_at->format('Y-m-d H:i') : ($order->created_at ? $order->created_at->format('Y-m-d H:i') : '') }}</p>
                        @if ($order->notes) <hr><p class="mb-0"><strong>{{ trans('admin.Notes') }}:</strong> {{ $order->notes }}</p> @endif
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h3 class="card-title">{{ trans('admin.Shipping address') }}</h3></div>
                    <div class="card-body">
                        @if ($order->shippingAddress)
                            @php $address = $order->shippingAddress; @endphp
                            <p class="mb-1"><strong>{{ $address->first_name }} {{ $address->last_name }}</strong></p>
                            <p class="mb-1 text-muted">{{ $address->phone }}</p>
                            <p class="mb-0">
                                {{ $address->building }} {{ $address->street }}
                                @if ($address->area), {{ $address->area }} @endif
                                @if ($address->apartment), {{ $address->apartment }} @endif
                                <br>{{ $address->city }} @if ($address->postal_code), {{ $address->postal_code }} @endif
                                <br>{{ $address->country }}
                            </p>
                        @else
                            <p class="text-muted mb-0">—</p>
                        @endif
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><h3 class="card-title">{{ trans('admin.Payment') }}</h3></div>
                    <div class="card-body">
                        <dl class="row mb-0">
                            <dt class="col-sm-5">{{ trans('admin.Subtotal') }}</dt>
                            <dd class="col-sm-7">{{ number_format($order->subtotal, 2) }}</dd>
                            <dt class="col-sm-5">{{ trans('admin.Shipping') }}</dt>
                            <dd class="col-sm-7">{{ number_format($order->shipping_total, 2) }}</dd>
                            <dt class="col-sm-5">{{ trans('admin.Tax') }}</dt>
                            <dd class="col-sm-7">{{ number_format($order->tax_total, 2) }}</dd>
                            <dt class="col-sm-5">{{ trans('admin.Total') }}</dt>
                            <dd class="col-sm-7"><strong>{{ number_format($order->grand_total, 2) }} {{ $order->currency }}</strong></dd>
                        </dl>

                        @if ($order->payments->count())
                            <hr>
                            @foreach ($order->payments as $payment)
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span>
                                        <a href="{{ route('dashboard.payments.show', $payment->id) }}">{{ $payment->reference }}</a>
                                        <small class="d-block text-muted">{{ trans('storefront.payment.gateways.' . $payment->provider) }}</small>
                                    </span>
                                    <span class="badge {{ $payment->status === 'paid' ? 'badge-success' : 'badge-warning' }}">{{ $payment->statusLabel() }}</span>
                                </div>
                            @endforeach
                        @endif
                    </div>
                </div>

                @if (auth('user')->user()->has_permission('update-orders'))
                    <div class="card card-primary">
                        <div class="card-header"><h3 class="card-title">{{ trans('admin.Update status') }}</h3></div>
                        <form method="POST" action="{{ route('dashboard.orders.updateStatus', $order->id) }}">
                            @csrf
                            <div class="card-body">
                                <div class="form-group">
                                    <label>{{ trans('admin.Status') }}</label>
                                    <select name="status" class="form-control" required>
                                        @foreach (\App\Models\Order::statuses() as $value => $label)
                                            <option value="{{ $value }}" @selected($order->status === $value)>{{ trans('storefront.order_statuses.' . $value) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group mb-0">
                                    <label>{{ trans('admin.Status note') }}</label>
                                    <textarea name="note" class="form-control" rows="2"></textarea>
                                </div>
                            </div>
                            <div class="card-footer">
                                <button type="submit" class="btn btn-primary btn-block">{{ trans('admin.Save') }}</button>
                            </div>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </section>
@endsection
