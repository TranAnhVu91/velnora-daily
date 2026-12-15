<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\Admin\Concerns\AuditsAdminActions;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\AdminShipmentIndexRequest;
use App\Http\Requests\Api\V1\Admin\UpdateShipmentRequest;
use App\Http\Resources\Api\V1\AdminShipmentResource;
use App\Models\Order;
use App\Models\Shipment;
use App\Models\ShipmentHistory;
use App\Services\OrderService;
use App\Support\ApiResponse;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Quản trị vận chuyển thủ công (shipping.manage). Chưa tích hợp đơn vị
 * vận chuyển thật: nhân sự cập nhật mã vận đơn/trạng thái bằng tay, mọi
 * thay đổi ghi shipment_histories + audit. Chuyển trạng thái giao hàng
 * đồng bộ máy trạng thái đơn qua OrderService (fulfill tồn, COD paid,
 * giải phóng khi hủy) để không lệch tồn kho/thanh toán.
 */
class ShipmentController extends Controller
{
    use AuditsAdminActions;

    /** Chuyển trạng thái vận đơn hợp lệ (delivered/cancelled là kết thúc). */
    private const TRANSITIONS = [
        'pending' => ['pending', 'shipped', 'cancelled'],
        'shipped' => ['shipped', 'delivered', 'delivery_failed', 'cancelled'],
        'delivery_failed' => ['delivery_failed', 'shipped', 'cancelled'],
        'delivered' => ['delivered'],
        'cancelled' => ['cancelled'],
        'returned' => ['returned'],
    ];

    public function __construct(private readonly OrderService $orders) {}

    public function index(AdminShipmentIndexRequest $request): JsonResponse
    {
        Gate::authorize('viewAny', Shipment::class);
        $data = $request->validated();

        $query = Shipment::query()->with(['method', 'warehouse', 'order']);

        if (! empty($data['shipping_status'])) {
            $query->where('shipping_status', $data['shipping_status']);
        }
        if (! empty($data['method'])) {
            $query->whereHas('method', fn ($q) => $q->where('code', $data['method']));
        }
        if (! empty($data['keyword'])) {
            $keyword = '%'.addcslashes(trim($data['keyword']), '%_\\').'%';
            $query->where(fn ($q) => $q
                ->where('tracking_number', 'like', $keyword)
                ->orWhere('carrier', 'like', $keyword)
                ->orWhereHas('order', fn ($o) => $o->where('order_number', 'like', $keyword)
                    ->orWhere('customer_name', 'like', $keyword)
                    ->orWhere('customer_phone', 'like', $keyword)
                    ->orWhere('customer_email', 'like', $keyword)));
        }
        if (! empty($data['date_from'])) {
            $query->whereDate('created_at', '>=', $data['date_from']);
        }
        if (! empty($data['date_to'])) {
            $query->whereDate('created_at', '<=', $data['date_to']);
        }

        ($data['sort'] ?? 'newest') === 'oldest' ? $query->oldest('id') : $query->latest('id');

        $counts = Shipment::query()
            ->selectRaw('shipping_status, COUNT(*) as total')
            ->groupBy('shipping_status')->pluck('total', 'shipping_status');

        return ApiResponse::success(
            AdminShipmentResource::collection($query->paginate($data['per_page'] ?? 20)),
            'Lấy danh sách vận đơn thành công.',
            200,
            ['status_counts' => $counts],
        );
    }

    public function show(int $shipment): JsonResponse
    {
        $record = $this->find($shipment);
        Gate::authorize('view', $record);

        return ApiResponse::success(
            (new AdminShipmentResource($record))->resolve(),
            'Lấy chi tiết vận đơn thành công.'
        );
    }

