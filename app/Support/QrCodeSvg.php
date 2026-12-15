<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Bộ mã hóa QR tối thiểu (byte mode, mức sửa lỗi M, version 1–10) render SVG.
 *
 * Dự án không có thư viện QR trong vendor và không cài package mới, nên
 * encoder này tự cài đặt theo chuẩn QR Code Model 2: Reed–Solomon trên
 * GF(256), interleaving khối, function patterns, format/version bits và
 * mask. Payload VietQR của một đơn (~130 ký tự) nằm trong version 8–9.
 * Ma trận đã được đối chiếu với thư viện QR độc lập khi phát triển.
 */
class QrCodeSvg
{
    /** Tổng codeword theo version 1–10. */
    private const TOTAL_CODEWORDS = [26, 44, 70, 100, 134, 172, 196, 242, 292, 346];

    /** Codeword sửa lỗi mỗi khối, mức M, version 1–10. */
    private const ECC_PER_BLOCK_M = [10, 16, 26, 18, 24, 16, 18, 22, 22, 26];

    /** Số khối sửa lỗi, mức M, version 1–10. */
    private const NUM_BLOCKS_M = [1, 1, 1, 2, 2, 4, 4, 4, 5, 5];

    /** Tâm alignment pattern theo version 2–10 (version 1 không có). */
    private const ALIGNMENT_CENTERS = [
        [], [6, 18], [6, 22], [6, 26], [6, 30],
        [6, 34], [6, 22, 38], [6, 24, 42], [6, 26, 46], [6, 28, 50],
    ];

    /** Bit dư (remainder bits) theo version 1–10. */
    private const REMAINDER_BITS = [0, 7, 7, 7, 7, 7, 0, 0, 0, 0];

    /**
     * Mã hóa chuỗi thành ma trận module (true = ô đen), chưa gồm quiet zone.
     *
     * @return array<int, array<int, bool>>
     */
    public static function matrix(string $text, ?int $forceMask = null): array
    {
        $bytes = array_values(unpack('C*', $text) ?: []);
        $version = self::chooseVersion(count($bytes));
        $dataCodewords = self::dataCodewords($bytes, $version);
        $allCodewords = self::addEccAndInterleave($dataCodewords, $version);

        $bits = [];
        foreach ($allCodewords as $cw) {
            for ($i = 7; $i >= 0; $i--) {
                $bits[] = ($cw >> $i) & 1;
            }
        }
        for ($i = 0; $i < self::REMAINDER_BITS[$version - 1]; $i++) {
            $bits[] = 0;
        }

        $best = null;
        $bestPenalty = PHP_INT_MAX;
        $masks = $forceMask !== null ? [$forceMask] : range(0, 7);
        foreach ($masks as $mask) {
            $matrix = self::drawMatrix($version, $bits, $mask);
            $penalty = self::penalty($matrix);
            if ($penalty < $bestPenalty) {
                $bestPenalty = $penalty;
                $best = $matrix;
            }
        }

        return $best;
    }

    /** Render SVG (quiet zone 4 module) từ payload. */
    public static function svg(string $text, int $quietZone = 4): string
    {
        $matrix = self::matrix($text);
        $size = count($matrix);
        $total = $size + $quietZone * 2;
        $path = '';
        foreach ($matrix as $y => $row) {
            $x = 0;
            while ($x < $size) {
                if (! $row[$x]) {
                    $x++;
                    continue;
                }
                $start = $x;
                while ($x < $size && $row[$x]) {
                    $x++;
                }
                $len = $x - $start;
                $path .= 'M'.($start + $quietZone).' '.($y + $quietZone).'h'.$len.'v1h-'.$len.'z';
            }
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$total.' '.$total.'" '
            .'shape-rendering="crispEdges" role="img" aria-label="Mã VietQR chuyển khoản">'
            .'<rect width="'.$total.'" height="'.$total.'" fill="#ffffff"/>'
            .'<path d="'.$path.'" fill="#000000"/></svg>';
    }

    private static function chooseVersion(int $byteLength): int
    {
        for ($version = 1; $version <= 10; $version++) {
            $dataBits = self::dataCapacityCodewords($version) * 8;
            $needed = 4 + ($version <= 9 ? 8 : 16) + $byteLength * 8;
            if ($needed <= $dataBits) {
                return $version;
            }
        }

        throw new InvalidArgumentException('Payload quá dài cho QR version 10 mức M.');
    }

    private static function dataCapacityCodewords(int $version): int
    {
        return self::TOTAL_CODEWORDS[$version - 1]
            - self::ECC_PER_BLOCK_M[$version - 1] * self::NUM_BLOCKS_M[$version - 1];
    }

    /** @param int[] $bytes @return int[] */
    private static function dataCodewords(array $bytes, int $version): array
    {
        $capacityBits = self::dataCapacityCodewords($version) * 8;
        $bits = [];
        $append = function (int $value, int $length) use (&$bits) {
            for ($i = $length - 1; $i >= 0; $i--) {
                $bits[] = ($value >> $i) & 1;
            }
        };
        $append(0b0100, 4); // byte mode
        $append(count($bytes), $version <= 9 ? 8 : 16);
        foreach ($bytes as $byte) {
            $append($byte, 8);
        }
        // Terminator + căn byte + pad bytes EC/11 luân phiên.
        $append(0, min(4, $capacityBits - count($bits)));
        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }
        for ($pad = 0xEC; count($bits) < $capacityBits; $pad ^= 0xEC ^ 0x11) {
            $append($pad, 8);
        }

        $codewords = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $cw = 0;
            for ($j = 0; $j < 8; $j++) {
                $cw = ($cw << 1) | $bits[$i + $j];
            }
            $codewords[] = $cw;
        }

