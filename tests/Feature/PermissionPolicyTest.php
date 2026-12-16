<?php

namespace Tests\Feature;

use App\Models\DiningTable;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PermissionPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_team_member_cannot_charge_order_without_permission(): void
    {
        $this->seed(DatabaseSeeder::class);

        $teamMember = User::query()->where('email', 'team@sabora.test')->firstOrFail();
        Sanctum::actingAs($teamMember);
        $table = DiningTable::query()->firstOrFail();
        $product = Product::query()->firstOrFail();

        $orderId = $this->postJson('/api/orders', [
            'branch_id' => $table->branch_id,
            'table_id' => $table->id,
        ])
            ->assertCreated()
            ->json('id');

        $this->postJson("/api/orders/{$orderId}/items", [
            'product_id' => $product->id,
            'qty' => 1,
        ])
            ->assertOk();

        $this->postJson("/api/orders/{$orderId}/charge", [
            'method' => 'nequi',
        ])
            ->assertForbidden();
    }
}
