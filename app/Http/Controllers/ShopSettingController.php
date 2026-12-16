<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateShopSettingRequest;
use App\Models\ShopSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ShopSettingController extends Controller
{
    public function edit(): View
    {
        $settings = ShopSetting::query()->first() ?? new ShopSetting([
            'name' => config('shop.name'),
            'address' => config('shop.address'),
            'phone' => config('shop.phone'),
            'email' => config('shop.email'),
            'currency' => config('shop.currency'),
            'invoice_footer' => config('shop.invoice_footer'),
        ]);

        return view('settings.edit', compact('settings'));
    }

    public function update(UpdateShopSettingRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $settings = ShopSetting::query()->first();

        if ($settings !== null) {
            $settings->update($validated);
        } else {
            $settings = ShopSetting::query()->create($validated);
        }

        $settings->applyToConfig();

        return redirect()
            ->route('settings.edit')
            ->with('success', 'Shop settings were updated.');
    }
}
