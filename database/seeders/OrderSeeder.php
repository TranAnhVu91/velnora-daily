<?php

namespace Database\Seeders;

use App\Models\CustomerAddress;
use App\Models\InventoryTransaction;
use App\Models\Order;
use App\Models\OrderNote;
use App\Models\PaymentTransaction;
use App\Models\ProductVariant;
use App\Models\Shipment;
use App\Models\ShipmentHistory;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\InventoryService;
use App\Services\OrderService;
use App\Services\PaymentService;
use Carbon\Carbon;
use Database\Seeders\Concerns\GuardsSampleData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Đúng 10 đơn mẫu ORD-202612-0001..0010, tạo qua OrderService /
 * PaymentService / InventoryService để snapshot, giữ tồn, lịch sử
 * trạng thái, thanh toán và vận chuyển nhất quán:
 *
 *   pending x2, confirmed x2, processing x2, shipping x1,
 *   delivered x2, cancelled x1.
 *
 * Mỗi đơn 1–5 dòng snapshot đầy đủ, địa chỉ snapshot, tổng
 * grand_total = subtotal - discount_total + shipping_fee + tax_total.
 * 5 mã giảm giá được dùng đúng 1 lần (WELCOME10, FASHION15,
 * NEWUSER50, SUMMER20, FREESHIP). COD thu tiền khi giao; đơn hủy
 * không có vận đơn active và không giao thành công.
 * Seed lại bỏ qua đơn đã có theo order_number — không tạo thêm,
 * không ghi đè giao dịch/tồn kho.
 *
 * Điều kiện tiên quyết: Admin/Customer/Catalog/Inventory/
 * PaymentShipping/Coupon seeders.
 */
class OrderSeeder extends Seeder
{
    use GuardsSampleData;

