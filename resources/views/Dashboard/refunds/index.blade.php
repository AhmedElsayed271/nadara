@extends('layouts.admin')

@section('title', trans('admin.Refunds'))

@section('content')
    <div class="content-header">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">{{ trans('admin.Refunds') }}</h1>
            </div>
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard.home') }}">{{ trans('admin.Home') }}</a> / {{ trans('admin.Refunds') }}</li>
                </ol>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="card">
            <div class="card-header">
                <form method="GET" action="{{ route('dashboard.refunds.index') }}" class="form-inline">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control mr-2 mb-2" placeholder="{{ trans('admin.Reference') }} / {{ trans('admin.Order number') }}">

                    <select name="status" class="form-control mr-2 mb-2">
                        <option value="">{{ trans('admin.Status') }}: {{ trans('admin.All') }}</option>
                        <option value="processed" @selected(request('status') === 'processed')>processed</option>
                        <option value="failed" @selected(request('status') === 'failed')>failed</option>
                        <option value="pending" @selected(request('status') === 'pending')>pending</option>
                    </select>

                    <button type="submit" class="btn btn-primary mb-2"><i class="fas fa-search"></i> {{ trans('admin.search') }}</button>
                </form>
            </div>

            <div class="card-body">
                @if ($refunds->count())
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>{{ trans('admin.Payment') }}</th>
                                    <th>{{ trans('admin.Order') }}</th>
                                    <th>{{ trans('admin.Amount') }}</th>
                                    <th>{{ trans('admin.Status') }}</th>
                                    <th>{{ trans('admin.Reason') }}</th>
                                    <th>{{ trans('admin.Requested by') }}</th>
                                    <th>{{ trans('admin.Date') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($refunds as $refund)
                                    <tr>
                                        <td>{{ $refund->id }}</td>
                                        <td>
                                            @if ($refund->payment)
                                                <a href="{{ route('dashboard.payments.show', $refund->payment->id) }}">{{ $refund->payment->reference }}</a>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($refund->order)
                                                <a href="{{ route('dashboard.orders.show', $refund->order->id) }}">{{ $refund->order->number }}</a>
                                            @endif
                                        </td>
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

                    <div class="d-flex justify-content-center">
                        {{ $refunds->links() }}
                    </div>
                @else
                    <div class="text-center py-5">
                        <i class="fas fa-undo" style="font-size: 54px; color: #b5bcc4;"></i>
                        <h4 class="mt-3 text-muted">{{ trans('admin.No refunds found') }}</h4>
                    </div>
                @endif
            </div>
        </div>
    </section>
@endsection
