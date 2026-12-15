<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Giai đoạn 10 – Final Testing: hồi quy lỗi trùng tên hàm global trong
 * Admin Blade (fieldErr của form sản phẩm bị fieldErr của catalog ghi đè
 * khiến "Thêm sản phẩm" sập khi chưa mở form catalog; fmtDateTime trùng
 * làm đổi định dạng ngày giờ toàn Admin).
 */
class AdminFinalTestingTest extends TestCase
{
    public function test_admin_blade_has_no_duplicate_global_function_names(): void
    {
        $blade = file_get_contents(resource_path('views/admin/app.blade.php'));

        // Chỉ tính khai báo ở đầu dòng (global trong IIFE); hàm lồng nhau được thụt lề.
        preg_match_all('/^function ([A-Za-z0-9_]+)\(/m', $blade, $matches);
        $counts = array_count_values($matches[1]);
        $duplicates = array_keys(array_filter($counts, fn ($c) => $c > 1));

        $this->assertSame([], $duplicates,
            'Hàm global trùng tên trong Admin Blade: '.implode(', ', $duplicates));
    }

    public function test_admin_page_renders_login_shell(): void
    {
        $this->get('/admin')->assertOk()->assertSee('VELNORA DAILY', false);
        $this->get('/admin/login')->assertOk();
    }
}
