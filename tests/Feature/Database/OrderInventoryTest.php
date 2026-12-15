<?php

namespace Tests\Feature\Database;

use App\Models\InventoryTransaction;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\InventoryService;
use App\Services\OrderService;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class OrderInventoryTest extends DatabaseTestCase
{
    public function test_place_order_snapshots_product_variant_and_totals(): void
    {
        ['product' => $product, 'variant' => $variant] = $this->sellableVariant(stock: 10, variantPrice: 500000);
        $paymentMethod = $this->makePaymentMethod('cod');

        $order = $this->placeOrder($variant, 2, ['payment_method_id' => $paymentMethod->id]);

        $this->assertSame('1000000.00', $order->subtotal);
        $this->assertSame('0.00', $order->discount_total);
        $this->assertSame('35000.00', $order->shipping_fee);
        $this->assertSame('1035000.00', $order->grand_total);
        $this->assertSame('pending', $order->order_status);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertNotEmpty($order->order_number);

        $item = $order->items->first();
        $this->assertSame($product->name, $item->product_name_snapshot);
        $this->assertSame($variant->sku, $item->sku_snapshot);
        $this->assertSame('Beige', $item->color_name_snapshot);
        $this->assertSame('M', $item->size_name_snapshot);
        $this->assertSame('500000.00', $item->unit_price);
        $this->assertSame(2, $item->quantity);
        $this->assertSame('1000000.00', $item->line_total);

        // Sửa catalog sau khi đặt: snapshot và tổng đơn không đổi.
        $originalSku = $variant->sku;
        $product->update(['name' => 'Tên đã đổi', 'price' => 9999999]);
        $variant->update(['sku' => 'VDN-SKU-DA-DOI', 'price' => 9999999]);
        $variant->color->update(['name' => 'Màu đã đổi']);
        $variant->size->update(['name' => 'XXL']);

        $itemAfter = OrderItem::findOrFail($item->id);
        $this->assertSame('Áo Khoác Trench Dáng Dài', $itemAfter->product_name_snapshot);
        $this->assertSame($originalSku, $itemAfter->sku_snapshot);
        $this->assertSame('Beige', $itemAfter->color_name_snapshot);
        $this->assertSame('M', $itemAfter->size_name_snapshot);
        $this->assertSame('500000.00', $itemAfter->unit_price);
        $this->assertSame('1035000.00', $order->fresh()->grand_total);
    }

    public function test_order_number_is_unique(): void
    {
        ['variant' => $variant] = $this->sellableVariant(stock: 10);
        $first = $this->placeOrder($variant, 1);
        $second = $this->placeOrder($variant, 1);
        $this->assertNotSame($first->order_number, $second->order_number);

        $this->expectException(QueryException::class);
        Order::create([
            'order_number' => $first->order_number,
            'customer_name' => 'Trùng mã',
            'customer_phone' => '0900000000',
            'order_status' => 'pending',
            'payment_status' => 'unpaid',
            'fulfillment_status' => 'unfulfilled',
            'grand_total' => 0,
        ]);
    }

    public function test_place_order_reserves_stock_and_writes_ledger(): void
    {
        ['warehouse' => $warehouse, 'variant' => $variant] = $this->sellableVariant(stock: 10);

        $order = $this->placeOrder($variant, 3);

        $inventory = $this->freshInventory($variant, $warehouse);
        $this->assertSame(10, $inventory->quantity_on_hand);
        $this->assertSame(3, $inventory->quantity_reserved);
        $this->assertSame(7, $inventory->quantity_available);

        $tx = InventoryTransaction::where('transaction_type', InventoryService::TYPE_ORDER_RESERVED)->firstOrFail();
        $this->assertSame(-3, $tx->quantity_change);
        $this->assertSame(10, $tx->quantity_before);
        $this->assertSame(7, $tx->quantity_after);
        $this->assertSame(Order::class, $tx->reference_type);
        $this->assertSame($order->id, $tx->reference_id);
    }

    public function test_ordering_more_than_available_is_rejected_and_rolled_back(): void
    {
        ['warehouse' => $warehouse, 'variant' => $variant] = $this->sellableVariant(stock: 2);

        try {
            $this->placeOrder($variant, 3);
            $this->fail('Đặt vượt tồn phải bị chặn');
        } catch (DomainException) {
            // Không có đơn dở dang, không giữ chỗ, không sổ cái giữ chỗ.
            $this->assertSame(0, Order::count());
            $this->assertSame(0, OrderItem::count());
            $inventory = $this->freshInventory($variant, $warehouse);
            $this->assertSame(2, $inventory->quantity_on_hand);
            $this->assertSame(0, $inventory->quantity_reserved);
            $this->assertSame(2, $inventory->quantity_available);
            $this->assertSame(0, InventoryTransaction::where('transaction_type', InventoryService::TYPE_ORDER_RESERVED)->count());
        }
    }

    public function test_cancel_order_releases_reservation_exactly_once(): void
    {
        ['warehouse' => $warehouse, 'variant' => $variant] = $this->sellableVariant(stock: 10);
        $order = $this->placeOrder($variant, 3);
        $service = app(OrderService::class);

        $cancelled = $service->cancelOrder($order, null, 'Khách đổi ý');
        $this->assertSame('cancelled', $cancelled->order_status);
        $inventory = $this->freshInventory($variant, $warehouse);
        $this->assertSame(10, $inventory->quantity_on_hand);
        $this->assertSame(0, $inventory->quantity_reserved);
        $this->assertSame(10, $inventory->quantity_available);
        $this->assertSame(1, InventoryTransaction::where('transaction_type', InventoryService::TYPE_ORDER_RELEASED)->count());

        // Hủy lần hai: throw, không giải phóng thêm, tồn không âm/vượt.
        try {
            $service->cancelOrder($order);
            $this->fail('Hủy lần hai phải throw');
        } catch (DomainException) {
            $inventory = $this->freshInventory($variant, $warehouse);
            $this->assertSame(0, $inventory->quantity_reserved);
            $this->assertSame(10, $inventory->quantity_available);
            $this->assertSame(1, InventoryTransaction::where('transaction_type', InventoryService::TYPE_ORDER_RELEASED)->count());
        }
    }

    public function test_release_more_than_reserved_is_rejected(): void
    {
        ['warehouse' => $warehouse, 'variant' => $variant] = $this->sellableVariant(stock: 5);

        $this->expectException(DomainException::class);
        app(InventoryService::class)->release($variant->id, 1, $warehouse->id);
    }

    public function test_delivered_order_fulfills_stock_once_and_completion_does_not_refulfill(): void
    {
        ['warehouse' => $warehouse, 'variant' => $variant] = $this->sellableVariant(stock: 10);
        $order = $this->placeOrder($variant, 3);
        $service = app(OrderService::class);
        $service->confirmOrder($order);

        $delivered = $service->markDelivered($order);
        $this->assertSame('delivered', $delivered->order_status);
        $this->assertSame('fulfilled', $delivered->fulfillment_status);
        $inventory = $this->freshInventory($variant, $warehouse);
        $this->assertSame(7, $inventory->quantity_on_hand);
        $this->assertSame(0, $inventory->quantity_reserved);
        $this->assertSame(7, $inventory->quantity_available);
        $this->assertSame(1, InventoryTransaction::where('transaction_type', InventoryService::TYPE_ORDER_FULFILLED)->count());

        $completed = $service->completeOrder($order);
        $this->assertSame('completed', $completed->order_status);
        $inventory = $this->freshInventory($variant, $warehouse);
        $this->assertSame(7, $inventory->quantity_on_hand, 'Hoàn thành không trừ kho lần hai');
        $this->assertSame(1, InventoryTransaction::where('transaction_type', InventoryService::TYPE_ORDER_FULFILLED)->count());

        // Giao lại / fulfill trực tiếp lần nữa đều bị chặn.
        try {
            $service->markDelivered($order);
            $this->fail('markDelivered lần hai phải throw');
        } catch (DomainException) {
            $this->assertSame(7, $this->freshInventory($variant, $warehouse)->quantity_on_hand);
        }
        $this->expectException(DomainException::class);
        app(InventoryService::class)->fulfill($variant->id, 3, $warehouse->id);
    }

    public function test_reserving_almost_all_stock_blocks_the_next_reservation(): void
    {
        // Mô phỏng hai giao dịch tranh cùng biến thể (tuần tự hoá bởi
        // lockForUpdate): đơn đầu giữ gần hết, đơn sau bị chặn, không bán vượt.
        // Kiểm chứng song song 2 process thật: xem docs/database/08-seeders-testing.md.
        ['warehouse' => $warehouse, 'variant' => $variant] = $this->sellableVariant(stock: 5);

        $this->placeOrder($variant, 5);
        $inventory = $this->freshInventory($variant, $warehouse);
        $this->assertSame(5, $inventory->quantity_reserved);
        $this->assertSame(0, $inventory->quantity_available);

        try {
            $this->placeOrder($variant, 1);
            $this->fail('Đơn thứ hai vượt tồn khả dụng phải bị chặn');
        } catch (DomainException) {
            $this->assertSame(1, Order::count());
            $inventory = $this->freshInventory($variant, $warehouse);
            $this->assertSame(5, $inventory->quantity_on_hand);
            $this->assertSame(5, $inventory->quantity_reserved);
            $this->assertSame(0, $inventory->quantity_available);
        }

        // Reserve trực tiếp qua InventoryService cũng bị chặn tương tự.
        $this->expectException(DomainException::class);
        app(InventoryService::class)->reserve($variant->id, 1, $warehouse->id);
    }

    public function test_inventory_never_goes_negative_via_direct_update(): void
    {
        ['warehouse' => $warehouse, 'variant' => $variant] = $this->sellableVariant(stock: 5);
        $inventory = $this->freshInventory($variant, $warehouse);

        try {
            DB::table('inventory')->where('id', $inventory->id)
                ->update(['quantity_on_hand' => 2, 'quantity_reserved' => 5]);
            $this->fail('CHECK reserved <= on_hand phải chặn');
        } catch (QueryException) {
            $inventory = $this->freshInventory($variant, $warehouse);
            $this->assertSame(5, $inventory->quantity_on_hand);
            $this->assertSame(0, $inventory->quantity_reserved);
            $this->assertGreaterThanOrEqual(0, $inventory->quantity_available);
        }
    }
}
