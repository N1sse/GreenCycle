<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\Item;
use App\Models\Tree;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UseItemTest extends TestCase
{
    use RefreshDatabase;

    // Crear un objeto de curación.
    private function createHealingItem(): Item
    {
        return Item::factory()->create([
            'name' => 'Curacion',
            'effect_type' => 'heal',
            'duration_minutes' => null,
        ]);
    }

    // 1. Comprobar que usar un objeto recupera 20 puntos de salud.
    public function test_user_can_use_healing_item_on_their_tree(): void
    {
        $user = User::factory()->create();
        $item = $this->createHealingItem();

        $tree = Tree::factory()->create([
            'user_id' => $user->id,
            'health' => 60,
            'status' => 'ACTIVE',
        ]);

        $inventory = Inventory::factory()->create([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 3,
        ]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/items/{$item->id}/use", [
                'tree_id' => $tree->id,
            ])
            ->assertStatus(200)
            ->assertJsonPath('health', 80)
            ->assertJsonPath('remaining_quantity', 2);

        $tree->refresh();
        $inventory->refresh();

        $this->assertEquals(80, $tree->health);
        $this->assertEquals(2, $inventory->quantity);
    }

    // 2. No permitir usar objetos sin existencias.
    public function test_user_cannot_use_item_without_inventory(): void
    {
        $user = User::factory()->create();
        $item = $this->createHealingItem();

        $tree = Tree::factory()->create([
            'user_id' => $user->id,
            'health' => 60,
        ]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/items/{$item->id}/use", [
                'tree_id' => $tree->id,
            ])
            ->assertStatus(409);

        $tree->refresh();

        $this->assertEquals(60, $tree->health);
    }

    // 3. No permitir utilizar objetos en árboles ajenos.
    public function test_user_cannot_use_item_on_another_users_tree(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();

        $item = $this->createHealingItem();

        $tree = Tree::factory()->create([
            'user_id' => $owner->id,
            'health' => 60,
        ]);

        $inventory = Inventory::factory()->create([
            'user_id' => $otherUser->id,
            'item_id' => $item->id,
            'quantity' => 2,
        ]);

        $this->actingAs($otherUser, 'sanctum')
            ->postJson("/api/items/{$item->id}/use", [
                'tree_id' => $tree->id,
            ])
            ->assertStatus(403);

        $tree->refresh();
        $inventory->refresh();

        $this->assertEquals(60, $tree->health);
        $this->assertEquals(2, $inventory->quantity);
    }

    // 4. No permitir usar objetos cuando el árbol tiene salud máxima.
    public function test_user_cannot_use_healing_item_when_tree_health_is_full(): void
    {
        $user = User::factory()->create();
        $item = $this->createHealingItem();

        $tree = Tree::factory()->create([
            'user_id' => $user->id,
            'health' => 100,
        ]);

        $inventory = Inventory::factory()->create([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 2,
        ]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/items/{$item->id}/use", [
                'tree_id' => $tree->id,
            ])
            ->assertStatus(409);

        $inventory->refresh();

        $this->assertEquals(2, $inventory->quantity);
    }

    // 5. La salud nunca debe superar 100.
    public function test_healing_item_cannot_increase_health_above_100(): void
    {
        $user = User::factory()->create();
        $item = $this->createHealingItem();

        $tree = Tree::factory()->create([
            'user_id' => $user->id,
            'health' => 90,
        ]);

        Inventory::factory()->create([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 1,
        ]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/items/{$item->id}/use", [
                'tree_id' => $tree->id,
            ])
            ->assertStatus(200)
            ->assertJsonPath('health', 100);
    }

    // 6. No permitir usar objetos en árboles que terminaron su ciclo.
    public function test_user_cannot_use_item_on_inactive_trees(): void
    {
        $user = User::factory()->create();
        $item = $this->createHealingItem();

        Inventory::factory()->create([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 3,
        ]);

        foreach (['DEAD', 'MATURE', 'HARVESTED'] as $status) {
            $tree = Tree::factory()->create([
                'user_id' => $user->id,
                'status' => $status,
                'health' => 60,
            ]);

            $this->actingAs($user, 'sanctum')
                ->postJson("/api/items/{$item->id}/use", [
                    'tree_id' => $tree->id,
                ])
                ->assertStatus(409);

            $tree->refresh();

            $this->assertEquals(60, $tree->health);
        }
    }

    // 7. Los invitados no pueden utilizar objetos.
    public function test_guest_cannot_use_items(): void
    {
        $user = User::factory()->create();
        $item = $this->createHealingItem();

        $tree = Tree::factory()->create([
            'user_id' => $user->id,
        ]);

        $this->postJson("/api/items/{$item->id}/use", [
            'tree_id' => $tree->id,
        ])->assertStatus(401);
    }

    // 8. No consumir objetos con efectos no implementados.
    public function test_user_cannot_use_unsupported_item_effect(): void
    {
        $user = User::factory()->create();

        $item = Item::factory()->create([
            'effect_type' => 'example',
        ]);

        $tree = Tree::factory()->create([
            'user_id' => $user->id,
            'health' => 60,
        ]);

        $inventory = Inventory::factory()->create([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 2,
        ]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/items/{$item->id}/use", [
                'tree_id' => $tree->id,
            ])
            ->assertStatus(422);

        $tree->refresh();
        $inventory->refresh();

        $this->assertEquals(60, $tree->health);
        $this->assertEquals(2, $inventory->quantity);
    }

    // 9. No consumir objetos cuando la cantidad es cero.
    public function test_user_cannot_use_item_with_zero_quantity(): void
    {
        $user = User::factory()->create();
        $item = $this->createHealingItem();

        $tree = Tree::factory()->create([
            'user_id' => $user->id,
            'health' => 60,
        ]);

        $inventory = Inventory::factory()->create([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 0,
        ]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/items/{$item->id}/use", [
                'tree_id' => $tree->id,
            ])
            ->assertStatus(409);

        $tree->refresh();
        $inventory->refresh();

        $this->assertEquals(60, $tree->health);
        $this->assertEquals(0, $inventory->quantity);
    }

    // 10. No permitir usar curaciones con duración temporal.
    public function test_user_cannot_use_healing_item_with_duration(): void
    {
        $user = User::factory()->create();

        $item = Item::factory()->create([
            'effect_type' => 'heal',
            'duration_minutes' => 30,
        ]);

        $tree = Tree::factory()->create([
            'user_id' => $user->id,
            'health' => 60,
        ]);

        $inventory = Inventory::factory()->create([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 2,
        ]);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/items/{$item->id}/use", [
                'tree_id' => $tree->id,
            ])
            ->assertStatus(422);

        $tree->refresh();
        $inventory->refresh();

        $this->assertEquals(60, $tree->health);
        $this->assertEquals(2, $inventory->quantity);
    }
}
