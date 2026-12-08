<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_new_order_starts_as_pending_with_a_history_entry(): void
    {
        $order = $this->createOrder();

        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertDatabaseCount('order_status_histories', 1);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'from_status' => null,
            'to_status' => 'pending',
        ]);
    }

    public function test_it_changes_the_status_and_records_the_history(): void
    {
        $order = $this->createOrder();

        app(OrderService::class)->changeStatus($order, OrderStatus::Paid, 'Payment approved.');

        $this->assertSame(OrderStatus::Paid, $order->refresh()->status);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'from_status' => 'pending',
            'to_status' => 'paid',
            'reason' => 'Payment approved.',
        ]);
    }

    public function test_it_rejects_a_transition_that_is_not_allowed(): void
    {
        $order = $this->createOrder();

        try {
            app(OrderService::class)->changeStatus($order, OrderStatus::Shipped);
            $this->fail('The transition from pending to shipped should not be allowed.');
        } catch (DomainException) {
            $this->assertSame(OrderStatus::Pending, $order->refresh()->status);
            $this->assertDatabaseCount('order_status_histories', 1);
        }
    }

    private function createOrder(): Order
    {
        $product = Product::factory()->create(['stock_quantity' => 5]);

        return app(OrderService::class)->create(Customer::factory()->create(), [
            ['product_id' => $product->id, 'quantity' => 1],
        ]);
    }
}
