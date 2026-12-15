<?php
namespace App\Http\Controllers\Api\V1\Admin;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\DashboardFilterRequest;
use App\Services\Api\AdminSystemService;
use App\Support\ApiResponse;
use App\Support\CsvExport;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
/** Báo cáo doanh thu/đơn/sản phẩm/tồn kho (reports.view). */
class ReportController extends Controller
{
    public function __construct(private readonly AdminSystemService $system) {}
    public function show(DashboardFilterRequest $request,string $type): JsonResponse
    {
        $this->authorizeReport($request,$type);
        return ApiResponse::success($this->system->report($type,$request->validated(),$request->user()),'Báo cáo quản trị.');
    }
    public function export(DashboardFilterRequest $request,string $type): StreamedResponse
    {
        $this->authorizeReport($request,$type);
        $r=$this->system->report($type,$request->validated(),$request->user());
        [$headers,$rows]=match($type){
            'revenue'=>[['Kỳ','Đơn ghi nhận','Doanh thu gộp','Hoàn tiền','Doanh thu ròng'],
                collect($r['series'])->map(fn($s)=>[$s['label'],$s['orders'],$s['gross'],$s['refunds'],$s['net']])],
            'orders'=>[['Kỳ','Số đơn','Tổng giá trị đơn'],
                collect($r['series'])->map(fn($s)=>[$s['label'],$s['orders'],$s['grand_total']])],
            'products'=>[['Sản phẩm','SKU','Đã bán','Số đơn','Doanh thu dòng','Tồn khả dụng'],
                collect($r['items'])->map(fn($s)=>[$s['name'],$s['sku'],$s['quantity_sold'],$s['orders'],$s['revenue'],$s['stock_available']])],
            default=>[['Sản phẩm','SKU','Màu','Size','Tồn vật lý','Giữ chỗ','Khả dụng','Ngưỡng','Trạng thái','Giá trị vốn','Giá trị bán lẻ'],
                collect($r['items'])->map(fn($s)=>[$s['product_name'],$s['sku'],$s['color'],$s['size'],$s['on_hand'],$s['reserved'],$s['available'],$s['reorder_point'],$s['status'],$s['cost_value'],$s['retail_value']])],
        };
        return CsvExport::download("velnora-report-$type-".now()->format('Ymd-His').'.csv',$headers,$rows);
    }
    private function authorizeReport(DashboardFilterRequest $request,string $type): void
    {
        abort_unless(in_array($type,['revenue','orders','products','inventory'],true),404,'Loại báo cáo không tồn tại.');
        abort_unless($request->user()->hasPermissionTo('reports.view'),403,'Bạn không có quyền xem báo cáo.');
        if($type==='revenue')abort_unless($request->user()->hasPermissionTo('dashboard.view_revenue'),403,'Bạn không có quyền xem doanh thu.');
    }
}
