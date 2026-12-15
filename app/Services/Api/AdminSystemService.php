<?php
namespace App\Services\Api;
use App\Models\ActivityLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Giai đoạn 9: thông báo suy ra từ dữ liệu thật + báo cáo (không bảng notifications). */
class AdminSystemService
{
    public function __construct(private readonly AdminDashboardService $dashboard) {}

    /** Thông báo theo quyền của người xem; đã đọc lưu activity_logs theo user. */
    public function notifications(User $user, ?string $type = null, bool $unreadOnly = false): array
    {
        $items = [];
        if ($user->hasPermissionTo('orders.view')) {
            foreach (DB::table('orders')->where('order_status','pending')->orderByDesc('placed_at')->limit(200)
                ->get(['id','order_number','customer_name','grand_total','placed_at']) as $o) {
                $items[] = $this->item("order:{$o->id}",'order','Đơn hàng mới chờ xác nhận',
                    "Đơn {$o->order_number} của {$o->customer_name} · ".number_format((float)$o->grand_total,0,',','.').'₫',
                    $o->placed_at,'orders',$o->id);
            }
        }
        if ($user->hasPermissionTo('payments.view')) {
            foreach (DB::table('payments')->join('orders','orders.id','=','payments.order_id')
                ->where('payments.status','pending')->whereNotIn('orders.order_status',['cancelled','returned'])
                ->orderByDesc('payments.created_at')->limit(200)
                ->get(['payments.id','payments.amount','payments.created_at','orders.order_number']) as $p) {
                $items[] = $this->item("payment:{$p->id}",'payment','Thanh toán chờ xác nhận',
                    "Đơn {$p->order_number} · ".number_format((float)$p->amount,0,',','.').'₫ cần đối soát trước khi ghi nhận.',
                    $p->created_at,'payments',$p->id);
            }
        }
        if ($user->hasPermissionTo('reviews.moderate')) {
            foreach (DB::table('product_reviews')->join('products','products.id','=','product_reviews.product_id')
                ->join('users','users.id','=','product_reviews.user_id')
                ->where('product_reviews.status','pending')->orderByDesc('product_reviews.created_at')->limit(200)
                ->get(['product_reviews.id','product_reviews.rating','product_reviews.created_at','products.name as product','users.name as customer']) as $r) {
                $items[] = $this->item("review:{$r->id}",'review','Đánh giá chờ duyệt',
                    "{$r->customer} đánh giá {$r->rating} sao cho {$r->product}.",$r->created_at,'reviews',$r->id);
            }
        }
        if ($user->hasPermissionTo('inventory.view')) {
            foreach ($this->dashboard->lowStock(200)['items'] as $s) {
                $items[] = $this->item("stock:{$s['variant_id']}:{$s['available']}",'stock',
                    $s['status']==='out_of_stock'?'SKU đã hết hàng':'SKU sắp hết hàng',
                    "{$s['name']} ({$s['sku']}) còn {$s['available']} khả dụng, ngưỡng {$s['reorder_point']}.",
                    now()->toDateTimeString(),'inventory',$s['variant_id']);
            }
        }
        $read = ActivityLog::where('user_id',$user->id)->where('action','admin.notification_read')
            ->pluck('new_values')->map(fn($v)=>is_array($v)?($v['key']??null):null)->filter()->flip();
        foreach ($items as &$i) $i['read'] = $read->has($i['key']);
        unset($i);
        usort($items, fn($a,$b)=>strcmp($b['created_at'],$a['created_at']));
        $counts = ['total'=>count($items),'unread'=>collect($items)->where('read',false)->count()];
        foreach (['order','payment','review','stock'] as $t)
            $counts[$t] = collect($items)->where('type',$t)->where('read',false)->count();
        if ($type) $items = array_values(array_filter($items,fn($i)=>$i['type']===$type));
        if ($unreadOnly) $items = array_values(array_filter($items,fn($i)=>!$i['read']));
        return ['items'=>array_slice($items,0,200),'counts'=>$counts,
            'mechanism'=>'Suy ra trực tiếp từ đơn/thanh toán/đánh giá/tồn kho thật; trạng thái đã đọc lưu theo từng người dùng trong activity_logs (không có bảng notifications).'];
    }

