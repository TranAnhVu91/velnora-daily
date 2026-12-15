<?php
namespace Database\Seeders;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\ProductReviewImage;
use App\Models\User;
use Database\Seeders\Concerns\GuardsSampleData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * 24 đánh giá tiếng Việt (rating 1–5): tích cực, trung lập và
 * chờ kiểm duyệt (status=pending). Đánh giá verified chỉ gắn
 * order_item của đúng khách từ 2 đơn đã giao; còn lại không verified
 * và không trùng cặp khách–sản phẩm. Một số đánh giá có ảnh asset thật.
 * Điều kiện tiên quyết: CustomerSeeder + ProductSeeder + OrderSeeder
 * (thiếu đơn đã giao thì chỉ tạo phần chưa verified).
 */
class ProductReviewSeeder extends Seeder
{
    use GuardsSampleData;

    public function run(): void
    {
        $this->guardSampleData();

        $verifiedTexts = [
            [5, 'Chất vải đẹp, phom chuẩn', 'Sản phẩm đúng mô tả, chất liệu dễ chịu, mặc lên rất thanh lịch. Giao hàng nhanh, đóng gói chỉn chu.'],
            [5, 'Mặc rất thoải mái', 'Phom dáng vừa vặn, màu sắc nhã nhặn dễ phối đồ. Tôi đã mặc đi làm và nhận nhiều lời khen.'],
            [4, 'Đáng tiền, sẽ mua thêm', 'Chất lượng tốt so với giá, đường may cẩn thận. Chỉ mong có thêm màu để lựa chọn.'],
            [5, 'Thanh lịch đúng gu tối giản', 'Thiết kế tinh giản nhưng sang, mặc cả ngày vẫn thoải mái. Rất hài lòng với trải nghiệm mua hàng.'],
            [4, 'Form đẹp, nên chọn đúng size', 'Sản phẩm đẹp, chất vải đứng phom. Các bạn nên xem bảng size kỹ trước khi đặt để vừa nhất.'],
        ];

        // [khách, SKU sản phẩm, rating, trạng thái, tiêu đề, nội dung, ảnh?]
        $unverified = [
            [11, 'VDN-P01', 5, 'approved', 'Trench coat sang trọng', 'Áo khoác dáng dài rất sang, màu beige dễ phối với mọi set đồ.', true],
            [12, 'VDN-P02', 4, 'approved', 'Blazer dễ mặc', 'Blazer phom suông thoải mái, mặc đi làm rất chỉn chu.', false],
            [13, 'VDN-P03', 5, 'approved', 'Đầm lụa mềm mại', 'Chất lụa mịn, rủ đẹp, mặc lên nhẹ nhàng nữ tính.', true],
            [14, 'VDN-P06', 4, 'approved', 'Sơ mi trắng cơ bản mà đẹp', 'Sơ mi oversize thoáng mát, phối với quần tây hay chân váy đều hợp.', false],
            [15, 'VDN-P08', 5, 'approved', 'Đầm đen kinh điển', 'Thiết kế tối giản vượt thời gian, mặc đi tiệc nhẹ rất sang.', false],
            [16, 'VDN-P11', 5, 'approved', 'Áo khoác signature ấn tượng', 'Cổ đứng lạ mắt, chất cotton dày dặn, giữ phom tốt.', true],
            [17, 'VDN-P13', 4, 'approved', 'Sơ mi lụa công sở', 'Màu ivory thanh lịch, chất lụa pha ít nhăn, tiện cho ngày bận rộn.', false],
            [18, 'VDN-P16', 5, 'approved', 'Đầm midi tôn eo', 'Phần thắt eo vừa phải, dáng đầm che khuyết điểm tốt.', false],
            [19, 'VDN-P19', 3, 'approved', 'Váy đẹp nhưng hơi dài', 'Chất vải nhẹ, màu cream xinh. Với chiều cao của tôi thì váy hơi dài một chút.', false],
            [20, 'VDN-P21', 4, 'approved', 'Chân váy bút chì chuẩn công sở', 'Phom ôm vừa, co giãn nhẹ, ngồi làm việc cả ngày vẫn thoải mái.', false],
            [1, 'VDN-P23', 5, 'approved', 'Quần tây ống đứng rất tôn dáng', 'Lưng cao, ống đứng thẳng, phối sơ mi là đủ thanh lịch.', true],
            [2, 'MST-P26', 4, 'approved', 'Jeans xám dễ phối', 'Màu xám lạ mắt, chất denim co giãn nhẹ, mặc thoải mái.', false],
            [3, 'VDN-P04', 4, 'approved', 'Áo len mềm, không ngứa', 'Len dệt kim mềm tay, màu kem ấm áp cho ngày se lạnh.', false],
            [4, 'VDN-P07', 3, 'approved', 'Chân váy xếp ly ổn', 'Xếp ly đều, màu taupe nhã. Mong shop có thêm size XL.', false],
            [5, 'AAN-P09', 4, 'pending', 'Áo linen thoáng mát', 'Chất linen mát, cổ V vừa phải. Đang chờ shop duyệt đánh giá.', false],
            [6, 'MST-P15', 5, 'pending', 'Áo kiểu tay phồng xinh', 'Tay phồng nữ tính, màu cream dễ thương, mặc đi cà phê rất hợp.', true],
            [7, 'VDN-P10', 2, 'pending', 'Quần hơi rộng so với mong đợi', 'Chất vải tốt nhưng ống rộng hơn ảnh, tôi cần đổi size nhỏ hơn.', false],
            [10, 'VDN-P27', 5, 'approved', 'Khăn lụa điểm nhấn tinh tế', 'Khăn nhỏ xinh, thắt cổ hay buộc túi đều đẹp.', true],
            [11, 'VDN-P25', 1, 'pending', 'Chưa hài lòng về độ dài', 'Quần dài hơn bảng size mô tả, mong shop kiểm tra lại thông số.', false],
        ];

        DB::transaction(function () use ($verifiedTexts, $unverified) {
            // Verified: order_item của đúng khách từ đơn đã giao.
            $deliveredItems = Order::whereIn('order_number', ['ORD-202612-0008', 'ORD-202612-0009'])
                ->with('items')->get()->flatMap(fn ($order) => $order->items->map(fn ($item) => [$order, $item]));
            foreach ($deliveredItems as $i => [$order, $item]) {
                [$rating, $title, $content] = $verifiedTexts[$i % count($verifiedTexts)];
                $review = ProductReview::firstOrCreate(['order_item_id' => $item->id], [
                    'product_id' => $item->product_id, 'user_id' => $order->user_id,
                    'rating' => $rating, 'title' => $title, 'content' => $content,
                    'status' => 'approved', 'is_verified_purchase' => true,
                ]);
                if ($i < 2) {
                    ProductReviewImage::firstOrCreate(
                        ['product_review_id' => $review->id, 'image_path' => $item->image_snapshot ?? '/assets/editorial.jpg'],
                        ['sort_order' => 1]
                    );
                }
            }

            foreach ($unverified as [$customerNo, $productSku, $rating, $status, $title, $content, $withImage]) {
                $user = User::where('email', sprintf('khach%02d@example.com', $customerNo))->first();
                $product = Product::where('sku', $productSku)->first();
                if (! $user || ! $product) {
                    continue;
                }
                $review = ProductReview::firstOrCreate(
                    ['user_id' => $user->id, 'product_id' => $product->id, 'order_item_id' => null],
                    [
                        'rating' => $rating, 'title' => $title, 'content' => $content,
                        'status' => $status, 'is_verified_purchase' => false,
                    ]
                );
                if ($withImage) {
                    $image = $product->images()->where('is_primary', true)->value('image_path') ?? '/assets/editorial.jpg';
                    ProductReviewImage::firstOrCreate(
                        ['product_review_id' => $review->id, 'image_path' => $image],
                        ['sort_order' => 1]
                    );
                }
            }
        });
    }
}
