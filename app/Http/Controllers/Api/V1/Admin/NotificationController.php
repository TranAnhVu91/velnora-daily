<?php
namespace App\Http\Controllers\Api\V1\Admin;
use App\Http\Controllers\Controller;
use App\Services\Api\AdminSystemService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
/** Thông báo quản trị suy ra từ dữ liệu thật (Giai đoạn 9). */
class NotificationController extends Controller
{
    public function __construct(private readonly AdminSystemService $system) {}
    public function index(Request $request): JsonResponse
    {
        $data=$request->validate(['type'=>['nullable',Rule::in(['order','payment','review','stock'])],
            'unread_only'=>['nullable','boolean']]);
        return ApiResponse::success($this->system->notifications($request->user(),$data['type']??null,(bool)($data['unread_only']??false)),'Thông báo quản trị.');
    }
    public function markRead(Request $request): JsonResponse
    {
        $data=$request->validate(['keys'=>['nullable','array','max:200'],'keys.*'=>['string','max:120'],'all'=>['nullable','boolean']]);
        $keys=($data['all']??false)
            ? collect($this->system->notifications($request->user())['items'])->pluck('key')->all()
            : ($data['keys']??[]);
        $n=$this->system->markRead($request->user(),$keys,$request->ip(),$request->userAgent());
        return ApiResponse::success(['marked'=>$n]+$this->system->notifications($request->user()),'Đã đánh dấu thông báo đã đọc.');
    }
}
