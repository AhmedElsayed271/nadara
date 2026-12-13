@extends('layouts.admin')

@section('title', trans('admin.Settings'))

@section('content')
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="row mb-2">
            <div class="col-sm-6">
            <h1 class="m-0">{{ trans('admin.Settings') }}</h1>
            </div><!-- /.col -->
            <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{route('dashboard.home')}}">{{ trans('admin.Home') }}</a> / {{ trans('admin.Settings') }}</li>
            </ol>
            </div><!-- /.col -->
        </div><!-- /.row -->
    </div>
    <!-- /.content-header -->

    <section class="content">
        <div class="row">
            <!-- left column -->
            <div class="col-md-12">
            <!-- general form elements -->
            <div class="card card-primary">
                <div class="card-header">
                <h3 class="card-title">{{ trans('admin.Edit') }}</h3>
                </div>
                <!-- /.card-header -->
                <!-- form start -->
                <form method="post" action="">
                    @csrf
                    <div class="card-body">
                        <div class="row">
                            <div class="col-lg-6">
                                @include('components.form.input', [
                                    'class' => 'form-control',
                                    'name' => "site_name",
                                    'label' => trans('admin.Site name'),
                                    'value' => isset($data) ? $data->site_name : old('site_name'),
                                    'attribute' => 'required',
                                ])
                            </div>

                            <div class="col-lg-6">
                                <div class="form-group">
                                    <label>{{ trans('admin.Time zones') }}</label>
                                    <select class="form-control select2" style="width: 100%;" name="time_zone">
                                        @foreach (config('time_zones.blade') as $time_zone)
                                            <option value="{{$time_zone['name']}}" @if ($data->time_zone == $time_zone['name']) selected @endif>{{$time_zone['name']}}</option>
                                        @endforeach>
                                    </select>
                                    @error('time_zone')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-lg-6">
                                <div class="form-group">
                                    <label>{{ trans('admin.Date format') }}</label>
                                    <select class="form-control select2" style="width: 100%;" name="date_format">
                                        @foreach (config('date_formats.blade') as $date_format)
                                            <option value="{{$date_format['format']}}" @if ($data->date_format == $date_format['format']) selected @endif>{{date($date_format['format'])}}</option>
                                        @endforeach>
                                    </select>
                                    @error('date_formats')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-lg-6">
                                <div class="form-group">
                                    <label>{{ trans('admin.Currency') }}</label>
                                    <input type="text" name="currency" class="form-control" value="{{ old('currency', $data->currency ?? 'EGP') }}">
                                    @error('currency') <span class="text-danger">{{ $message }}</span> @enderror
                                </div>
                            </div>

                            <div class="col-lg-6">
                                <div class="form-group">
                                    <label>{{ trans('admin.Currency symbol') }}</label>
                                    <input type="text" name="currency_symbol" class="form-control" value="{{ old('currency_symbol', $data->currency_symbol ?? '') }}">
                                    @error('currency_symbol') <span class="text-danger">{{ $message }}</span> @enderror
                                </div>
                            </div>

                            <div class="col-lg-6">
                                <div class="form-group">
                                    <label>{{ trans('admin.Shipping') }} ({{ trans('admin.Flat fee') }})</label>
                                    <input type="number" step="0.01" min="0" name="flat_shipping_fee" class="form-control" value="{{ old('flat_shipping_fee', $data->flat_shipping_fee ?? 0) }}">
                                    @error('flat_shipping_fee') <span class="text-danger">{{ $message }}</span> @enderror
                                </div>
                            </div>

                            <div class="col-lg-6">
                                <div class="form-group">
                                    <label>{{ trans('admin.Free shipping threshold') }}</label>
                                    <input type="number" step="0.01" min="0" name="free_shipping_threshold" class="form-control" value="{{ old('free_shipping_threshold', $data->free_shipping_threshold ?? 0) }}">
                                    @error('free_shipping_threshold') <span class="text-danger">{{ $message }}</span> @enderror
                                </div>
                            </div>

                            <div class="col-lg-6">
                                <div class="form-group">
                                    <label>{{ trans('admin.Tax') }} (%)</label>
                                    <input type="number" step="0.01" min="0" max="100" name="vat_rate" class="form-control" value="{{ old('vat_rate', $data->vat_rate ?? 0) }}">
                                    @error('vat_rate') <span class="text-danger">{{ $message }}</span> @enderror
                                </div>
                            </div>

                            <div class="col-lg-6">
                                <div class="form-group">
                                    <label>{{ trans('admin.Contact email') }}</label>
                                    <input type="email" name="contact_email" class="form-control" value="{{ old('contact_email', $data->contact_email ?? '') }}">
                                    @error('contact_email') <span class="text-danger">{{ $message }}</span> @enderror
                                </div>
                            </div>

                            <div class="col-lg-6">
                                <div class="form-group">
                                    <label>{{ trans('admin.Phone') }}</label>
                                    <input type="text" name="contact_phone" class="form-control" value="{{ old('contact_phone', $data->contact_phone ?? '') }}">
                                    @error('contact_phone') <span class="text-danger">{{ $message }}</span> @enderror
                                </div>
                            </div>

                            <div class="col-lg-12">
                                <div class="form-group">
                                    <label>{{ trans('admin.Address') }}</label>
                                    <input type="text" name="address" class="form-control" value="{{ old('address', $data->address ?? '') }}">
                                    @error('address') <span class="text-danger">{{ $message }}</span> @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- /.card-body -->

                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary">{{ trans('admin.Save') }}</button>
                    </div>
                </form>
            </div>
            <!-- /.card -->
            </div>
    </section>
@endsection


