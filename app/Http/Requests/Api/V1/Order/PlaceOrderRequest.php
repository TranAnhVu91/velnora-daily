<?php

namespace App\Http\Requests\Api\V1\Order;

use App\Http\Requests\Api\V1\Auth\RegisterRequest;
use App\Services\Api\CheckoutService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Đặt hàng từ giỏ hiện tại. Giá/tổng/mã giảm KHÔNG nhận từ client (chỉ
 * expected_grand_total để phát hiện tổng thay đổi). Idempotency-Key bắt buộc
 * ở header để chống bấm đúp/gửi lại tạo trùng đơn.
 */
class PlaceOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];
        foreach (['customer_name', 'customer_note'] as $field) {
            if (is_string($this->input($field))) {
                $merge[$field] = trim($this->input($field)) ?: null;
            }
        }
        if ($this->has('customer_phone')) {
            $merge['customer_phone'] = RegisterRequest::normalizePhone($this->input('customer_phone'));
        }
        if (is_string($this->input('customer_email'))) {
            $merge['customer_email'] = mb_strtolower(trim($this->input('customer_email'))) ?: null;
        }

        $address = $this->input('shipping_address');
        if (is_array($address)) {
            foreach (['recipient_name', 'province', 'district', 'ward', 'address_line', 'postal_code'] as $field) {
                if (isset($address[$field]) && is_string($address[$field])) {
                    $address[$field] = trim($address[$field]) ?: null;
                }
            }
            if (isset($address['phone'])) {
                $address['phone'] = RegisterRequest::normalizePhone($address['phone']);
            }
            if (isset($address['email']) && is_string($address['email'])) {
                $address['email'] = mb_strtolower(trim($address['email'])) ?: null;
            }
            $address['country_code'] = strtoupper((string) ($address['country_code'] ?? 'VN'));
            $merge['shipping_address'] = $address;
        }
        $this->merge($merge);
    }

    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'min:2', 'max:255'],
            'customer_phone' => ['required', 'string', 'regex:/^0(3|5|7|8|9)\d{8}$/'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'payment_method_code' => ['required', 'string', Rule::in(CheckoutService::STOREFRONT_PAYMENT_CODES)],
            'shipping_method_code' => ['required', 'string', 'max:64'],
            'customer_note' => ['nullable', 'string', 'max:1000'],
            'expected_grand_total' => ['sometimes', 'numeric', 'min:0'],
            'terms_accepted' => ['required', 'accepted'],
            'shipping_address' => ['required', 'array'],
            'shipping_address.recipient_name' => ['required', 'string', 'min:2', 'max:255'],
            'shipping_address.phone' => ['required', 'string', 'regex:/^0(3|5|7|8|9)\d{8}$/'],
            'shipping_address.email' => ['nullable', 'email', 'max:255'],
            'shipping_address.province' => ['required', 'string', 'max:100'],
            'shipping_address.district' => ['nullable', 'string', 'max:100'],
            'shipping_address.ward' => ['nullable', 'string', 'max:100'],
            'shipping_address.address_line' => ['required', 'string', 'min:6', 'max:255'],
            'shipping_address.postal_code' => ['nullable', 'string', 'max:20'],
            'shipping_address.country_code' => ['sometimes', 'string', 'size:2', Rule::in(['VN'])],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $key = (string) $this->header('Idempotency-Key', '');
            if ($key === '' || mb_strlen($key) < 16 || mb_strlen($key) > 128) {
                $validator->errors()->add('idempotency_key', 'Thiếu Idempotency-Key hợp lệ (16–128 ký tự) để chống đặt trùng đơn.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'customer_name.required' => 'Vui lòng nhập họ tên người nhận.',
            'customer_phone.required' => 'Vui lòng nhập số điện thoại.',
            'customer_phone.regex' => 'Số điện thoại Việt Nam cần gồm 10 chữ số, bắt đầu bằng 03, 05, 07, 08 hoặc 09.',
            'customer_email.email' => 'Email chưa đúng định dạng.',
            'payment_method_code.in' => 'Hiện chỉ hỗ trợ thanh toán khi nhận hàng (COD) hoặc chuyển khoản ngân hàng chờ xác nhận.',
            'shipping_method_code.required' => 'Vui lòng chọn phương thức giao hàng.',
            'terms_accepted.accepted' => 'Vui lòng đồng ý với điều khoản và chính sách trước khi đặt hàng.',
            'shipping_address.recipient_name.required' => 'Vui lòng nhập họ tên người nhận.',
            'shipping_address.phone.regex' => 'Số điện thoại người nhận chưa hợp lệ.',
            'shipping_address.province.required' => 'Vui lòng nhập tỉnh / thành phố.',
            'shipping_address.address_line.required' => 'Vui lòng nhập số nhà và tên đường.',
            'shipping_address.address_line.min' => 'Địa chỉ chi tiết cần ít nhất 6 ký tự.',
            'shipping_address.country_code.in' => 'Hiện chỉ hỗ trợ giao hàng tại Việt Nam (VN).',
        ];
    }
}