    public function markRead(User $user, array $keys, ?string $ip, ?string $ua): int
    {
        $valid = collect($this->notifications($user)['items'])->pluck('key')->flip();
        $existing = ActivityLog::where('user_id',$user->id)->where('action','admin.notification_read')
            ->pluck('new_values')->map(fn($v)=>is_array($v)?($v['key']??null):null)->filter()->flip();
        $n=0;
        foreach (array_unique($keys) as $key) {
            if (!$valid->has($key) || $existing->has($key)) continue;
            ActivityLog::create(['user_id'=>$user->id,'action'=>'admin.notification_read',
                'subject_type'=>'admin_notification','subject_id'=>0,'new_values'=>['key'=>$key],
                'ip_address'=>$ip,'user_agent'=>$ua?mb_substr($ua,0,512):null]);
            $n++;
        }
        return $n;
    }

    private function item(string $key,string $type,string $title,string $body,$at,string $route,int $id): array
    {
        return ['key'=>$key,'type'=>$type,'title'=>$title,'body'=>$body,
            'created_at'=>$at?CarbonImmutable::parse($at,'UTC')->setTimezone(AdminDashboardService::TIMEZONE)->toIso8601String():now()->toIso8601String(),
            'route'=>$route,'subject_id'=>$id,'read'=>false];
    }

