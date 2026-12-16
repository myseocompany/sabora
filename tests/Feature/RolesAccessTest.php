<?php

namespace Tests\Feature;

use App\Domain\Kitchen\KitchenService;
use App\Domain\Order\OrderService;
use App\Enums\OrderType;
use App\Enums\RoleSlug;
use App\Models\KitchenTicket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolesAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_role_lands_on_its_own_screen_and_sees_only_what_it_needs(): void
    {
        $a = $this->makeTenant('Restaurante A');

        $waiter = $this->makeUserWithRole($a, RoleSlug::Waiter);
        $cook = $this->makeUserWithRole($a, RoleSlug::Kitchen);
        $cashier = $this->makeUserWithRole($a, RoleSlug::Cashier);

        $this->assertSame('web.orders.index', $waiter->homeRoute());
        $this->assertSame('web.kitchen.index', $cook->homeRoute());
        $this->assertSame('web.orders.index', $cashier->homeRoute());
        $this->assertSame('web.dashboard', $a['admin']->homeRoute());

        $this->actingAs($cook)->get('/app/kitchen')->assertOk()->assertSee('Cocina');
        $this->actingAs($cook)->get('/app/orders')->assertForbidden();
        $this->actingAs($cook)->get('/app')->assertRedirect(route('web.kitchen.index'));
        $this->actingAs($waiter)->get('/app/kitchen')->assertForbidden();
        $this->actingAs($waiter)->get('/app/orders')->assertOk();
        $this->actingAs($waiter)->get('/app/products')->assertForbidden();
        $this->actingAs($cashier)->get('/app/orders')->assertOk();
        $this->actingAs($a['admin'])->get('/app/kitchen')->assertOk();
    }

    public function test_kitchen_cannot_create_orders_or_charge_and_waiter_cannot_change_kitchen_state(): void
    {
        $a = $this->makeTenant('Restaurante A');
        $cook = $this->makeUserWithRole($a, RoleSlug::Kitchen);
        $waiter = $this->makeUserWithRole($a, RoleSlug::Waiter);

        $this->asTenant($a);
        $order = app(OrderService::class)->open(OrderType::Table, $a['branch']->id, $a['table']);
        app(OrderService::class)->addItem($order, $a['product'], 1);
        $ticket = app(KitchenService::class)->send($order);

        $this->actingAs($cook)->post('/app/orders', ['table_id' => $a['table']->id])->assertForbidden();
        $this->actingAs($cook)->post("/app/orders/{$order->id}/charge", ['method' => 'efectivo'])->assertForbidden();
        $this->actingAs($waiter)->postJson("/app/kitchen/tickets/{$ticket->id}/status", ['status' => 'en_preparacion'])->assertForbidden();
        $this->actingAs($waiter)->post("/app/orders/{$order->id}/charge", ['method' => 'efectivo'])->assertForbidden();
        $this->actingAs($waiter)->post("/app/orders/{$order->id}/items/{$order->items()->first()->id}/cancel", ['reason' => 'prueba'])->assertForbidden();

        $this->actingAs($cook)->postJson("/app/kitchen/tickets/{$ticket->id}/status", ['status' => 'en_preparacion'])
            ->assertOk()->assertJsonPath('status', 'en_preparacion');
        $this->actingAs($cook)->postJson("/app/kitchen/tickets/{$ticket->id}/status", ['status' => 'entregado'])->assertUnprocessable();
    }

    public function test_kitchen_feed_endpoint_is_tenant_scoped_and_returns_unchanged_marker(): void
    {
        $a = $this->makeTenant('Restaurante A');
        $b = $this->makeTenant('Restaurante B');
        $cookB = $this->makeUserWithRole($b, RoleSlug::Kitchen);

        $this->asTenant($a);
        $order = app(OrderService::class)->open(OrderType::Takeaway, $a['branch']->id, null, null, ['customer_name' => 'Juan']);
        app(OrderService::class)->addItem($order, $a['product'], 2, 'bien cocido');
        $ticket = app(KitchenService::class)->send($order);

        $cookA = $this->makeUserWithRole($a, RoleSlug::Kitchen);
        $feed = $this->actingAs($cookA)->getJson('/app/kitchen/feed')->assertOk();
        $feed->assertJsonPath('changed', true)->assertJsonPath('tickets.0.label', 'Para llevar · Juan')->assertJsonPath('tickets.0.items.0.note', 'bien cocido');

        $version = $feed->json('version');
        $this->actingAs($cookA)->getJson('/app/kitchen/feed?v='.$version)
            ->assertOk()->assertJsonPath('changed', false)->assertJsonMissing(['tickets']);

        // Otro restaurante no ve la comanda ni puede cambiarla.
        $this->actingAs($cookB)->getJson('/app/kitchen/feed')->assertOk()->assertJsonCount(0, 'tickets');
        $this->actingAs($cookB)->postJson("/app/kitchen/tickets/{$ticket->id}/status", ['status' => 'en_preparacion'])->assertNotFound();
    }

    public function test_web_flow_creates_quick_order_sends_to_kitchen_and_renders_the_pos(): void
    {
        $a = $this->makeTenant('Restaurante A');
        $waiter = $this->makeUserWithRole($a, RoleSlug::Waiter);

        $this->actingAs($waiter)->post('/app/orders/quick', ['type' => 'domicilio', 'customer_name' => 'Ana'])
            ->assertSessionHasErrors(['customer_phone', 'delivery_address']);

        $response = $this->actingAs($waiter)->post('/app/orders/quick', [
            'type' => 'domicilio', 'customer_name' => 'Ana', 'customer_phone' => '3001112233',
            'delivery_address' => 'Calle 1 #2-3', 'delivery_fee' => 3000,
        ]);
        $order = \App\Models\Order::query()->firstOrFail();
        $response->assertRedirect(route('web.orders.index', ['order' => $order->id]));

        $this->actingAs($waiter)->post("/app/orders/{$order->id}/items", ['product_id' => $a['product']->id, 'qty' => 2, 'note' => 'sin salsa'])->assertSessionHasNoErrors();

        $this->actingAs($waiter)->get('/app/orders?order='.$order->id)
            ->assertOk()->assertSee('Enviar a cocina (2)', false)->assertSee('Calle 1 #2-3')->assertSee('sin salsa')->assertSee('Domicilio');

        $this->actingAs($waiter)->post("/app/orders/{$order->id}/send-to-kitchen")->assertSessionHasNoErrors();
        $this->actingAs($waiter)->post("/app/orders/{$order->id}/send-to-kitchen")->assertSessionHasErrors('order');
        $this->assertSame(1, KitchenTicket::query()->count());

        $this->actingAs($waiter)->get('/app/orders?order='.$order->id)->assertSee('Todo enviado a cocina');
        $this->actingAs($waiter)->get('/app/orders')->assertOk()->assertSee('Domicilio · Ana');
        $this->actingAs($waiter)->post("/app/orders/{$order->id}/delivery", ['status' => 'despachado'])->assertSessionHasNoErrors();
        $this->assertSame('despachado', $order->refresh()->delivery_status->value);
    }

    public function test_pwa_manifest_and_kitchen_screen_expose_the_expected_features(): void
    {
        $a = $this->makeTenant('Restaurante A');

        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true);
        $this->assertSame('standalone', $manifest['display']);

        $this->actingAs($this->makeUserWithRole($a, RoleSlug::Kitchen))->get('/app/kitchen')
            ->assertOk()
            ->assertSee('Activar sonido')
            ->assertSee('Pantalla completa')
            ->assertSee('Sin conexión')
            ->assertSee('manifest.webmanifest', false);
    }

    public function test_assignable_roles_can_be_created_from_the_users_screen(): void
    {
        $a = $this->makeTenant('Restaurante A');

        $this->actingAs($a['admin'])->post('/app/users', [
            'name' => 'Cocinero', 'email' => 'cocinero@example.test', 'password' => 'una-clave-larga', 'role' => 'cocina',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(\App\Models\User::query()->where('email', 'cocinero@example.test')->firstOrFail()->hasRole('cocina'));

        $this->actingAs($a['admin'])->post('/app/users', [
            'name' => 'X', 'email' => 'x@example.test', 'password' => 'una-clave-larga', 'role' => 'super_admin',
        ])->assertSessionHasErrors('role');
    }
}
