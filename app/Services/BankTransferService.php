<?php

namespace App\Services;

use App\Models\Order;
use App\Support\QrCodeSvg;

/**
 * Chuyển khoản ngân hàng qua VietQR (NAPAS) cho đơn bank_transfer.
 *
 * Payload EMVCo động theo từng đơn: BIN ngân hàng + số tài khoản của shop,
 * số tiền = grand_total (VND nguyên), nội dung chứa mã đơn để đối soát.
 * Đơn vẫn chờ thanh toán; Admin kiểm tra tiền vào rồi mark_paid thủ công —
 * service này không xác nhận thanh toán và không gọi cổng thanh toán.
 */
class BankTransferService
{
    /** Thông tin ngân hàng công khai hiển thị ở checkout (trước khi đặt hàng). */
    public function publicInfo(): ?array
    {
        if (! config('bank_transfer.enabled')) {
            return null;
        }

        return [
            'bank_name' => (string) config('bank_transfer.bank_name'),
            'bank_bin' => (string) config('bank_transfer.bank_bin'),
            'account_holder' => (string) config('bank_transfer.account_holder'),
            'account_number' => (string) config('bank_transfer.account_number'),
            'qr_image_url' => url((string) config('bank_transfer.qr_image')),
            'content_format' => trim((string) config('bank_transfer.content_prefix')).' {mã đơn hàng}',
        ];
    }

    /**
     * Thông tin chuyển khoản của một đơn bank_transfer chưa thanh toán.
     * Trả null cho COD, đơn đã thanh toán/hủy/hoàn tiền để tránh chuyển trùng.
     */
    public function forOrder(Order $order): ?array
    {
        $info = $this->publicInfo();
        if ($info === null) {
            return null;
        }
        $code = $order->relationLoaded('paymentMethod')
            ? $order->paymentMethod?->code
            : $order->paymentMethod()->value('code');
        if ($code !== 'bank_transfer') {
            return null;
        }
        if (in_array($order->payment_status, ['paid', 'cancelled', 'refunded', 'refund_pending'], true)
            || $order->order_status === 'cancelled') {
            return null;
        }

        $amount = (int) round((float) $order->grand_total);
        $content = $this->transferContent($order->order_number);
        $payload = $this->vietQrPayload($amount, $content);

        return array_merge($info, [
            'amount' => (string) $amount,
            'transfer_content' => $content,
            'qr_payload' => $payload,
            'qr_svg' => QrCodeSvg::svg($payload),
        ]);
    }

    /** Nội dung chuyển khoản: không dấu, chỉ chữ/số/khoảng trắng/gạch ngang. */
    public function transferContent(string $orderNumber): string
    {
        $prefix = trim((string) config('bank_transfer.content_prefix', 'VELNORA'));
        $content = strtoupper($prefix.' '.$orderNumber);
        $content = preg_replace('/[^A-Z0-9 \-]/', '', $content) ?? '';
        $content = preg_replace('/\s+/', ' ', trim($content)) ?? '';

        return mb_substr($content, 0, 50);
    }

    /**
     * Payload VietQR EMVCo (NAPAS): 38 = merchant account (A000000727 +
     * BIN + số tài khoản + QRIBFTTA), 53 = VND (704), 54 = số tiền,
     * 58 = VN, 62/08 = nội dung, 63 = CRC16-CCITT.
     */
    public function vietQrPayload(int $amount, string $content): string
    {
        $merchantAccount = $this->tlv('00', 'A000000727')
            .$this->tlv('01', $this->tlv('00', (string) config('bank_transfer.bank_bin'))
                .$this->tlv('01', (string) config('bank_transfer.account_number')))
            .$this->tlv('02', 'QRIBFTTA');

        $payload = $this->tlv('00', '01')
            .$this->tlv('01', '12') // QR động (có số tiền/nội dung)
            .$this->tlv('38', $merchantAccount)
            .$this->tlv('53', '704')
            .$this->tlv('54', (string) $amount)
            .$this->tlv('58', 'VN')
            .$this->tlv('62', $this->tlv('08', $content))
            .'6304';

        return $payload.$this->crc16($payload);
    }

    private function tlv(string $tag, string $value): string
    {
        return $tag.str_pad((string) strlen($value), 2, '0', STR_PAD_LEFT).$value;
    }

    /** CRC16-CCITT (poly 0x1021, init 0xFFFF) dạng hex 4 ký tự viết hoa. */
    public function crc16(string $data): string
    {
        $crc = 0xFFFF;
        foreach (str_split($data) as $char) {
            $crc ^= ord($char) << 8;
            for ($i = 0; $i < 8; $i++) {
                $crc = ($crc & 0x8000) !== 0
                    ? (($crc << 1) ^ 0x1021) & 0xFFFF
                    : ($crc << 1) & 0xFFFF;
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }
}
