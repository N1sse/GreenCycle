<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ShopTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_catalog(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $item = Item::factory()->create(['price' => 20]);

        $this->getJson('/api/items')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $item->id,
                'price' => 20,
            ]);
    }

    public function test_inventory_only_shows_own_available_items(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $items = Item::factory()->count(3)->create();

        foreach ([
            [$user->id, $items[0]->id, 2],
            [$user->id, $items[1]->id, 0],
            [$other->id, $items[2]->id, 5],
        ] as [$userId, $itemId, $quantity]) {
            Inventory::create([
                'user_id' => $userId,
                'item_id' => $itemId,
                'quantity' => $quantity,
            ]);
        }

        Sanctum::actingAs($user);

        $this->getJson('/api/inventory')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.item_id', $items[0]->id)
            ->assertJsonPath('data.0.quantity', 2);
    }

    public function test_purchase_deducts_coins_and_adds_inventory(): void
    {
        $user = User::factory()->create(['coins' => 100]);
        $item = Item::factory()->create(['price' => 20]);
        Sanctum::actingAs($user);

        $this->postJson("/api/items/{$item->id}/purchase", [
            'quantity' => 2,
            'idempotency_key' => (string) Str::uuid(),
        ])
            ->assertCreated()
            ->assertJsonPath('coins', 60)
            ->assertJsonPath('inventory_quantity', 2);

        $this->assertSame(60, $user->fresh()->coins);

        $this->assertDatabaseHas('purchases', [
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 2,
            'unit_price' => 20,
            'total' => 40,
        ]);

        $this->assertDatabaseHas('inventory', [
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 2,
        ]);
    }

    public function test_insufficient_balance_does_not_change_data(): void
    {
        $user = User::factory()->create(['coins' => 10]);
        $item = Item::factory()->create(['price' => 20]);
        Sanctum::actingAs($user);

        $this->postJson("/api/items/{$item->id}/purchase", [
            'quantity' => 1,
            'idempotency_key' => (string) Str::uuid(),
        ])->assertStatus(409);

        $this->assertSame(10, $user->fresh()->coins);
        $this->assertDatabaseCount('purchases', 0);
        $this->assertDatabaseCount('inventory', 0);
    }

    public function test_retry_does_not_duplicate_purchase(): void
    {
        $user = User::factory()->create(['coins' => 100]);
        $item = Item::factory()->create(['price' => 20]);
        Sanctum::actingAs($user);

        $body = [
            'quantity' => 2,
            'idempotency_key' => (string) Str::uuid(),
        ];

        $url = "/api/items/{$item->id}/purchase";

        $first = $this->postJson($url, $body)->assertCreated();

        $this->postJson($url, $body)
            ->assertOk()
            ->assertJsonPath('data.id', $first->json('data.id'));

        $this->assertSame(60, $user->fresh()->coins);
        $this->assertDatabaseCount('purchases', 1);
        $this->assertDatabaseHas('inventory', [
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 2,
        ]);
    }

    public function test_key_cannot_be_reused_for_different_quantity(): void
    {
        $user = User::factory()->create(['coins' => 100]);
        $item = Item::factory()->create(['price' => 20]);
        Sanctum::actingAs($user);

        $key = (string) Str::uuid();
        $url = "/api/items/{$item->id}/purchase";

        $this->postJson($url, [
            'quantity' => 1,
            'idempotency_key' => $key,
        ])->assertCreated();

        $this->postJson($url, [
            'quantity' => 2,
            'idempotency_key' => $key,
        ])->assertStatus(409);

        $this->assertSame(80, $user->fresh()->coins);
        $this->assertDatabaseCount('purchases', 1);
    }

    public function test_new_purchase_increases_existing_inventory(): void
    {
        $user = User::factory()->create(['coins' => 100]);
        $item = Item::factory()->create(['price' => 20]);
        Sanctum::actingAs($user);

        for ($i = 0; $i < 2; $i++) {
            $this->postJson("/api/items/{$item->id}/purchase", [
                'quantity' => 1,
                'idempotency_key' => (string) Str::uuid(),
            ])->assertCreated();
        }

        $this->assertSame(60, $user->fresh()->coins);
        $this->assertDatabaseCount('purchases', 2);
        $this->assertDatabaseCount('inventory', 1);
        $this->assertDatabaseHas('inventory', [
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 2,
        ]);
    }

    public function test_invalid_purchase_is_rejected(): void
    {
        $user = User::factory()->create(['coins' => 100]);
        $item = Item::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson("/api/items/{$item->id}/purchase", [
            'quantity' => 0,
            'idempotency_key' => 'invalid',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'quantity',
                'idempotency_key',
            ]);

        $this->assertSame(100, $user->fresh()->coins);
        $this->assertDatabaseCount('purchases', 0);
        $this->assertDatabaseCount('inventory', 0);
    }

    public function test_guest_cannot_access_shop_routes(): void
    {
        $item = Item::factory()->create();

        $this->getJson('/api/items')->assertUnauthorized();
        $this->getJson('/api/inventory')->assertUnauthorized();

        $this->postJson("/api/items/{$item->id}/purchase", [
            'quantity' => 1,
            'idempotency_key' => (string) Str::uuid(),
        ])->assertUnauthorized();
    }
}