    public function update(UpdateShipmentRequest $request, int $shipment): JsonResponse
    {
        $data = $request->validated();
        $record = Shipment::query()->with('order')->findOrFail($shipment);
        Gate::authorize('update', $record);

        $from = $record->shipping_status;
        $to = $data['shipping_status'] ?? $from;
        if (! in_array($to, self::TRANSITIONS[$from] ?? [$from], true)) {
            throw ValidationException::withMessages([
                'shipping_status' => ["Không thể chuyển vận đơn từ {$from} sang {$to}."],
            ]);
        }

        $old = $record->only(['tracking_number', 'carrier', 'shipping_status']);
        $userId = $request->user()->id;

        try {
            DB::transaction(function () use ($record, $data, $from, $to, $userId, $request) {
                $order = Order::query()->whereKey($record->order_id)->lockForUpdate()->firstOrFail();
                $locked = Shipment::query()->whereKey($record->id)->lockForUpdate()->firstOrFail();

                // Đồng bộ máy trạng thái đơn trước (OrderService tự ghi
                // history đơn + vận đơn + fulfill/release tồn khi cần).
                $syncedByOrderService = false;
                if ($to !== $from) {
                    $syncedByOrderService = $this->syncOrderStatus($order, $locked, $from, $to, $data, $userId);
                }

                $locked->refresh();
                if (array_key_exists('tracking_number', $data)) {
                    $locked->tracking_number = $data['tracking_number'] ?: null;
                }
                if (array_key_exists('carrier', $data)) {
                    $locked->carrier = $data['carrier'] ?: null;
                }
                // OrderService cập nhật vận đơn đầu tiên của đơn; nếu vận đơn
                // đang sửa là vận đơn khác, vẫn đồng bộ đúng bản ghi này.
                $needsOwnHistory = $to !== $from && $locked->shipping_status !== $to;
                if ($needsOwnHistory) {
                    $locked->shipping_status = $to;
                    if ($to === 'shipped' && ! $locked->shipped_at) {
                        $locked->shipped_at = now();
                    }
                    if ($to === 'delivered' && ! $locked->delivered_at) {
                        $locked->delivered_at = now();
                    }
                }
                $locked->save();

                if ($needsOwnHistory) {
                    ShipmentHistory::create([
                        'shipment_id' => $locked->id,
                        'from_status' => $from,
                        'to_status' => $to,
                        'location' => $data['location'] ?? null,
                        'note' => $data['note'] ?? 'Cập nhật vận chuyển thủ công',
                        'changed_by' => $userId,
                    ]);
                } elseif ($to === $from && (! empty($data['note']) || ! empty($data['location']))) {
                    ShipmentHistory::create([
                        'shipment_id' => $locked->id,
                        'from_status' => $from,
                        'to_status' => $to,
                        'location' => $data['location'] ?? null,
                        'note' => $data['note'] ?? null,
                        'changed_by' => $userId,
                    ]);
                }
            });
        } catch (DomainException $e) {
            throw ValidationException::withMessages(['shipping_status' => $e->getMessage()]);
        }

        $updated = $this->find($shipment);
        $this->audit($request, 'shipments.updated', $updated, $old,
            $updated->only(['tracking_number', 'carrier', 'shipping_status'])
            + ['note' => $data['note'] ?? null]);

        return ApiResponse::success(
            (new AdminShipmentResource($updated))->resolve(),
            'Đã cập nhật vận đơn.'
        );
    }

    /**
     * Đồng bộ trạng thái đơn theo vận đơn. Trả true khi OrderService đã xử
     * lý (kèm history vận đơn); false khi chỉ sửa vận đơn (đơn đã ở trạng
     * thái tương ứng/kết thúc). Ném ValidationException khi không hợp lệ.
     */
    private function syncOrderStatus(Order $order, Shipment $shipment, string $from, string $to, array $data, int $userId): bool
    {
        $invalid = fn (string $message) => throw ValidationException::withMessages(['shipping_status' => $message]);

        return match ($to) {
            'shipped' => match (true) {
                in_array($order->order_status, ['confirmed', 'processing', 'delivery_failed'], true)
                    => $this->viaOrderService(fn () => $this->orders->markShipped($order, $userId, [
                        'tracking_number' => $data['tracking_number'] ?? $shipment->tracking_number,
                        'carrier' => $data['carrier'] ?? $shipment->carrier,
                    ])),
                $order->order_status === 'shipping' => false,
                default => $invalid("Đơn {$order->order_number} đang ở trạng thái {$order->order_status}; hãy xác nhận/đóng gói đơn trước khi bàn giao vận chuyển."),
            },
            'delivered' => match (true) {
                in_array($order->order_status, ['shipping', 'processing', 'confirmed'], true)
                    => $this->viaOrderService(fn () => $this->orders->markDelivered($order, $userId)),
                in_array($order->order_status, ['delivered', 'completed'], true) => false,
                default => $invalid("Đơn {$order->order_number} đang ở trạng thái {$order->order_status}; chưa thể ghi nhận giao thành công."),
            },
            'delivery_failed' => match (true) {
                $order->order_status === 'shipping'
                    => $this->viaOrderService(fn () => $this->orders->markDeliveryFailed($order, $userId, $data['note'] ?? null)),
                $order->order_status === 'delivery_failed' => false,
                default => $invalid("Đơn {$order->order_number} đang ở trạng thái {$order->order_status}; chỉ ghi giao thất bại khi đơn đang giao."),
            },
            'cancelled' => match (true) {
                $order->order_status === 'cancelled' => false,
                // Hủy vận đơn chuẩn bị (chưa bàn giao) không hủy đơn.
                $from === 'pending' && in_array($order->order_status, ['pending', 'confirmed', 'processing'], true) => false,
                default => $invalid('Không hủy riêng vận đơn khi đơn đang giao; hãy xử lý giao thất bại hoặc hủy đơn theo máy trạng thái.'),
            },
            default => false,
        };
    }

    private function viaOrderService(callable $action): bool
    {
        $action();

        return true;
    }

    private function find(int $shipment): Shipment
    {
        return Shipment::query()->with(['method', 'warehouse', 'order', 'histories'])->findOrFail($shipment);
    }
}
