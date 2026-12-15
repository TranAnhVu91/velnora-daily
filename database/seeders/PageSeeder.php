<?php
namespace Database\Seeders;
use App\Models\Page;
use Database\Seeders\Concerns\GuardsSampleData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Đúng 5 trang nội dung. Chính sách là bản dự thảo —
 * ghi rõ dự kiến/chờ phê duyệt, chưa phải cam kết vận hành.
 */
class PageSeeder extends Seeder
{
    use GuardsSampleData;

    public function run(): void
    {
        $this->guardSampleData();

        $draft = 'Bản dự thảo — chờ phê duyệt. Nội dung chính thức sẽ được cập nhật trước khi vận hành thật.';
        $pages = [
            ['Giới thiệu VELNORA DAILY', 'gioi-thieu',
                "VELNORA DAILY là thương hiệu thời trang nữ tối giản, thanh lịch theo tinh thần Minimalist Luxury: thiết kế tinh giản, màu trung tính, phom dáng dễ ứng dụng mỗi ngày.\n\n".$draft],
            ['Chính sách vận chuyển', 'chinh-sach-van-chuyen',
                "Dự kiến giao hàng toàn quốc với 3 lựa chọn: tiêu chuẩn, nhanh và tiết kiệm. Phí giao và ngưỡng miễn phí giao hàng hiển thị tại bước thanh toán là số mẫu.\n\nĐơn vị vận chuyển cụ thể chưa chốt. ".$draft],
            ['Chính sách đổi trả', 'chinh-sach-doi-tra',
                "Dự kiến hỗ trợ đổi size/đổi trả khi sản phẩm còn nguyên tem mác, chưa qua sử dụng. Thời hạn đổi trả, chi phí đổi size và quy trình hoàn tiền đang chờ phê duyệt.\n\n".$draft],
            ['Chính sách bảo mật', 'chinh-sach-bao-mat',
                "Dự kiến chỉ thu thập thông tin cần thiết để xử lý đơn hàng và chăm sóc khách hàng; không lưu thông tin thẻ thanh toán. Phạm vi chia sẻ dữ liệu với đối tác vận chuyển/thanh toán sẽ được công bố khi tích hợp thật.\n\n".$draft],
            ['Điều khoản sử dụng', 'dieu-khoan-su-dung',
                "Khi sử dụng website, khách hàng đồng ý cung cấp thông tin chính xác và tuân thủ các điều khoản mua hàng. Giá, khuyến mãi và chính sách có thể thay đổi theo từng thời kỳ.\n\n".$draft],
        ];

        DB::transaction(function () use ($pages) {
            foreach ($pages as [$title, $slug, $content]) {
                Page::updateOrCreate(['slug' => $slug], [
                    'title' => $title, 'content' => $content, 'status' => 'published',
                    'meta_title' => $title.' | VELNORA DAILY',
                    'meta_description' => $title.' — VELNORA DAILY (bản dự thảo chờ phê duyệt).',
                    'published_at' => '2026-12-01 00:00:00',
                ]);
            }
        });
    }
}