    public function run(): void
    {
        $this->guardSampleData();

        $orders = app(OrderService::class);
        $payments = app(PaymentService::class);
        $adminId = User::where('email', 'admin@example.com')->value('id');
        $warehouse = Warehouse::where('is_default', true)->first() ?? Warehouse::orderBy('id')->first();
        if (! $warehouse) {
            throw new RuntimeException('Chưa có kho hàng. Hãy chạy WarehouseSeeder + InventorySeeder trước OrderSeeder.');
        }

        $variantId = function (string $sku): int {
            $id = ProductVariant::where('sku', $sku)->value('id');
            if (! $id) {
                throw new RuntimeException("Thiếu biến thể {$sku}. Hãy chạy ProductSeeder + InventorySeeder trước OrderSeeder.");
            }
            return (int) $id;
        };
        $customer = function (int $n): User {
            $user = User::where('email', sprintf('khach%02d@example.com', $n))->first();
            if (! $user) {
                throw new RuntimeException("Thiếu khách mẫu {$n}. Hãy chạy CustomerSeeder trước OrderSeeder.");
            }
            return $user;
        };
        $addressOf = function (User $user): array {
            $address = CustomerAddress::where('user_id', $user->id)->where('is_default', true)->firstOrFail();
            return [
                'recipient_name' => $address->recipient_name, 'phone' => $address->phone,
                'email' => $user->email, 'province' => $address->province,
                'district' => $address->district, 'ward' => $address->ward,
                'address_line' => $address->address_line, 'country_code' => 'VN',
            ];
        };
        $place = function (string $number, User $user, array $items, string $paymentCode, string $shippingCode, ?string $coupon, string $placedAt, bool $billing = false) use ($orders, $variantId, $addressOf): ?Order {
            if (Order::where('order_number', $number)->exists()) {
                return null; // Idempotent.
            }
            $payload = [
                'order_number' => $number, 'user_id' => $user->id,
                'customer_name' => $user->name, 'customer_phone' => $user->phone,
                'customer_email' => $user->email,
                'items' => array_map(fn ($item) => ['product_variant_id' => $variantId($item[0]), 'quantity' => $item[1]], $items),
                'payment_method_code' => $paymentCode, 'shipping_method_code' => $shippingCode,
                'shipping_address' => $addressOf($user), 'placed_at' => $placedAt,
            ];
            if ($coupon) {
                $payload['coupon_code'] = $coupon;
            }
            if ($billing) {
                $payload['billing_address'] = $addressOf($user);
            }
            return $orders->placeOrder($payload);
        };
        $prepareShipment = function (Order $order, string $tracking) use ($warehouse, $adminId): void {
            $shipment = Shipment::firstOrCreate(['tracking_number' => $tracking], [
                'order_id' => $order->id, 'shipping_method_id' => $order->shipping_method_id,
                'warehouse_id' => $warehouse->id, 'carrier' => 'Đơn vị vận chuyển dự kiến',
                'shipping_status' => 'pending', 'shipping_fee' => $order->shipping_fee,
                'cod_amount' => $order->payment_status === 'paid' ? 0 : $order->grand_total,
            ]);
            ShipmentHistory::firstOrCreate(
                ['shipment_id' => $shipment->id, 'to_status' => 'pending'],
                ['from_status' => null, 'location' => 'Kho chính VELNORA DAILY', 'note' => 'Đã tạo vận đơn, chờ bàn giao (dự kiến)', 'changed_by' => $adminId]
            );
        };
        $note = function (Order $order, string $text) use ($adminId): void {
            OrderNote::firstOrCreate(['order_id' => $order->id, 'note' => $text], ['user_id' => $adminId, 'is_internal' => true]);
        };

        // 1) Pending — COD, WELCOME10.
        if ($order = $place('ORD-202612-0001', $customer(1), [['VDN-P06-WHT-M', 1], ['VDN-P27-CRM-S', 1]], 'cod', 'standard', 'WELCOME10', '2026-12-13 10:15:00')) {
            $this->backdate($order, '2026-12-13 10:15:00');
        }

        // 2) Pending — chuyển khoản đang chờ, giao tiết kiệm.
        if ($order = $place('ORD-202612-0002', $customer(2), [['VDN-P02-BEI-M', 1]], 'bank_transfer', 'economy', null, '2026-12-13 11:20:00', billing: true)) {
            $payments->recordGatewayTransaction($order->payments()->firstOrFail(), 'bank_transfer', 'SEED-PAY-202612-0002', $order->grand_total, 'pending', 'payment', ['source' => 'seed', 'note' => 'Chờ khách chuyển khoản (dự kiến)']);
            $this->backdate($order, '2026-12-13 11:20:00');
        }

        // 3) Confirmed — cổng trực tuyến đang xử lý, FASHION15, giao nhanh.
        if ($order = $place('ORD-202612-0003', $customer(3), [['VDN-P16-BEI-M', 1], ['VDN-P21-BLK-M', 1]], 'online_gateway', 'express', 'FASHION15', '2026-12-12 09:30:00', billing: true)) {
            $orders->confirmOrder($order, $adminId);
            $payments->recordGatewayTransaction($order->payments()->firstOrFail(), 'online_gateway', 'SEED-PAY-202612-0003', $order->grand_total, 'processing', 'payment', ['source' => 'seed', 'note' => 'Cổng thanh toán đang xử lý (dự kiến)']);
            $this->backdate($order, '2026-12-12 09:30:00');
        }

        // 4) Confirmed — thẻ thanh toán thất bại (chờ thanh toán lại), NEWUSER50.
        if ($order = $place('ORD-202612-0004', $customer(4), [['VDN-P13-IVO-M', 1]], 'card', 'standard', 'NEWUSER50', '2026-12-12 14:05:00', billing: true)) {
            $orders->confirmOrder($order, $adminId);
            $payments->recordGatewayTransaction($order->payments()->firstOrFail(), 'card_gateway', 'SEED-PAY-202612-0004', $order->grand_total, 'failed', 'payment', ['source' => 'seed', 'note' => 'Thanh toán thẻ thất bại (dự kiến), không lưu dữ liệu thẻ']);
            $note($order, 'Thanh toán thẻ thất bại, đã liên hệ khách thanh toán lại (mẫu).');
            $this->backdate($order, '2026-12-12 14:05:00');
        }

        // 5) Processing — chuyển khoản đã thanh toán, đang đóng gói.
        if ($order = $place('ORD-202612-0005', $customer(5), [['VDN-P01-BEI-M', 1], ['VDN-P07-TAU-M', 1]], 'bank_transfer', 'standard', null, '2026-12-11 08:45:00', billing: true)) {
            $orders->confirmOrder($order, $adminId);
            $orders->startProcessing($order, $adminId);
            $payments->recordGatewayTransaction($order->payments()->firstOrFail(), 'bank_transfer', 'SEED-PAY-202612-0005', $order->grand_total, 'success', 'payment', ['source' => 'seed', 'note' => 'Đã đối soát chuyển khoản (dự kiến)']);
            $prepareShipment($order->refresh(), 'VDNTRACK2026120005');
            $note($order, 'Đã thanh toán chuyển khoản, đang đóng gói (mẫu).');
            $this->backdate($order, '2026-12-11 08:45:00');
        }

        // 6) Processing — COD, SUMMER20, giao tiết kiệm.
        if ($order = $place('ORD-202612-0006', $customer(6), [['VDN-P11-IVO-M', 1]], 'cod', 'economy', 'SUMMER20', '2026-12-11 16:40:00')) {
            $orders->confirmOrder($order, $adminId);
            $orders->startProcessing($order, $adminId);
            $prepareShipment($order->refresh(), 'VDNTRACK2026120006');
            $this->backdate($order, '2026-12-11 16:40:00');
        }

        // 7) Shipping — COD thu khi giao, FREESHIP.
        if ($order = $place('ORD-202612-0007', $customer(7), [['MST-P15-CRM-M', 1], ['VDN-P27-TAU-S', 1]], 'cod', 'standard', 'FREESHIP', '2026-12-10 10:00:00')) {
            $orders->confirmOrder($order, $adminId);
            $orders->startProcessing($order, $adminId);
            $prepareShipment($order->refresh(), 'VDNTRACK2026120007');
            $orders->markShipped($order, $adminId, ['tracking_number' => 'VDNTRACK2026120007', 'carrier' => 'Đơn vị vận chuyển dự kiến']);
            $note($order, 'COD: thu tiền khi giao hàng (mẫu).');
            $this->backdate($order, '2026-12-10 10:00:00');
        }

        // 8) Delivered — COD đã thu tiền khi giao, 3 dòng hàng.
        if ($order = $place('ORD-202612-0008', $customer(8), [['VDN-P04-CRM-M', 1], ['VDN-P10-BEI-M', 1], ['VDN-P06-BEI-S', 1]], 'cod', 'standard', null, '2026-12-05 09:10:00')) {
            $orders->confirmOrder($order, $adminId);
            $orders->startProcessing($order, $adminId);
            $prepareShipment($order->refresh(), 'VDNTRACK2026120008');
            $orders->markShipped($order, $adminId, ['tracking_number' => 'VDNTRACK2026120008', 'carrier' => 'Đơn vị vận chuyển dự kiến']);
            // COD: markDelivered tự ghi nhận đã thu tiền (payment paid).
            $orders->markDelivered($order, $adminId);
            $payment = $order->payments()->firstOrFail();
            PaymentTransaction::firstOrCreate(
                ['gateway' => 'cod', 'gateway_transaction_id' => 'SEED-PAY-202612-0008'],
                [
                    'payment_id' => $payment->id, 'transaction_type' => 'payment',
                    'status' => 'success', 'amount' => $order->grand_total, 'currency' => 'VND',
                    'raw_payload' => ['source' => 'seed', 'note' => 'COD thu tiền khi giao (mẫu)'],
                    'processed_at' => '2026-12-08 15:00:00',
                ]
            );
            $payment->forceFill(['gateway' => 'cod', 'gateway_transaction_id' => 'SEED-PAY-202612-0008'])->save();
            $this->backdate($order, '2026-12-05 09:10:00');
        }

        // Hàng khách trả/đổi size từ đơn 8 nhập lại kho đúng 1 lần (RETURN).
        $delivered = Order::where('order_number', 'ORD-202612-0008')->first();
        if ($delivered && ! InventoryTransaction::where('transaction_type', InventoryService::TYPE_RETURN)
            ->where('reference_type', Order::class)->where('reference_id', $delivered->id)->exists()) {
            app(InventoryService::class)->returnStock(
                $variantId('VDN-P06-BEI-S'), $warehouse->id, 1,
                Order::class, $delivered->id, $adminId,
                'Khách đổi size, nhập lại 1 sản phẩm sau kiểm tra (mẫu)'
            );
        }

        // 9) Delivered — cổng trực tuyến đã thanh toán, giao nhanh.
        if ($order = $place('ORD-202612-0009', $customer(9), [['VDN-P08-BLK-M', 1], ['VDN-P23-BLK-M', 1]], 'online_gateway', 'express', null, '2026-12-06 13:25:00', billing: true)) {
            $orders->confirmOrder($order, $adminId);
            $orders->startProcessing($order, $adminId);
            $payments->recordGatewayTransaction($order->payments()->firstOrFail(), 'online_gateway', 'SEED-PAY-202612-0009', $order->grand_total, 'success', 'payment', ['source' => 'seed', 'note' => 'Cổng thanh toán xác nhận (dự kiến)']);
            $prepareShipment($order->refresh(), 'VDNTRACK2026120009');
            $orders->markShipped($order, $adminId, ['tracking_number' => 'VDNTRACK2026120009', 'carrier' => 'Đơn vị vận chuyển dự kiến']);
            $orders->markDelivered($order, $adminId);
            $this->backdate($order, '2026-12-06 13:25:00');
        }

        // 10) Cancelled — hủy trước khi giao, giải phóng giữ chỗ, không vận đơn.
        if ($order = $place('ORD-202612-0010', $customer(10), [['VDN-P19-CRM-M', 1]], 'cod', 'standard', null, '2026-12-09 15:50:00')) {
            $orders->cancelOrder($order, $customer(10)->id, 'Khách đổi ý, hủy trước khi giao (đơn mẫu)');
            $note($order, 'Đơn đã hủy, tồn giữ chỗ đã giải phóng (mẫu).');
            $this->backdate($order, '2026-12-09 15:50:00');
        }
    }