    /** Báo cáo theo kỳ; doanh thu dùng đúng AdminDashboardService. */
    public function report(string $type, array $filters, User $user): array
    {
        $period = $this->dashboard->resolvePeriod($filters);
        $rev = $user->hasPermissionTo('dashboard.view_revenue');
        $base = ['type'=>$type,'period'=>$period['meta'],'generated_at'=>now()->toIso8601String()];
        if ($type==='revenue') {
            return $base + $this->dashboard->revenueSeries($period) + [
                'definition'=>'Chỉ đơn delivered/completed; gộp = subtotal − discount_total + tax_total (không cộng phí giao); ròng trừ refunds completed của chính các đơn đó.'];
        }
        if ($type==='orders') {
            $series = $this->orderSeries($period);
            $totals = DB::table('orders')->whereBetween('placed_at',[$period['from'],$period['to']])
                ->selectRaw('COUNT(*) c, COALESCE(SUM(grand_total),0) grand, COALESCE(SUM(shipping_fee),0) shipping, COALESCE(SUM(discount_total),0) discount')->first();
            return $base + ['breakdown'=>$this->dashboard->orderBreakdown($period),'series'=>$series,
                'totals'=>['orders'=>(int)$totals->c,'grand_total'=>round((float)$totals->grand,2),
                    'shipping_fee'=>round((float)$totals->shipping,2),'discount_total'=>round((float)$totals->discount,2),
                    'average_order_value'=>$totals->c?round((float)$totals->grand/(int)$totals->c,2):0]];
        }
        if ($type==='products') {
            $items = $this->dashboard->topProducts($period,20,$rev);
            return $base + ['items'=>$items,'revenue_visible'=>$rev,
                'totals'=>['quantity_sold'=>collect($items)->sum('quantity_sold'),
                    'revenue'=>$rev?round(collect($items)->sum('revenue'),2):null],
                'definition'=>'Số lượng đã bán chỉ từ đơn delivered/completed trong kỳ (top 20).'];
        }
        // inventory: ảnh chụp hiện tại theo SKU (không theo kỳ đặt hàng)
        $costVisible = $user->hasPermissionTo('inventory.view');
        $rows = DB::table('inventory')
            ->join('product_variants','product_variants.id','=','inventory.product_variant_id')
            ->join('products','products.id','=','product_variants.product_id')
            ->leftJoin('colors','colors.id','=','product_variants.color_id')
            ->leftJoin('sizes','sizes.id','=','product_variants.size_id')
            ->whereNull('product_variants.deleted_at')->whereNull('products.deleted_at')
            ->groupBy('product_variants.id','products.name','product_variants.sku','colors.name','sizes.name','product_variants.cost_price','product_variants.price')
            ->selectRaw('product_variants.id variant_id, products.name product_name, product_variants.sku, colors.name color_name, sizes.name size_name, COALESCE(SUM(inventory.quantity_on_hand),0) on_hand, COALESCE(SUM(inventory.quantity_reserved),0) reserved, COALESCE(SUM(inventory.quantity_available),0) available, COALESCE(SUM(inventory.reorder_point),0) reorder_point, product_variants.cost_price, product_variants.price')
            ->orderBy('available')->orderBy('product_variants.sku')->get();
        $items = $rows->map(fn($r)=>[
            'variant_id'=>(int)$r->variant_id,'product_name'=>$r->product_name,'sku'=>$r->sku,
            'color'=>$r->color_name,'size'=>$r->size_name,'on_hand'=>(int)$r->on_hand,
            'reserved'=>(int)$r->reserved,'available'=>(int)$r->available,'reorder_point'=>(int)$r->reorder_point,
            'status'=>(int)$r->available<=0?'out_of_stock':(((int)$r->reorder_point>0&&(int)$r->available<=(int)$r->reorder_point)?'low_stock':'in_stock'),
            'cost_value'=>$costVisible&&$r->cost_price!==null?round((int)$r->on_hand*(float)$r->cost_price,2):null,
            'retail_value'=>round((int)$r->on_hand*(float)$r->price,2),
        ])->all();
        return $base + ['items'=>array_slice($items,0,200),'total_skus'=>count($items),'cost_visible'=>$costVisible,
            'totals'=>['on_hand'=>collect($items)->sum('on_hand'),'reserved'=>collect($items)->sum('reserved'),
                'available'=>collect($items)->sum('available'),
                'out_of_stock'=>collect($items)->where('status','out_of_stock')->count(),
                'low_stock'=>collect($items)->where('status','low_stock')->count(),
                'cost_value'=>$costVisible?round(collect($items)->sum('cost_value'),2):null,
                'retail_value'=>round(collect($items)->sum('retail_value'),2)],
            'definition'=>'Ảnh chụp tồn kho hiện tại gộp mọi kho theo SKU; giá trị vốn = tồn vật lý × giá vốn biến thể (chỉ khi có inventory.view).'];
    }

    private function orderSeries(array $period): array
    {
        $granularity=$period['meta']['granularity'];
        $driver=DB::connection()->getDriverName();
        $format=$granularity==='month'?'%Y-%m':'%Y-%m-%d';
        $expr=$driver==='sqlite'?"strftime('$format', placed_at, '+7 hours')":"DATE_FORMAT(CONVERT_TZ(placed_at,'+00:00','+07:00'),'$format')";
        $rows=DB::table('orders')->whereBetween('placed_at',[$period['from'],$period['to']])
            ->selectRaw("$expr bucket, COUNT(*) c, COALESCE(SUM(grand_total),0) grand")
            ->groupBy('bucket')->get()->keyBy('bucket');
        $series=[];$cursor=CarbonImmutable::parse($period['meta']['from'],AdminDashboardService::TIMEZONE);
        $end=CarbonImmutable::parse($period['meta']['to'],AdminDashboardService::TIMEZONE);
        if($granularity==='month'){$cursor=$cursor->startOfMonth();$end=$end->startOfMonth();}
        while($cursor->lte($end)){
            $key=$granularity==='month'?$cursor->format('Y-m'):$cursor->toDateString();
            $r=$rows[$key]??null;
            $series[]=['label'=>$key,'orders'=>$r?(int)$r->c:0,'grand_total'=>$r?round((float)$r->grand,2):0];
            $cursor=$granularity==='month'?$cursor->addMonth():$cursor->addDay();
        }
        return $series;
    }
}
