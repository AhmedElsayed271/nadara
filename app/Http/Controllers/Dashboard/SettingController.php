<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function edit(){
        $setting = Setting::first();

        return view('Dashboard.settings.edit')->with('data', $setting);
    }

    public function update(Request $request){
        $validated = $request->validate([
            'site_name' => ['required', 'string', 'max:255'],
            'date_format' => ['required', 'string', 'max:50'],
            'time_zone' => ['required', 'string', 'max:100'],
            'currency' => ['nullable', 'string', 'max:10'],
            'currency_symbol' => ['nullable', 'string', 'max:20'],
            'flat_shipping_fee' => ['nullable', 'numeric', 'min:0'],
            'free_shipping_threshold' => ['nullable', 'numeric', 'min:0'],
            'vat_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        $setting = Setting::first();
        $setting->update($validated);

        //update sessaions
        session(['site_name'    => $setting->site_name]);
        session(['date_format'  => $setting->date_format]);
        session(['time_zone'    => $setting->time_zone]);

        return redirect(route('dashboard.settings.edit'))->with('success', trans('admin.Save'));
    }
}
