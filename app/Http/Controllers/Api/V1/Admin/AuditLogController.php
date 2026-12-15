<?php
namespace App\Http\Controllers\Api\V1\Admin;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Support\ApiResponse;
use App\Support\CsvExport;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
/** Nhật ký kiểm toán (audit.view): chỉ đọc, che dữ liệu nhạy cảm. */
class AuditLogController extends Controller
{
    private const SENSITIVE=['password','password_confirmation','current_password','new_password','token','secret','api_key','authorization','raw_response','raw_payload','remember_token'];
    public function index(Request $request): JsonResponse
    {
        $this->authorizeAudit($request);
        $data=$this->validated($request);
        $page=$this->query($data)->paginate($data['per_page']??20);
        $actions=ActivityLog::query()->distinct()->orderBy('action')->pluck('action');
        return ApiResponse::success(collect($page->items())->map(fn($l)=>$this->present($l))->all(),
            'Nhật ký kiểm toán.',200,['current_page'=>$page->currentPage(),'per_page'=>$page->perPage(),
            'total'=>$page->total(),'last_page'=>$page->lastPage(),'actions'=>$actions]);
    }
    public function show(Request $request,int $auditLog): JsonResponse
    {
        $this->authorizeAudit($request);
        $log=ActivityLog::with('user:id,name,email')->findOrFail($auditLog);
        return ApiResponse::success($this->present($log,true),'Chi tiết nhật ký kiểm toán.');
    }
    public function export(Request $request): StreamedResponse
    {
        $this->authorizeAudit($request);
        $rows=$this->query($this->validated($request))->limit(5000)->get()
            ->map(fn($l)=>[$l->id,$l->created_at?->format('Y-m-d H:i:s'),$l->user?->name,$l->user?->email,
                $l->action,$l->subject_type,$l->subject_id,$l->ip_address,
                json_encode($this->mask($l->old_values),JSON_UNESCAPED_UNICODE),
                json_encode($this->mask($l->new_values),JSON_UNESCAPED_UNICODE)]);
        return CsvExport::download('velnora-audit-logs-'.now()->format('Ymd-His').'.csv',
            ['ID','Thời gian (UTC)','Người dùng','Email','Hành động','Đối tượng','ID đối tượng','IP','Giá trị cũ (đã che)','Giá trị mới (đã che)'],$rows);
    }
    private function authorizeAudit(Request $request): void
    {
        abort_unless($request->user()->hasPermissionTo('audit.view'),403,'Bạn không có quyền xem nhật ký kiểm toán.');
    }
    private function validated(Request $request): array
    {
        return $request->validate(['keyword'=>['nullable','string','max:120'],'action'=>['nullable','string','max:128'],
            'user_id'=>['nullable','integer','min:1'],'from'=>['nullable','date_format:Y-m-d'],
            'to'=>['nullable','date_format:Y-m-d','after_or_equal:from'],
            'per_page'=>['nullable','integer','min:1','max:100']]);
    }
    private function query(array $d)
    {
        return ActivityLog::with('user:id,name,email')
            ->when($d['keyword']??null,fn($q,$kw)=>$q->where(fn($w)=>$w->where('action','like',"%$kw%")
                ->orWhere('subject_type','like',"%$kw%")->orWhere('ip_address','like',"%$kw%")
                ->orWhereHas('user',fn($u)=>$u->where('name','like',"%$kw%")->orWhere('email','like',"%$kw%"))))
            ->when($d['action']??null,fn($q,$a)=>$q->where('action',$a))
            ->when($d['user_id']??null,fn($q,$u)=>$q->where('user_id',$u))
            ->when($d['from']??null,fn($q,$f)=>$q->where('created_at','>=',CarbonImmutable::parse($f,'Asia/Ho_Chi_Minh')->startOfDay()->utc()))
            ->when($d['to']??null,fn($q,$t)=>$q->where('created_at','<=',CarbonImmutable::parse($t,'Asia/Ho_Chi_Minh')->endOfDay()->utc()))
            ->orderByDesc('created_at')->orderByDesc('id');
    }
    private function present(ActivityLog $l,bool $detail=false): array
    {
        $out=['id'=>$l->id,'action'=>$l->action,'subject_type'=>$l->subject_type,'subject_id'=>$l->subject_id,
            'user'=>$l->user?['id'=>$l->user->id,'name'=>$l->user->name,'email'=>$l->user->email]:null,
            'ip_address'=>$l->ip_address,
            'created_at'=>$l->created_at?CarbonImmutable::parse($l->created_at,'UTC')->setTimezone('Asia/Ho_Chi_Minh')->toIso8601String():null];
        if($detail)$out+=['old_values'=>$this->mask($l->old_values),'new_values'=>$this->mask($l->new_values),
            'user_agent'=>$l->user_agent];
        return $out;
    }
    private function mask($value)
    {
        if(!is_array($value))return $value;
        $out=[];
        foreach($value as $k=>$v){
            $key=strtolower((string)$k);
            $out[$k]=collect(self::SENSITIVE)->contains(fn($s)=>str_contains($key,$s))?'[ĐÃ CHE]':$this->mask($v);
        }
        return $out;
    }
}
