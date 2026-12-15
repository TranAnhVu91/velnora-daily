<?php

namespace App\Http\Requests\Api\V1\Admin;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Bộ lọc thời gian Dashboard Admin (Giai đoạn 2), múi giờ Asia/Ho_Chi_Minh. */
class DashboardFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Quyền dashboard.view kiểm tra ở middleware admin.access + controller.
        return true;
    }

    public function rules(): array
    {
        return [
            'preset' => ['nullable', Rule::in(['today', '7d', '30d', 'month', 'last_month', 'year', 'custom'])],
            'from' => ['nullable', 'date_format:Y-m-d', 'required_if:preset,custom'],
            'to' => ['nullable', 'date_format:Y-m-d', 'required_if:preset,custom', 'after_or_equal:from'],
            'top_limit' => ['nullable', 'integer', Rule::in([5, 10, 20])],
            'low_stock_limit' => ['nullable', 'integer', 'min:1', 'max:50'],
            'recent_limit' => ['nullable', 'integer', 'min:1', 'max:20'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($this->input('preset') === 'custom' && $this->filled(['from', 'to'])) {
                $from = CarbonImmutable::parse($this->input('from'));
                $to = CarbonImmutable::parse($this->input('to'));
                if ($from->diffInDays($to) > 366) {
                    $v->errors()->add('to', 'Khoảng thời gian tùy chọn tối đa 367 ngày.');
                }
                if ($to->isAfter(CarbonImmutable::now('Asia/Ho_Chi_Minh')->addDay())) {
                    $v->errors()->add('to', 'Ngày kết thúc không được ở tương lai.');
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'preset.in' => 'Khoảng thời gian không hợp lệ.',
            'from.required_if' => 'Vui lòng chọn ngày bắt đầu.',
            'to.required_if' => 'Vui lòng chọn ngày kết thúc.',
            'to.after_or_equal' => 'Ngày kết thúc phải từ ngày bắt đầu trở đi.',
            'top_limit.in' => 'Số sản phẩm bán chạy chỉ nhận 5, 10 hoặc 20.',
        ];
    }
}
