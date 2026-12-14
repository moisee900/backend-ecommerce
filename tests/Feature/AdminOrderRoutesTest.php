<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\Admin\OrderController;
use Tests\TestCase;

class AdminOrderRoutesTest extends TestCase
{
    public function test_admin_orders_route_targets_a_defined_controller_method(): void
    {
        $route = app('router')->getRoutes()->match(request()->create('/api/admin/orders', 'GET'));
        $action = $route->getAction();

        $this->assertSame(OrderController::class . '@adminOrders', $action['controller'] ?? null);
        $this->assertTrue(method_exists(OrderController::class, 'adminOrders'));
    }
}
