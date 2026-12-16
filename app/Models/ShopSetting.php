<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Throwable;

#[Fillable(['name', 'address', 'phone', 'email', 'currency', 'invoice_footer'])]
class ShopSetting extends Model
{
    /**
     * Load the saved shop settings (if any) and apply them to the runtime config.
     * Falls back to config/shop.php defaults when the table or row does not exist.
     */
    public static function applyCurrentToConfig(): void
    {
        try {
            $settings = static::query()->first();
        } catch (Throwable) {
            // The table may not exist yet while running migrations or early console commands.
            return;
        }

        $settings?->applyToConfig();
    }

    /**
     * Override the shop.* config values for the current request/process.
     */
    public function applyToConfig(): void
    {
        config([
            'shop.name' => $this->name,
            'shop.address' => $this->address ?? '',
            'shop.phone' => $this->phone ?? '',
            'shop.email' => $this->email ?? '',
            'shop.currency' => filled($this->currency) ? $this->currency : 'MMK',
            'shop.invoice_footer' => $this->invoice_footer ?? '',
        ]);
    }
}
