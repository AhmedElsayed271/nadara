<?php

namespace App\Http\Controllers\Storefront\Account;

use App\Http\Controllers\Controller;
use App\Models\Address;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class AddressController extends Controller
{
    public function index(Request $request)
    {
        return Inertia::render('Account/Addresses', [
            'addresses' => $request->user('web')->addresses()
                ->orderByDesc('is_default')
                ->latest()
                ->get()
                ->map(fn (Address $address) => $this->serialize($address))
                ->values(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request);
        $user = $request->user('web');

        DB::transaction(function () use ($user, $validated) {
            if (!empty($validated['is_default'])) {
                $user->addresses()->update(['is_default' => false]);
            }

            $address = $user->addresses()->create($validated + [
                'is_default' => $user->addresses()->count() === 0,
            ]);

            if (!empty($validated['is_default']) || !$user->default_address_id) {
                $user->update(['default_address_id' => $address->id]);
            }
        });

        return back()->with('success', trans('storefront.account.address_saved'));
    }

    public function update(string $locale, Request $request, Address $address)
    {
        $this->ensureOwnership($request, $address);

        $validated = $this->validated($request);
        $user = $request->user('web');

        DB::transaction(function () use ($user, $address, $validated) {
            if (!empty($validated['is_default'])) {
                $user->addresses()->where('id', '!=', $address->id)->update(['is_default' => false]);
            }

            $address->update($validated);

            if (!empty($validated['is_default']) || (int) $user->default_address_id === (int) $address->id) {
                $user->update(['default_address_id' => $address->id]);
            }
        });

        return back()->with('success', trans('storefront.account.address_saved'));
    }

    public function destroy(string $locale, Request $request, Address $address)
    {
        $this->ensureOwnership($request, $address);

        $user = $request->user('web');
        $wasDefault = (int) $user->default_address_id === (int) $address->id;

        $address->delete();

        if ($wasDefault) {
            $next = $user->addresses()->orderByDesc('is_default')->first();
            $next?->update(['is_default' => true]);
            $user->update(['default_address_id' => $next?->id]);
        }

        return back()->with('success', trans('storefront.account.address_deleted'));
    }

    public function setDefault(string $locale, Request $request, Address $address)
    {
        $this->ensureOwnership($request, $address);

        $user = $request->user('web');

        DB::transaction(function () use ($user, $address) {
            $user->addresses()->update(['is_default' => false]);
            $address->update(['is_default' => true]);
            $user->update(['default_address_id' => $address->id]);
        });

        return back()->with('success', trans('storefront.account.address_saved'));
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'label' => ['nullable', 'string', 'max:100'],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'country' => ['nullable', 'string', 'max:80'],
            'city' => ['required', 'string', 'max:120'],
            'area' => ['nullable', 'string', 'max:120'],
            'street' => ['required', 'string', 'max:255'],
            'building' => ['nullable', 'string', 'max:255'],
            'apartment' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'is_default' => ['nullable', 'boolean'],
        ]);
    }

    protected function ensureOwnership(Request $request, Address $address): void
    {
        abort_unless((int) $address->user_id === (int) $request->user('web')->id, 404);
    }

    protected function serialize(Address $address): array
    {
        return [
            'id' => $address->id,
            'label' => $address->label,
            'full_name' => $address->full_name,
            'first_name' => $address->first_name,
            'last_name' => $address->last_name,
            'phone' => $address->phone,
            'email' => $address->email,
            'country' => $address->country,
            'city' => $address->city,
            'area' => $address->area,
            'street' => $address->street,
            'building' => $address->building,
            'apartment' => $address->apartment,
            'postal_code' => $address->postal_code,
            'notes' => $address->notes,
            'line' => $address->line,
            'is_default' => (bool) $address->is_default,
        ];
    }
}
