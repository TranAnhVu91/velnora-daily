<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Module Wishlist: schema gốc chỉ có wishlists.user_id (NOT NULL) nên khách
 * vãng lai không thể có wishlist trên server. Migration tối thiểu, cộng thêm:
 * - user_id nullable (wishlist guest không gắn tài khoản);
 * - session_id: bản băm SHA-256 của guest token dùng chung với Cart
 *   (cùng cơ chế carts.session_id, không lưu token gốc);
 * - expires_at: hạn wishlist guest (30 ngày, gia hạn khi có hoạt động).
 * Không đổi dữ liệu hiện có; down() khôi phục nguyên trạng (xóa wishlist
 * guest trước khi đặt lại NOT NULL để rollback không lỗi).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wishlists', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
            $table->string('session_id')->nullable()->index()->after('user_id');
            $table->timestamp('expires_at')->nullable()->after('name');
        });
    }

    public function down(): void
    {
        // Wishlist guest không có user_id — phải xóa trước khi khôi phục NOT NULL.
        DB::table('wishlists')->whereNull('user_id')->delete();

        Schema::table('wishlists', function (Blueprint $table) {
            $table->dropIndex(['session_id']);
            $table->dropColumn(['session_id', 'expires_at']);
            $table->foreignId('user_id')->nullable(false)->change();
        });
    }
};
