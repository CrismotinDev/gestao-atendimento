<?php

namespace Tests\Feature;

use App\Models\PurchaseList;
use App\Models\PurchaseListItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchasesTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_a_purchase_list_and_item_without_price(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('purchases.store'), [
            'name' => 'Compras almoço de domingo',
            'planned_date' => '2026-12-13',
        ])->assertRedirect();

        $list = PurchaseList::query()->firstOrFail();

        $this->actingAs($user)->post(route('purchases.items.store', $list), [
            'product_name' => 'Costela bovina',
            'quantity' => '80.500',
            'unit' => 'kg',
            'category' => 'Carnes',
        ])->assertRedirect();

        $this->assertDatabaseHas('purchase_list_items', [
            'purchase_list_id' => $list->id,
            'product_name' => 'Costela bovina',
            'unit_price' => null,
            'status' => 'Pendente',
        ]);
    }

    public function test_item_can_be_marked_as_bought_and_list_can_be_duplicated(): void
    {
        $user = User::factory()->create();
        $list = PurchaseList::create(['created_by' => $user->id, 'name' => 'Bebidas', 'status' => 'Aberta']);
        $item = PurchaseListItem::create([
            'purchase_list_id' => $list->id,
            'product_name' => 'Água',
            'quantity' => 2,
            'unit' => 'cx',
            'unit_price' => 25.90,
            'status' => 'Pendente',
        ]);

        $this->actingAs($user)->put(route('purchases.items.update', [$list, $item]), [
            'product_name' => 'Água', 'quantity' => 2, 'unit' => 'cx', 'unit_price' => 25.90, 'status' => 'Comprado',
        ])->assertRedirect();

        $this->assertDatabaseHas('purchase_list_items', ['id' => $item->id, 'status' => 'Comprado', 'purchased_by' => $user->id]);

        $this->actingAs($user)->post(route('purchases.duplicate', $list), [
            'name' => 'Bebidas - próxima compra', 'copy_prices' => false,
        ])->assertRedirect();

        $copy = PurchaseList::query()->where('name', 'Bebidas - próxima compra')->firstOrFail();
        $this->assertDatabaseHas('purchase_list_items', ['purchase_list_id' => $copy->id, 'status' => 'Pendente', 'unit_price' => null]);
    }
}
