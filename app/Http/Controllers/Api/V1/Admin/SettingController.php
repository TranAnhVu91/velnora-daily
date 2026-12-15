<?php
namespace App\Http\Controllers\Api\V1\Admin;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\V1\Admin\Concerns\AuditsAdminActions;
use App\Models\Banner;
use App\Models\Newsletter;
use App\Models\Page;
use App\Models\Setting;
use App\Support\ApiResponse;
use App\Support\CsvExport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Cài đặt cửa hàng + nội dung (banner/trang/newsletter), Giai đoạn 9. */
class SettingController extends Controller
{
    use AuditsAdminActions;
    /** Allowlist khóa cài đặt công khai/không bí mật; trường chưa xác nhận ghi rõ dự kiến. */
    public const DEFINITIONS=[
        'store.name'=>['label'=>'Tên cửa hàng','group'=>'general','type'=>'string','public'=>true,'default'=>'VELNORA DAILY'],
        'store.email'=>['label'=>'Email liên hệ','group'=>'contact','type'=>'email','public'=>true,'default'=>'velnoradaily.fashion@gmail.com'],
        'store.phone'=>['label'=>'Điện thoại (shop không có hotline — để trống, không hiển thị)','group'=>'contact','type'=>'string','public'=>true,'default'=>''],
        'store.address'=>['label'=>'Địa chỉ','group'=>'contact','type'=>'string','public'=>true,'default'=>'xã Đức Trọng, tỉnh Lâm Đồng'],
        'social.facebook'=>['label'=>'Facebook','group'=>'social','type'=>'url','public'=>true,'default'=>'https://www.facebook.com/velnoradaily.fashion'],
        'social.instagram'=>['label'=>'Instagram','group'=>'social','type'=>'url','public'=>true,'default'=>'https://www.instagram.com/velnoradaily.fashion'],
        'social.threads'=>['label'=>'Threads','group'=>'social','type'=>'url','public'=>true,'default'=>'https://www.threads.com/@velnoradaily.fashion'],
        'social.tiktok'=>['label'=>'TikTok','group'=>'social','type'=>'url','public'=>true,'default'=>'https://www.tiktok.com/@velnoradaily.fashion'],
        'seo.meta_title'=>['label'=>'Tiêu đề SEO mặc định','group'=>'seo','type'=>'string','public'=>true,'default'=>'VELNORA DAILY — Đẹp từ những điều giản đơn'],
        'seo.meta_description'=>['label'=>'Mô tả SEO mặc định','group'=>'seo','type'=>'string','public'=>true,'default'=>'Thời trang nữ tối giản, thanh lịch và dễ ứng dụng mỗi ngày.'],
        'announcement.enabled'=>['label'=>'Hiện thanh thông báo','group'=>'announcement','type'=>'boolean','public'=>true,'default'=>'1'],
        'announcement.text'=>['label'=>'Nội dung thanh thông báo (dự kiến)','group'=>'announcement','type'=>'string','public'=>true,'default'=>'MIỄN PHÍ VẬN CHUYỂN CHO ĐƠN HÀNG TỪ 1.500.000Đ'],
        'store.currency'=>['label'=>'Đơn vị tiền tệ','group'=>'general','type'=>'string','public'=>true,'default'=>'VND'],
        'store.locale'=>['label'=>'Ngôn ngữ giao diện','group'=>'general','type'=>'string','public'=>true,'default'=>'vi'],
        'shipping.standard_fee'=>['label'=>'Phí giao tiêu chuẩn dự kiến (VNĐ)','group'=>'shipping','type'=>'integer','public'=>true,'default'=>'35000'],
        'shipping.free_threshold'=>['label'=>'Ngưỡng miễn phí giao dự kiến (VNĐ)','group'=>'shipping','type'=>'integer','public'=>true,'default'=>'1500000'],
        'catalog.sizes_sold'=>['label'=>'Hệ size bán','group'=>'catalog','type'=>'string','public'=>true,'default'=>'XS,S,M,L,XL'],
    ];

