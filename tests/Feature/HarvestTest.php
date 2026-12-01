<?php

namespace Tests\Feature;

use App\Models\SeedType;
use App\Models\Tree;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class HarvestTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_harvest_a_mature_tree_and_receive_coins(): void
    {
        $user = User::factory()->create(['coins' => 0]);

        Sanctum::actingAs($user);

        $seedType = SeedType::factory()->create([
            'harvest_reward' => 50,
        ]);

        $tree = Tree::factory()->create([
            'user_id' => $user->id,
            'seed_type_id' => $seedType->id,
            'status' => 'MATURE',
        ]);

        $response = $this->postJson("/api/trees/{$tree->id}/harvest");

        $response->assertStatus(200)
            ->assertJsonPath('coins_earned', 50)
            ->assertJsonPath('coins_balance', 50);

        $this->assertDatabaseHas('trees', [
            'id' => $tree->id,
            'status' => 'HARVESTED',
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'coins' => 50,
        ]);
    }

    public function test_user_cannot_harvest_a_tree_that_is_not_mature(): void
    {
        $user = User::factory()->create(['coins' => 0]);

        Sanctum::actingAs($user);

        $tree = Tree::factory()->create([
            'user_id' => $user->id,
            'status' => 'ACTIVE',
        ]);

        $response = $this->postJson("/api/trees/{$tree->id}/harvest");

        $response->assertStatus(409);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'coins' => 0,
        ]);
    }

    public function test_user_cannot_harvest_another_users_tree(): void
    {
        $user = User::factory()->create();
        $anotherUser = User::factory()->create();

        Sanctum::actingAs($user);

        $tree = Tree::factory()->create([
            'user_id' => $anotherUser->id,
            'status' => 'MATURE',
        ]);

        $response = $this->postJson("/api/trees/{$tree->id}/harvest");

        $response->assertStatus(403);
    }

    public function test_user_cannot_harvest_the_same_tree_twice(): void
    {
        $user = User::factory()->create(['coins' => 0]);

        Sanctum::actingAs($user);

        $seedType = SeedType::factory()->create([
            'harvest_reward' => 50,
        ]);

        $tree = Tree::factory()->create([
            'user_id' => $user->id,
            'seed_type_id' => $seedType->id,
            'status' => 'MATURE',
        ]);

        $this->postJson("/api/trees/{$tree->id}/harvest")
            ->assertStatus(200);

        $this->postJson("/api/trees/{$tree->id}/harvest")
            ->assertStatus(409);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'coins' => 50,
        ]);
    }

    public function test_guest_cannot_harvest_a_tree(): void
    {
        $tree = Tree::factory()->create([
            'status' => 'MATURE',
        ]);

        $response = $this->postJson("/api/trees/{$tree->id}/harvest");

        $response->assertStatus(401);
    }
}