    /**
     * Đưa timestamp của đơn mẫu về quanh thời điểm đặt hàng để lịch sử
     * trạng thái/vận chuyển/thanh toán đọc theo đúng trình tự.
     * Chỉ chạy ngay khi tạo đơn (seed lại không đụng tới).
     */
    private function backdate(Order $order, string $placedAt): void
    {
        $placed = Carbon::parse($placedAt);
        $order->refresh();

        DB::table('orders')->where('id', $order->id)->update([
            'created_at' => $placed, 'updated_at' => $placed->copy()->addDays(3),
            'cancelled_at' => $order->cancelled_at ? $placed->copy()->addDay() : null,
        ]);
        DB::table('order_items')->where('order_id', $order->id)
            ->update(['created_at' => $placed, 'updated_at' => $placed]);
        DB::table('order_addresses')->where('order_id', $order->id)
            ->update(['created_at' => $placed, 'updated_at' => $placed]);
        DB::table('coupon_usages')->where('order_id', $order->id)
            ->update(['used_at' => $placed, 'created_at' => $placed, 'updated_at' => $placed]);
        DB::table('inventory_transactions')
            ->where('reference_type', Order::class)->where('reference_id', $order->id)
            ->update(['created_at' => $placed]);

        foreach ($order->statusHistories()->orderBy('id')->get() as $i => $history) {
            DB::table('order_status_histories')->where('id', $history->id)
                ->update(['created_at' => $placed->copy()->addHours($i * 6)]);
        }

        $deliveredAt = $placed->copy()->addDays(3)->setTime(15, 0);
        foreach ($order->payments as $payment) {
            DB::table('payments')->where('id', $payment->id)->update([
                'created_at' => $placed, 'updated_at' => $placed->copy()->addDay(),
                'paid_at' => $payment->paid_at
                    ? ($order->order_status === 'delivered' && $payment->gateway === 'cod' ? $deliveredAt : $placed->copy()->addHours(2))
                    : null,
            ]);
            DB::table('payment_transactions')->where('payment_id', $payment->id)->update([
                'created_at' => $placed->copy()->addHours(2),
                'updated_at' => $placed->copy()->addHours(2),
                'processed_at' => $order->order_status === 'delivered' && $payment->gateway === 'cod'
                    ? $deliveredAt : $placed->copy()->addHours(2),
            ]);
        }

        foreach ($order->shipments as $shipment) {
            DB::table('shipments')->where('id', $shipment->id)->update([
                'created_at' => $placed->copy()->addDay(), 'updated_at' => $placed->copy()->addDays(3),
                'shipped_at' => $shipment->shipped_at ? $placed->copy()->addDay()->setTime(9, 0) : null,
                'delivered_at' => $shipment->delivered_at ? $deliveredAt : null,
            ]);
            foreach ($shipment->histories()->orderBy('id')->get() as $i => $history) {
                DB::table('shipment_histories')->where('id', $history->id)
                    ->update(['created_at' => $placed->copy()->addDays($i)->setTime(9, 0)]);
            }
        }
    }
}