    public function index(Request $request): JsonResponse
    {
        $this->need($request,'settings.manage');
        return ApiResponse::success(['settings'=>$this->settingsPayload(),
            'note'=>'Email, mạng xã hội và địa chỉ đã được thương hiệu xác nhận; shop không có hotline; phí giao chưa xác nhận chính thức, ghi dự kiến khi hiển thị.'],'Cài đặt cửa hàng.');
    }
    public function update(Request $request): JsonResponse
    {
        $this->need($request,'settings.manage');
        $data=$request->validate(['settings'=>['required','array']]);
        $input=$data['settings'];
        foreach($input as $key=>$value){
            if(!isset(self::DEFINITIONS[$key]))
                return ApiResponse::error("Khóa cài đặt không được phép: $key",422,['settings'=>["Khóa $key không nằm trong danh sách cho phép."]]);
            $type=self::DEFINITIONS[$key]['type']; $v=trim((string)($value??''));
            $bad=match($type){
                'email'=>$v!==''&&!filter_var($v,FILTER_VALIDATE_EMAIL),
                'url'=>$v!==''&&!filter_var($v,FILTER_VALIDATE_URL),
                'integer'=>$v===''||!ctype_digit($v),
                'boolean'=>!in_array($v,['0','1','true','false'],true),
                default=>mb_strlen($v)>500,
            };
            if($bad)return ApiResponse::error("Giá trị không hợp lệ cho {$key}.",422,['settings'=>["Giá trị {$key} không hợp lệ."]]);
            if($key==='store.name'&&$v==='')return ApiResponse::error('Tên cửa hàng không được để trống.',422,['settings'=>['Tên cửa hàng không được để trống.']]);
        }
        $old=[];$new=[];
        DB::transaction(function() use($input,&$old,&$new){
            foreach($input as $key=>$value){
                $def=self::DEFINITIONS[$key];
                $v=trim((string)($value??''));
                if($def['type']==='boolean')$v=in_array($v,['1','true'],true)?'1':'0';
                $existing=Setting::where('key',$key)->first();
                $old[$key]=$existing?->value;
                Setting::updateOrCreate(['key'=>$key],['value'=>$v,'group'=>$def['group'],'type'=>$def['type'],
                    'is_public'=>$def['public'],'description'=>$def['label']]);
                $new[$key]=$v;
            }
        });
        $anchor=Setting::where('key',array_key_first($new))->first();
        if($anchor)$this->audit($request,'settings.updated',$anchor,$old,$new);
        return ApiResponse::success(['settings'=>$this->settingsPayload()],'Đã lưu cài đặt cửa hàng.');
    }
    private function settingsPayload(): array
    {
        $stored=Setting::whereIn('key',array_keys(self::DEFINITIONS))->pluck('value','key');
        $out=[];
        foreach(self::DEFINITIONS as $key=>$def)
            $out[]=['key'=>$key,'label'=>$def['label'],'group'=>$def['group'],'type'=>$def['type'],
                'value'=>$stored[$key]??$def['default'],'is_public'=>$def['public']];
        return $out;
    }

    /* ----- Nội dung: banner / trang / newsletter (content.manage) ----- */
    public function banners(Request $request): JsonResponse
    { $this->need($request,'content.manage');
      return ApiResponse::success(Banner::withTrashed()->orderBy('position')->orderBy('sort_order')->get()
        ->map(fn($b)=>$b->toArray()+['deleted'=>!!$b->deleted_at])->all(),'Danh sách banner.'); }
    public function storeBanner(Request $request): JsonResponse
    { $this->need($request,'content.manage'); $b=Banner::create($this->bannerData($request));
      $this->audit($request,'content.banner_created',$b,null,$b->only(['title','position','status']));
      return ApiResponse::success($b->toArray(),'Đã tạo banner.',201); }
    public function updateBanner(Request $request,int $banner): JsonResponse
    { $this->need($request,'content.manage'); $b=Banner::withTrashed()->findOrFail($banner);
      $old=$b->only(['title','status','sort_order']); $b->update($this->bannerData($request));
      if($b->trashed())$b->restore();
      $this->audit($request,'content.banner_updated',$b,$old,$b->only(['title','status','sort_order']));
      return ApiResponse::success($b->fresh()->toArray(),'Đã cập nhật banner.'); }
    public function destroyBanner(Request $request,int $banner): JsonResponse
    { $this->need($request,'content.manage'); $b=Banner::findOrFail($banner);
      $this->audit($request,'content.banner_deleted',$b,$b->only(['title','position']),null); $b->delete();
      return ApiResponse::success(null,'Đã xóa banner (xóa mềm).'); }
    private function bannerData(Request $request): array
    { return $request->validate(['title'=>['required','string','max:255'],'subtitle'=>['nullable','string','max:500'],
        'image_path'=>['required','string','max:500'],'mobile_image_path'=>['nullable','string','max:500'],
        'link_url'=>['nullable','string','max:500'],'position'=>['required','string','max:64'],
        'status'=>['required',Rule::in(['active','inactive'])],'sort_order'=>['nullable','integer','min:0','max:9999'],
        'starts_at'=>['nullable','date'],'ends_at'=>['nullable','date','after_or_equal:starts_at']]); }

