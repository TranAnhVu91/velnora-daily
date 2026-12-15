<?php

namespace Tests\Unit;

use App\Services\BankTransferService;
use App\Support\QrCodeSvg;
use Tests\TestCase;

class BankTransferServiceTest extends TestCase
{
    private BankTransferService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(BankTransferService::class);
    }

    public function test_vietqr_payload_contains_bin_account_amount_and_order_content(): void
    {
        $content = $this->service->transferContent('VDN-20261214-ABC123');
        $payload = $this->service->vietQrPayload(1790000, $content);

        $this->assertSame('VELNORA VDN-20261214-ABC123', $content);
        $this->assertStringStartsWith('000201010212', $payload);
        $this->assertStringContainsString('0010A000000727', $payload);
        $this->assertStringContainsString('0006970432', $payload); // BIN VPBank
        $this->assertStringContainsString('01100888652645', $payload); // số tài khoản
        $this->assertStringContainsString('0208QRIBFTTA', $payload);
        $this->assertStringContainsString('5303704', $payload); // VND
        $this->assertStringContainsString('54071790000', $payload); // số tiền
        $this->assertStringContainsString('5802VN', $payload);
        $this->assertStringContainsString('0827VELNORA VDN-20261214-ABC123', $payload);
        // CRC ở cuối khớp CRC16-CCITT của phần còn lại.
        $this->assertSame(
            $this->service->crc16(substr($payload, 0, -4)),
            substr($payload, -4)
        );
    }

    public function test_crc16_known_vector(): void
    {
        // CRC-16/CCITT-FALSE của "123456789" là 0x29B1.
        $this->assertSame('29B1', $this->service->crc16('123456789'));
    }

    public function test_transfer_content_is_sanitized(): void
    {
        $this->assertSame(
            'VELNORA VDN-20261214-ABC123',
            $this->service->transferContent('VDN-20261214-ABC123')
        );
        $this->assertMatchesRegularExpression(
            '/^[A-Z0-9 \-]+$/',
            $this->service->transferContent('vdn.2026/abc@123')
        );
    }

    public function test_public_info_matches_shop_account(): void
    {
        $info = $this->service->publicInfo();
        $this->assertSame('VPBank', $info['bank_name']);
        $this->assertSame('970432', $info['bank_bin']);
        $this->assertSame('0888652645', $info['account_number']);
        $this->assertStringContainsString('bank-qr-vpbank.jpg', $info['qr_image_url']);
    }

    public function test_qr_matrix_and_svg_render_payload(): void
    {
        $payload = $this->service->vietQrPayload(690000, 'VELNORA VDN-20261214-XYZ789');
        $matrix = QrCodeSvg::matrix($payload);
        $size = count($matrix);
        $this->assertSame(0, ($size - 17) % 4);
        // Finder pattern góc trên trái: hàng đầu 7 ô đen.
        $this->assertSame([true, true, true, true, true, true, true], array_slice($matrix[0], 0, 7));
        $svg = QrCodeSvg::svg($payload);
        $this->assertStringStartsWith('<svg', $svg);
        $this->assertStringContainsString('viewBox="0 0 '.($size + 8).' '.($size + 8).'"', $svg);
    }
}
