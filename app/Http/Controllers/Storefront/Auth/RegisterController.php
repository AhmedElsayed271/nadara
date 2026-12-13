<?php

namespace App\Http\Controllers\Storefront\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class RegisterController extends Controller
{
    public function show()
    {
        return Inertia::render('Auth/Register');
    }

    public function store(Request $request, CartService $cart)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'required_without:phone', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'required_without:email', 'string', 'max:30', Rule::unique('users', 'phone')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $identifier = $validated['email'] ?? $validated['phone'];
        $username = $identifier;

        while (User::query()->where('username', $username)->exists()) {
            $username = $identifier . '-' . Str::lower(Str::random(4));
        }

        $user = User::query()->create([
            'name' => $validated['name'],
            'username' => $username,
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
            'verified_at' => now(),
        ]);

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        $cart->mergeGuestIntoUser($user);

        return redirect()->route('storefront.account.orders', ['locale' => app()->getLocale()]);
    }
}