    public function pages(Request $request): JsonResponse
    { $this->need($request,'content.manage');
      return ApiResponse::success(Page::withTrashed()->orderBy('title')->get()
        ->map(fn($p)=>$p->toArray()+['deleted'=>!!$p->deleted_at])->all(),'Danh sách trang nội dung.'); }
    public function storePage(Request $request): JsonResponse
    { $this->need($request,'content.manage'); $d=$this->pageData($request);
      $d['slug']=Str::slug(($d['slug']??null)?:$d['title']);
      $p=Page::create($d+['published_at'=>$d['status']==='published'?now():null]);
      $this->audit($request,'content.page_created',$p,null,$p->only(['title','slug','status']));
      return ApiResponse::success($p->toArray(),'Đã tạo trang nội dung.',201); }
    public function updatePage(Request $request,int $page): JsonResponse
    { $this->need($request,'content.manage'); $p=Page::withTrashed()->findOrFail($page);
      $d=$this->pageData($request,$p->id); $d['slug']=Str::slug(($d['slug']??null)?:$d['title']);
      $old=$p->only(['title','slug','status']);
      $p->update($d+['published_at'=>$d['status']==='published'?($p->published_at??now()):$p->published_at]);
      if($p->trashed())$p->restore();
      $this->audit($request,'content.page_updated',$p,$old,$p->only(['title','slug','status']));
      return ApiResponse::success($p->fresh()->toArray(),'Đã cập nhật trang nội dung.'); }
    public function destroyPage(Request $request,int $page): JsonResponse
    { $this->need($request,'content.manage'); $p=Page::findOrFail($page);
      $this->audit($request,'content.page_deleted',$p,$p->only(['title','slug']),null); $p->delete();
      return ApiResponse::success(null,'Đã xóa trang nội dung (xóa mềm).'); }
    private function pageData(Request $request,?int $ignoreId=null): array
    { return $request->validate(['title'=>['required','string','max:255'],
        'slug'=>['nullable','string','max:255',Rule::unique('pages','slug')->ignore($ignoreId)],
        'content'=>['nullable','string','max:50000'],'status'=>['required',Rule::in(['draft','published'])],
        'meta_title'=>['nullable','string','max:255'],'meta_description'=>['nullable','string','max:500']]); }

    public function newsletters(Request $request): JsonResponse
    { $this->need($request,'content.manage');
      $d=$request->validate(['keyword'=>['nullable','string','max:120'],
        'status'=>['nullable',Rule::in(['subscribed','unsubscribed'])],'per_page'=>['nullable','integer','min:1','max:100']]);
      $page=Newsletter::when($d['keyword']??null,fn($q,$k)=>$q->where('email','like',"%$k%"))
        ->when($d['status']??null,fn($q,$s)=>$q->where('status',$s))
        ->orderByDesc('created_at')->paginate($d['per_page']??20);
      return ApiResponse::success($page->items(),'Danh sách đăng ký nhận tin.',200,
        ['current_page'=>$page->currentPage(),'per_page'=>$page->perPage(),'total'=>$page->total(),'last_page'=>$page->lastPage(),
         'subscribed'=>Newsletter::where('status','subscribed')->count(),
         'unsubscribed'=>Newsletter::where('status','unsubscribed')->count()]); }
    public function updateNewsletter(Request $request,int $newsletter): JsonResponse
    { $this->need($request,'content.manage'); $n=Newsletter::findOrFail($newsletter);
      $d=$request->validate(['status'=>['required',Rule::in(['subscribed','unsubscribed'])]]);
      $old=['status'=>$n->status];
      $n->update(['status'=>$d['status'],
        'subscribed_at'=>$d['status']==='subscribed'?now():$n->subscribed_at,
        'unsubscribed_at'=>$d['status']==='unsubscribed'?now():null]);
      $this->audit($request,'content.newsletter_updated',$n,$old,['status'=>$n->status]);
      return ApiResponse::success($n->fresh()->toArray(),'Đã cập nhật đăng ký nhận tin.'); }
    public function exportNewsletters(Request $request): StreamedResponse
    { $this->need($request,'content.manage');
      $rows=Newsletter::orderBy('email')->limit(5000)->get()
        ->map(fn($n)=>[$n->email,$n->status,$n->source,$n->subscribed_at?->format('Y-m-d H:i:s')]);
      return CsvExport::download('velnora-newsletters-'.now()->format('Ymd-His').'.csv',
        ['Email','Trạng thái','Nguồn','Ngày đăng ký'],$rows); }

    private function need(Request $request,string $perm): void
    { abort_unless($request->user()->hasPermissionTo($perm),403,'Bạn không có quyền thực hiện thao tác này.'); }
}
