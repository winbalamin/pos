<?php

namespace Tests\Feature;

use App\Models\Sale;
use App\Models\ShopSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ShopSettingControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('settings.edit'))->assertRedirect(route('login'));
        $this->put(route('settings.update'), [])->assertRedirect(route('login'));
    }

    public function test_settings_page_shows_saved_shop_details(): void
    {
        $user = User::factory()->create();
        ShopSetting::query()->create([
            'name' => 'Shwe Sin Cosmetics & Pharmacy',
            'address' => 'No. 12, Bogyoke Road, Yangon',
            'phone' => '09-777-000-111',
            'email' => 'shop@example.com',
            'currency' => 'MMK',
            'invoice_footer' => 'Please come again.',
        ]);

        $response = $this->actingAs($user)->get(route('settings.edit'));

        $response->assertOk()
            ->assertSee('Shop Settings')
            ->assertSee('Shwe Sin Cosmetics & Pharmacy')
            ->assertSee('No. 12, Bogyoke Road, Yangon')
            ->assertSee('09-777-000-111')
            ->assertSee('shop@example.com')
            ->assertSee('Please come again.');
    }

    public function test_settings_page_falls_back_to_config_defaults_when_nothing_is_saved(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('settings.edit'));

        $response->assertOk()
            ->assertSee(config('shop.name'))
            ->assertSee(config('shop.phone'))
            ->assertSee('Save Settings');
    }

    public function test_shop_settings_can_be_saved_for_the_first_time(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->put(route('settings.update'), [
            'name' => '  Shwe Sin Cosmetics & Pharmacy ',
            'address' => ' No. 12, Bogyoke Road, Yangon ',
            'phone' => ' 09-777-000-111 ',
            'email' => ' shop@example.com ',
            'currency' => ' mmk ',
            'invoice_footer' => ' Please come again. ',
        ]);

        $response->assertRedirect(route('settings.edit'));
        $response->assertSessionHas('success', 'Shop settings were updated.');
        $this->assertDatabaseCount('shop_settings', 1);
        $this->assertDatabaseHas('shop_settings', [
            'name' => 'Shwe Sin Cosmetics & Pharmacy',
            'address' => 'No. 12, Bogyoke Road, Yangon',
            'phone' => '09-777-000-111',
            'email' => 'shop@example.com',
            'currency' => 'MMK',
            'invoice_footer' => 'Please come again.',
        ]);
        $this->assertSame('Shwe Sin Cosmetics & Pharmacy', config('shop.name'));
        $this->assertSame('No. 12, Bogyoke Road, Yangon', config('shop.address'));
        $this->assertSame('09-777-000-111', config('shop.phone'));
        $this->assertSame('MMK', config('shop.currency'));
    }

    public function test_existing_shop_settings_are_updated_without_creating_a_second_row(): void
    {
        $user = User::factory()->create();
        ShopSetting::query()->create([
            'name' => 'Old Shop Name',
            'address' => 'Old Address',
            'phone' => '09-111',
            'email' => null,
            'currency' => 'MMK',
            'invoice_footer' => 'Old footer',
        ]);

        $response = $this->actingAs($user)->put(route('settings.update'), [
            'name' => 'New Shop Name',
            'address' => '',
            'phone' => '09-222-333-444',
            'email' => '',
            'currency' => 'usd',
            'invoice_footer' => '',
        ]);

        $response->assertRedirect(route('settings.edit'));
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseCount('shop_settings', 1);
        $this->assertDatabaseHas('shop_settings', [
            'name' => 'New Shop Name',
            'address' => null,
            'phone' => '09-222-333-444',
            'email' => null,
            'currency' => 'USD',
            'invoice_footer' => null,
        ]);
    }

    public function test_shop_settings_validation_reports_errors(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->from(route('settings.edit'))
            ->put(route('settings.update'), [
                'name' => '',
                'email' => 'not-an-email',
                'currency' => '',
            ]);

        $response->assertRedirect(route('settings.edit'));
        $response->assertSessionHasErrors([
            'name' => 'Shop name is required.',
            'email' => 'Enter a valid email address.',
            'currency' => 'Currency is required.',
        ]);
        $this->assertDatabaseCount('shop_settings', 0);
    }

    public function test_updated_shop_settings_appear_on_invoices(): void
    {
        $user = User::factory()->create();
        $sale = Sale::factory()->create();

        $this->actingAs($user)->put(route('settings.update'), [
            'name' => 'Shwe Sin Cosmetics & Pharmacy',
            'address' => 'No. 12, Bogyoke Road, Yangon',
            'phone' => '09-777-000-111',
            'email' => 'shop@example.com',
            'currency' => 'MMK',
            'invoice_footer' => 'Please come again.',
        ])->assertRedirect(route('settings.edit'));

        $response = $this->actingAs($user)->get(route('invoices.show', $sale));

        $response->assertOk()
            ->assertSee('Shwe Sin Cosmetics & Pharmacy')
            ->assertSee('No. 12, Bogyoke Road, Yangon')
            ->assertSee('Phone: 09-777-000-111')
            ->assertSee('shop@example.com')
            ->assertSee('Please come again.');
    }

    public function test_saved_settings_can_be_applied_to_runtime_config(): void
    {
        ShopSetting::query()->create([
            'name' => 'Saved Shop',
            'address' => 'Saved Address',
            'phone' => '09-555',
            'email' => null,
            'currency' => 'THB',
            'invoice_footer' => 'Saved footer',
        ]);

        ShopSetting::applyCurrentToConfig();

        $this->assertSame('Saved Shop', config('shop.name'));
        $this->assertSame('Saved Address', config('shop.address'));
        $this->assertSame('09-555', config('shop.phone'));
        $this->assertSame('THB', config('shop.currency'));
        $this->assertSame('Saved footer', config('shop.invoice_footer'));
    }
}