        return $codewords;
    }

    /** @param int[] $data @return int[] */
    private static function addEccAndInterleave(array $data, int $version): array
    {
        $numBlocks = self::NUM_BLOCKS_M[$version - 1];
        $eccLen = self::ECC_PER_BLOCK_M[$version - 1];
        $total = self::TOTAL_CODEWORDS[$version - 1];
        $shortBlockLen = intdiv($total, $numBlocks);
        $longBlocks = $total % $numBlocks;
        $divisor = self::reedSolomonDivisor($eccLen);

        $blocks = [];
        $offset = 0;
        for ($i = 0; $i < $numBlocks; $i++) {
            $dataLen = $shortBlockLen - $eccLen + ($i >= $numBlocks - $longBlocks ? 1 : 0);
            $block = array_slice($data, $offset, $dataLen);
            $offset += $dataLen;
            $ecc = self::reedSolomonRemainder($block, $divisor);
            $blocks[] = [$block, $ecc];
        }

        $result = [];
        $maxData = max(array_map(fn ($b) => count($b[0]), $blocks));
        for ($i = 0; $i < $maxData; $i++) {
            foreach ($blocks as [$block]) {
                if ($i < count($block)) {
                    $result[] = $block[$i];
                }
            }
        }
        for ($i = 0; $i < $eccLen; $i++) {
            foreach ($blocks as [, $ecc]) {
                $result[] = $ecc[$i];
            }
        }

        return $result;
    }

    /** @return int[] */
    private static function reedSolomonDivisor(int $degree): array
    {
        $result = array_fill(0, $degree - 1, 0);
        $result[] = 1;
        $root = 1;
        for ($i = 0; $i < $degree; $i++) {
            for ($j = 0; $j < count($result); $j++) {
                $result[$j] = self::galoisMultiply($result[$j], $root);
                if ($j + 1 < count($result)) {
                    $result[$j] ^= $result[$j + 1];
                }
            }
            $root = self::galoisMultiply($root, 0x02);
        }

        return $result;
    }

    /** @param int[] $data @param int[] $divisor @return int[] */
    private static function reedSolomonRemainder(array $data, array $divisor): array
    {
        $result = array_fill(0, count($divisor), 0);
        foreach ($data as $byte) {
            $factor = $byte ^ array_shift($result);
            $result[] = 0;
            foreach ($divisor as $i => $coef) {
                $result[$i] ^= self::galoisMultiply($coef, $factor);
            }
        }

        return $result;
    }

    private static function galoisMultiply(int $x, int $y): int
    {
        $z = 0;
        for ($i = 7; $i >= 0; $i--) {
            $z = ($z << 1) ^ (($z >> 7) * 0x11D);
            if ((($y >> $i) & 1) !== 0) {
                $z ^= $x;
            }
        }

        return $z & 0xFF;
    }

    /**
     * @param int[] $bits
     * @return array<int, array<int, bool>>
     */
    private static function drawMatrix(int $version, array $bits, int $mask): array
    {
        $size = $version * 4 + 17;
        $modules = array_fill(0, $size, array_fill(0, $size, false));
        $isFunction = array_fill(0, $size, array_fill(0, $size, false));
        $set = function (int $x, int $y, bool $dark) use (&$modules, &$isFunction, $size) {
            if ($x >= 0 && $x < $size && $y >= 0 && $y < $size) {
                $modules[$y][$x] = $dark;
                $isFunction[$y][$x] = true;
            }
        };

        // Timing patterns.
        for ($i = 0; $i < $size; $i++) {
            $set(6, $i, $i % 2 === 0);
            $set($i, 6, $i % 2 === 0);
        }
        // Finder patterns + separators.
        foreach ([[3, 3], [$size - 4, 3], [3, $size - 4]] as [$cx, $cy]) {
            for ($dy = -4; $dy <= 4; $dy++) {
                for ($dx = -4; $dx <= 4; $dx++) {
                    $dist = max(abs($dx), abs($dy));
                    $set($cx + $dx, $cy + $dy, $dist !== 2 && $dist !== 4);
                }
            }
        }
        // Alignment patterns.
        $centers = self::ALIGNMENT_CENTERS[$version - 1];
        foreach ($centers as $cy) {
            foreach ($centers as $cx) {
                $skip = ($cx === $centers[0] && $cy === $centers[0])
                    || ($cx === $centers[0] && $cy === $centers[count($centers) - 1])
                    || ($cx === $centers[count($centers) - 1] && $cy === $centers[0]);
                if ($skip) {
                    continue;
                }
                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $set($cx + $dx, $cy + $dy, max(abs($dx), abs($dy)) !== 1);
                    }
                }
            }
        }
        // Format bits (dự phòng vị trí) + version bits.
        self::drawFormatBits($modules, $isFunction, $mask);
        if ($version >= 7) {
            $rem = $version;
            for ($i = 0; $i < 12; $i++) {
                $rem = ($rem << 1) ^ (($rem >> 11) * 0x1F25);
            }
            $versionBits = ($version << 12) | ($rem & 0xFFF);
            for ($i = 0; $i < 18; $i++) {
                $dark = (($versionBits >> $i) & 1) !== 0;
                $set($size - 11 + $i % 3, intdiv($i, 3), $dark);
                $set(intdiv($i, 3), $size - 11 + $i % 3, $dark);
            }
        }

        // Đặt data bits theo zigzag từ góc dưới phải, bỏ qua cột timing 6.
        $i = 0;
        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($vert = 0; $vert < $size; $vert++) {
                for ($j = 0; $j < 2; $j++) {
                    $x = $right - $j;
                    $upward = (($right + 1) & 2) === 0;
                    $y = $upward ? $size - 1 - $vert : $vert;
                    if (! $isFunction[$y][$x] && $i < count($bits)) {
                        $dark = $bits[$i] === 1;
                        if (self::maskBit($mask, $x, $y)) {
                            $dark = ! $dark;
                        }
                        $modules[$y][$x] = $dark;
                        $i++;
                    }
                }
            }
        }

        return $modules;
    }

    private static function drawFormatBits(array &$modules, array &$isFunction, int $mask): void
    {
        $size = count($modules);
        // Mức M có format bits 00.
        $data = $mask;
        $rem = $data;
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
        }
        $bits = (($data << 10) | ($rem & 0x3FF)) ^ 0x5412;
        $set = function (int $x, int $y, bool $dark) use (&$modules, &$isFunction) {
            $modules[$y][$x] = $dark;
            $isFunction[$y][$x] = true;
        };
        for ($i = 0; $i <= 5; $i++) {
            $set(8, $i, self::bit($bits, $i));
        }
        $set(8, 7, self::bit($bits, 6));
        $set(8, 8, self::bit($bits, 7));
        $set(7, 8, self::bit($bits, 8));
        for ($i = 9; $i < 15; $i++) {
            $set(14 - $i, 8, self::bit($bits, $i));
        }
        for ($i = 0; $i < 8; $i++) {
            $set($size - 1 - $i, 8, self::bit($bits, $i));
        }
        for ($i = 8; $i < 15; $i++) {
            $set(8, $size - 15 + $i, self::bit($bits, $i));
        }
        $set(8, $size - 8, true); // dark module
    }

    private static function bit(int $value, int $i): bool
    {
        return (($value >> $i) & 1) !== 0;
    }

    private static function maskBit(int $mask, int $x, int $y): bool
    {
        return match ($mask) {
            0 => ($x + $y) % 2 === 0,
            1 => $y % 2 === 0,
            2 => $x % 3 === 0,
            3 => ($x + $y) % 3 === 0,
            4 => (intdiv($x, 3) + intdiv($y, 2)) % 2 === 0,
            5 => ($x * $y) % 2 + ($x * $y) % 3 === 0,
            6 => (($x * $y) % 2 + ($x * $y) % 3) % 2 === 0,
            7 => (($x + $y) % 2 + ($x * $y) % 3) % 2 === 0,
            default => throw new InvalidArgumentException('Mask QR không hợp lệ.'),
        };
    }

    /** Điểm phạt đơn giản để chọn mask dễ quét (không bắt buộc theo chuẩn). */
    private static function penalty(array $matrix): int
    {
        $size = count($matrix);
        $penalty = 0;
        $lines = $matrix;
        for ($x = 0; $x < $size; $x++) {
            $lines[] = array_column($matrix, $x);
        }
        foreach ($lines as $line) {
            $runColor = $line[0];
            $runLen = 1;
            for ($i = 1; $i < $size; $i++) {
                if ($line[$i] === $runColor) {
                    $runLen++;
                } else {
                    if ($runLen >= 5) {
                        $penalty += 3 + ($runLen - 5);
                    }
                    $runColor = $line[$i];
                    $runLen = 1;
                }
            }
            if ($runLen >= 5) {
                $penalty += 3 + ($runLen - 5);
            }
        }
        for ($y = 0; $y < $size - 1; $y++) {
            for ($x = 0; $x < $size - 1; $x++) {
                if ($matrix[$y][$x] === $matrix[$y][$x + 1]
                    && $matrix[$y][$x] === $matrix[$y + 1][$x]
                    && $matrix[$y][$x] === $matrix[$y + 1][$x + 1]) {
                    $penalty += 3;
                }
            }
        }
        $dark = 0;
        foreach ($matrix as $row) {
            $dark += count(array_filter($row));
        }
        $percent = $dark * 100 / ($size * $size);
        $penalty += (int) (abs($percent - 50) / 5) * 10;

        return $penalty;
    }
}
