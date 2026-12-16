<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ProductControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_products_index_lists_products_with_stock_totals(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create([
            'inventory_code' => 'BEV-001',
            'name' => 'Herbal Energy Drink',
            'unit' => 'Can',
        ]);
        ProductBatch::factory()->for($product)->create([
            'batch_no' => 'OCT-2026',
            'initial_qty' => 10,
            'current_balance' => 10,
        ]);

        $response = $this->actingAs($user)->get(route('products.index'));

        $response->assertOk()
            ->assertSee('BEV-001')
            ->assertSee('Herbal Energy Drink')
            ->assertSee('10');
    }

    public function test_products_index_can_search_by_code_or_name(): void
    {
        $user = User::factory()->create();
        Product::factory()->create(['inventory_code' => 'BEV-001', 'name' => 'Herbal Energy Drink']);
        Product::factory()->create(['inventory_code' => 'SNK-001', 'name' => 'Roasted Almonds']);

        $this->actingAs($user)->get(route('products.index', ['search' => 'almond']))
            ->assertOk()
            ->assertSee('Roasted Almonds')
            ->assertDontSee('Herbal Energy Drink');
    }

    public function test_product_can_be_created_with_normalized_inventory_code(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('products.store'), [
            'inventory_code' => '  bev-001 ',
            'name' => '  Herbal Energy Drink ',
            'unit' => ' Can ',
            'unit_price' => '1250',
        ]);

        $response->assertRedirect(route('products.index'));
        $response->assertSessionHas('success', 'Product BEV-001 — Herbal Energy Drink was created.');
        $this->assertDatabaseHas('products', [
            'inventory_code' => 'BEV-001',
            'name' => 'Herbal Energy Drink',
            'unit' => 'Can',
            'unit_price' => '1250.00',
        ]);
    }

    public function test_product_creation_rejects_a_decimal_unit_price(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->from(route('products.create'))
            ->post(route('products.store'), [
                'inventory_code' => 'BEV-001',
                'name' => 'Herbal Energy Drink',
                'unit' => 'Can',
                'unit_price' => '1250.50',
            ]);

        $response->assertRedirect(route('products.create'));
        $response->assertSessionHasErrors(['unit_price' => 'The unit price must be a whole number.']);
        $this->assertDatabaseCount('products', 0);
    }

    public function test_product_creation_rejects_a_negative_unit_price(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->from(route('products.create'))
            ->post(route('products.store'), [
                'inventory_code' => 'BEV-001',
                'name' => 'Herbal Energy Drink',
                'unit' => 'Can',
                'unit_price' => '-1',
            ]);

        $response->assertRedirect(route('products.create'));
        $response->assertSessionHasErrors(['unit_price' => 'The unit price cannot be negative.']);
        $this->assertDatabaseCount('products', 0);
    }

    public function test_product_creation_rejects_duplicate_inventory_code(): void
    {
        $user = User::factory()->create();
        Product::factory()->create(['inventory_code' => 'BEV-001']);

        $response = $this->actingAs($user)
            ->from(route('products.create'))
            ->post(route('products.store'), [
                'inventory_code' => 'bev-001',
                'name' => 'Duplicate Product',
                'unit' => 'Can',
            ]);

        $response->assertRedirect(route('products.create'));
        $response->assertSessionHasErrors(['inventory_code' => 'This inventory code is already used by another product.']);
        $this->assertDatabaseCount('products', 1);
    }

    public function test_product_creation_requires_code_name_and_unit(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->from(route('products.create'))
            ->post(route('products.store'), []);

        $response->assertRedirect(route('products.create'));
        $response->assertSessionHasErrors(['inventory_code', 'name', 'unit']);
        $this->assertDatabaseCount('products', 0);
    }

    public function test_product_can_be_updated_while_keeping_its_inventory_code(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create([
            'inventory_code' => 'BEV-001',
            'name' => 'Old Name',
            'unit' => 'Can',
        ]);

        $response = $this->actingAs($user)->put(route('products.update', $product), [
            'inventory_code' => 'BEV-001',
            'name' => 'New Name',
            'unit' => 'Box',
        ]);

        $response->assertRedirect(route('products.index'));
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'inventory_code' => 'BEV-001',
            'name' => 'New Name',
            'unit' => 'Box',
        ]);
    }

    public function test_product_update_rejects_inventory_code_of_another_product(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['inventory_code' => 'BEV-001']);
        Product::factory()->create(['inventory_code' => 'BEV-002']);

        $response = $this->actingAs($user)
            ->from(route('products.edit', $product))
            ->put(route('products.update', $product), [
                'inventory_code' => 'BEV-002',
                'name' => $product->name,
                'unit' => $product->unit,
            ]);

        $response->assertRedirect(route('products.edit', $product));
        $response->assertSessionHasErrors('inventory_code');
        $this->assertDatabaseHas('products', ['id' => $product->id, 'inventory_code' => 'BEV-001']);
    }

    public function test_product_without_batches_can_be_deleted(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();

        $response = $this->actingAs($user)->delete(route('products.destroy', $product));

        $response->assertRedirect(route('products.index'));
        $this->assertModelMissing($product);
    }

    public function test_product_with_batches_cannot_be_deleted(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['inventory_code' => 'BEV-001', 'name' => 'Herbal Energy Drink']);
        $product->batches()->create([
            'batch_no' => 'OCT-2026',
            'mfg_date' => '2026-10-01',
            'exp_date' => '2027-10-01',
            'initial_qty' => 10,
            'current_balance' => 10,
        ]);

        $response = $this->actingAs($user)
            ->from(route('products.index'))
            ->delete(route('products.destroy', $product));

        $response->assertRedirect(route('products.index'));
        $response->assertSessionHas('error', 'Cannot delete BEV-001 — Herbal Energy Drink because stock batches already exist for it.');
        $this->assertModelExists($product);
    }
}
