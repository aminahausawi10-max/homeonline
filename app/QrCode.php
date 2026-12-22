<?php
declare(strict_types=1);

/**
 * Pure-PHP ISO/IEC 18004 QR Code SVG Generator (Byte Mode, Error Correction Level M).
 * Produces genuine scannable QR codes without requiring GD or external packages.
 */
final class QrCode
{
    private const GF_EXP = [
        1, 2, 4, 8, 16, 32, 64, 128, 29, 58, 116, 232, 205, 135, 19, 38,
        76, 152, 45, 90, 180, 117, 234, 201, 143, 3, 6, 12, 24, 48, 96, 192,
        157, 39, 78, 156, 37, 74, 148, 53, 106, 212, 181, 119, 238, 193, 159, 35,
        70, 140, 5, 10, 20, 40, 80, 160, 93, 186, 105, 210, 185, 111, 222, 161,
        95, 190, 97, 194, 153, 47, 94, 188, 101, 202, 137, 15, 30, 60, 120, 240,
        253, 231, 211, 187, 107, 214, 177, 127, 254, 225, 223, 163, 91, 182, 113, 226,
        217, 175, 67, 134, 17, 34, 68, 136, 13, 26, 52, 104, 208, 189, 103, 206,
        129, 31, 62, 124, 248, 237, 199, 147, 59, 118, 236, 197, 151, 51, 102, 204,
        133, 23, 46, 92, 184, 109, 218, 169, 79, 158, 33, 66, 132, 21, 42, 84,
        168, 77, 154, 41, 82, 164, 85, 170, 73, 146, 57, 114, 228, 213, 183, 115,
        230, 209, 191, 99, 198, 145, 63, 126, 252, 229, 215, 179, 123, 246, 241, 255,
        227, 219, 171, 75, 150, 49, 98, 196, 149, 55, 110, 220, 165, 87, 174, 65,
        130, 25, 50, 100, 200, 141, 7, 14, 28, 56, 112, 224, 221, 167, 83, 166,
        81, 162, 89, 178, 121, 242, 249, 239, 195, 155, 43, 86, 172, 69, 138, 9,
        18, 36, 72, 144, 61, 122, 244, 245, 247, 243, 251, 235, 203, 139, 11, 22,
        44, 88, 176, 125, 250, 233, 207, 131, 27, 54, 108, 216, 173, 71, 142, 1,
    ];

    private const GF_LOG = [
        -1, 0, 1, 25, 2, 50, 26, 198, 3, 223, 51, 238, 27, 104, 199, 75,
        4, 100, 224, 14, 52, 141, 239, 129, 28, 193, 105, 248, 200, 8, 76, 113,
        5, 138, 101, 47, 225, 36, 15, 33, 53, 147, 142, 218, 240, 18, 130, 69,
        29, 181, 194, 125, 106, 39, 249, 185, 201, 154, 9, 120, 77, 228, 114, 166,
        6, 191, 139, 98, 102, 221, 48, 253, 226, 152, 37, 179, 16, 145, 34, 136,
        54, 208, 148, 206, 143, 150, 219, 189, 241, 210, 19, 92, 131, 56, 70, 64,
        30, 66, 182, 163, 195, 72, 126, 110, 107, 58, 40, 84, 250, 133, 186, 61,
        202, 94, 155, 159, 10, 21, 121, 43, 78, 212, 229, 172, 115, 243, 167, 87,
        7, 112, 192, 247, 140, 128, 99, 13, 103, 74, 222, 237, 49, 197, 254, 24,
        227, 165, 153, 119, 38, 184, 180, 124, 17, 68, 146, 217, 35, 32, 137, 46,
        55, 63, 209, 91, 149, 188, 207, 205, 144, 135, 151, 178, 220, 252, 190, 97,
        242, 86, 211, 171, 20, 42, 93, 158, 132, 60, 57, 83, 71, 109, 65, 162,
        31, 45, 67, 216, 183, 123, 164, 118, 196, 23, 73, 236, 127, 12, 111, 246,
        108, 161, 59, 82, 41, 157, 85, 170, 251, 96, 134, 177, 187, 204, 62, 90,
        203, 89, 95, 176, 156, 169, 160, 81, 11, 245, 22, 235, 122, 117, 44, 215,
        79, 174, 213, 233, 230, 231, 173, 232, 116, 214, 244, 234, 168, 80, 88, 175,
    ];

    // Version specs for EC Level M: [totalCodewords, ecPerBlock, g1Blocks, g1Data, g2Blocks, g2Data, alignPositions]
    private const VERSION_SPECS_M = [
        1 => [26, 10, 1, 16, 0, 0, []],
        2 => [44, 16, 1, 28, 0, 0, [6, 18]],
        3 => [70, 26, 1, 44, 0, 0, [6, 22]],
        4 => [100, 18, 2, 32, 0, 0, [6, 26]],
        5 => [134, 24, 2, 43, 0, 0, [6, 30]],
        6 => [172, 16, 4, 27, 0, 0, [6, 34]],
        7 => [196, 18, 4, 31, 0, 0, [6, 22, 38]],
        8 => [242, 22, 2, 38, 2, 39, [6, 24, 42]],
    ];

    // Precomputed 15-bit format strings for EC Level M (00) + mask 0..7, BCH + XOR 0x5412
    private const FORMAT_BITS_M = [
        0 => 0x5412,
        1 => 0x5125,
        2 => 0x5E7C,
        3 => 0x5B4B,
        4 => 0x45F9,
        5 => 0x40CE,
        6 => 0x4F97,
        7 => 0x4AA0,
    ];

    private const VERSION_INFO_BITS = [
        7 => 0x07C94,
        8 => 0x085BC,
    ];

    public static function svg(string $text, int $size = 160, string $darkColor = '#142B45'): string
    {
        $matrix = self::encode($text);
        $n = count($matrix);
        $quiet = 2;
        $total = $n + ($quiet * 2);

        $rects = [];
        for ($r = 0; $r < $n; $r++) {
            for ($c = 0; $c < $n; $c++) {
                if ($matrix[$r][$c] === 1) {
                    $x = $c + $quiet;
                    $y = $r + $quiet;
                    $rects[] = "<rect x=\"{$x}\" y=\"{$y}\" width=\"1\" height=\"1\"/>";
                }
            }
        }

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %d" width="%d" height="%d" role="img" aria-label="QR verification code" shape-rendering="crispEdges"><rect width="%d" height="%d" fill="#ffffff"/><g fill="%s">%s</g></svg>',
            $total,
            $total,
            $size,
            $size,
            $total,
            $total,
            htmlspecialchars($darkColor, ENT_QUOTES, 'UTF-8'),
            implode('', $rects)
        );
    }

    private static function encode(string $text): array
    {
        $bytes = array_values(unpack('C*', $text) ?: []);
        $len = count($bytes);

        $version = 1;
        foreach (self::VERSION_SPECS_M as $v => $spec) {
            $dataCap = ($spec[2] * $spec[3]) + ($spec[4] * $spec[5]);
            // Byte mode overhead: 4 bits mode + 8 bits length + 4 bits terminator (worst case 2 bytes)
            if (($len + 2) <= $dataCap) {
                $version = $v;
                break;
            }
            $version = $v;
        }

        $spec = self::VERSION_SPECS_M[$version];
        $ecPerBlock = $spec[1];
        $g1Blocks = $spec[2];
        $g1Data = $spec[3];
        $g2Blocks = $spec[4];
        $g2Data = $spec[5];
        $totalDataBytes = ($g1Blocks * $g1Data) + ($g2Blocks * $g2Data);

        // Build bitstream (Byte mode: 0100)
        $bits = [];
        self::pushBits($bits, 0b0100, 4);
        self::pushBits($bits, $len, 8);
        foreach ($bytes as $b) {
            self::pushBits($bits, $b, 8);
        }

        $maxBits = $totalDataBytes * 8;
        $termLen = min(4, $maxBits - count($bits));
        self::pushBits($bits, 0, $termLen);
        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }

        $dataCodewords = [];
        for ($i = 0; $i < count($bits); $i += 8) {
            $byte = 0;
            for ($j = 0; $j < 8; $j++) {
                $byte = ($byte << 1) | $bits[$i + $j];
            }
            $dataCodewords[] = $byte;
        }

        $padBytes = [0xEC, 0x11];
        $padIdx = 0;
        while (count($dataCodewords) < $totalDataBytes) {
            $dataCodewords[] = $padBytes[$padIdx % 2];
            $padIdx++;
        }

        // Split into blocks and compute Reed-Solomon EC codewords
        $dataBlocks = [];
        $ecBlocks = [];
        $offset = 0;
        for ($i = 0; $i < $g1Blocks; $i++) {
            $block = array_slice($dataCodewords, $offset, $g1Data);
            $offset += $g1Data;
            $dataBlocks[] = $block;
            $ecBlocks[] = self::rsCompute($block, $ecPerBlock);
        }
        for ($i = 0; $i < $g2Blocks; $i++) {
            $block = array_slice($dataCodewords, $offset, $g2Data);
            $offset += $g2Data;
            $dataBlocks[] = $block;
            $ecBlocks[] = self::rsCompute($block, $ecPerBlock);
        }

        // Interleave data + EC codewords
        $finalBytes = [];
        $maxDataLen = max($g1Data, $g2Data);
        for ($i = 0; $i < $maxDataLen; $i++) {
            foreach ($dataBlocks as $block) {
                if (isset($block[$i])) {
                    $finalBytes[] = $block[$i];
                }
            }
        }
        for ($i = 0; $i < $ecPerBlock; $i++) {
            foreach ($ecBlocks as $ec) {
                $finalBytes[] = $ec[$i];
            }
        }

        // Place modules & choose lowest penalty mask
        $n = 17 + (4 * $version);
        $bestMatrix = null;
        $bestScore = PHP_INT_MAX;

        for ($mask = 0; $mask < 8; $mask++) {
            [$matrix, $reserved] = self::buildBaseMatrix($version, $n, $spec[6]);
            self::placeDataBits($matrix, $reserved, $n, $finalBytes);
            self::applyMask($matrix, $reserved, $n, $mask);
            self::placeFormatAndVersion($matrix, $n, $mask, $version);
            $score = self::penaltyScore($matrix, $n);
            if ($score < $bestScore) {
                $bestScore = $score;
                $bestMatrix = $matrix;
            }
        }

        return $bestMatrix ?? [];
    }

    private static function pushBits(array &$bits, int $val, int $count): void
    {
        for ($i = $count - 1; $i >= 0; $i--) {
            $bits[] = ($val >> $i) & 1;
        }
    }

    private static function gfMul(int $a, int $b): int
    {
        if ($a === 0 || $b === 0) {
            return 0;
        }
        return self::GF_EXP[(self::GF_LOG[$a] + self::GF_LOG[$b]) % 255];
    }

    private static function rsGenerator(int $degree): array
    {
        $poly = [1];
        for ($i = 0; $i < $degree; $i++) {
            $next = array_fill(0, count($poly) + 1, 0);
            $root = self::GF_EXP[$i];
            foreach ($poly as $idx => $coef) {
                $next[$idx] ^= $coef;
                $next[$idx + 1] ^= self::gfMul($coef, $root);
            }
            $poly = $next;
        }
        return $poly;
    }

    private static function rsCompute(array $data, int $ecLen): array
    {
        $gen = self::rsGenerator($ecLen);
        $buf = array_merge($data, array_fill(0, $ecLen, 0));
        $dataLen = count($data);

        for ($i = 0; $i < $dataLen; $i++) {
            $factor = $buf[$i];
            if ($factor !== 0) {
                for ($j = 0; $j <= $ecLen; $j++) {
                    $buf[$i + $j] ^= self::gfMul($gen[$j], $factor);
                }
            }
        }
        return array_slice($buf, $dataLen);
    }

    private static function buildBaseMatrix(int $version, int $n, array $alignPositions): array
    {
        $matrix = array_fill(0, $n, array_fill(0, $n, 0));
        $reserved = array_fill(0, $n, array_fill(0, $n, false));

        // Finder patterns
        self::placeFinder($matrix, $reserved, 0, 0, $n);
        self::placeFinder($matrix, $reserved, 0, $n - 7, $n);
        self::placeFinder($matrix, $reserved, $n - 7, 0, $n);

        // Alignment patterns
        $cnt = count($alignPositions);
        for ($i = 0; $i < $cnt; $i++) {
            for ($j = 0; $j < $cnt; $j++) {
                $r = $alignPositions[$i];
                $c = $alignPositions[$j];
                if ($reserved[$r][$c]) {
                    continue;
                }
                self::placeAlignment($matrix, $reserved, $r, $c);
            }
        }

        // Timing patterns
        for ($i = 8; $i < $n - 8; $i++) {
            $val = ($i % 2 === 0) ? 1 : 0;
            $matrix[6][$i] = $val;
            $reserved[6][$i] = true;
            $matrix[$i][6] = $val;
            $reserved[$i][6] = true;
        }

        // Dark module
        $matrix[(4 * $version) + 9][8] = 1;
        $reserved[(4 * $version) + 9][8] = true;

        // Reserve format info areas
        for ($i = 0; $i < 9; $i++) {
            $reserved[8][$i] = true;
            $reserved[$i][8] = true;
        }
        for ($i = 0; $i < 8; $i++) {
            $reserved[8][$n - 1 - $i] = true;
            $reserved[$n - 1 - $i][8] = true;
        }

        // Reserve version info if version >= 7
        if ($version >= 7) {
            for ($i = 0; $i < 6; $i++) {
                for ($j = 0; $j < 3; $j++) {
                    $reserved[$i][$n - 11 + $j] = true;
                    $reserved[$n - 11 + $j][$i] = true;
                }
            }
        }

        return [$matrix, $reserved];
    }

    private static function placeFinder(array &$matrix, array &$reserved, int $top, int $left, int $n): void
    {
        for ($r = -1; $r <= 7; $r++) {
            for ($c = -1; $c <= 7; $c++) {
                $rr = $top + $r;
                $cc = $left + $c;
                if ($rr < 0 || $rr >= $n || $cc < 0 || $cc >= $n) {
                    continue;
                }
                $inOuter = ($r >= 0 && $r <= 6 && $c >= 0 && $c <= 6);
                $onBorder = ($r === 0 || $r === 6 || $c === 0 || $c === 6);
                $inInner = ($r >= 2 && $r <= 4 && $c >= 2 && $c <= 4);
                $matrix[$rr][$cc] = ($inOuter && ($onBorder || $inInner)) ? 1 : 0;
                $reserved[$rr][$cc] = true;
            }
        }
    }

    private static function placeAlignment(array &$matrix, array &$reserved, int $centerR, int $centerC): void
    {
        for ($r = -2; $r <= 2; $r++) {
            for ($c = -2; $c <= 2; $c++) {
                $val = (abs($r) === 2 || abs($c) === 2 || ($r === 0 && $c === 0)) ? 1 : 0;
                $matrix[$centerR + $r][$centerC + $c] = $val;
                $reserved[$centerR + $r][$centerC + $c] = true;
            }
        }
    }

    private static function placeDataBits(array &$matrix, array $reserved, int $n, array $bytes): void
    {
        $bitIdx = 0;
        $totalBits = count($bytes) * 8;
        $dirUp = true;

        for ($col = $n - 1; $col > 0; $col -= 2) {
            if ($col === 6) {
                $col--;
            }
            for ($step = 0; $step < $n; $step++) {
                $row = $dirUp ? ($n - 1 - $step) : $step;
                for ($dx = 0; $dx < 2; $dx++) {
                    $c = $col - $dx;
                    if ($reserved[$row][$c]) {
                        continue;
                    }
                    $bit = 0;
                    if ($bitIdx < $totalBits) {
                        $byteVal = $bytes[(int)($bitIdx / 8)];
                        $bit = ($byteVal >> (7 - ($bitIdx % 8))) & 1;
                        $bitIdx++;
                    }
                    $matrix[$row][$c] = $bit;
                }
            }
            $dirUp = !$dirUp;
        }
    }

    private static function applyMask(array &$matrix, array $reserved, int $n, int $mask): void
    {
        for ($r = 0; $r < $n; $r++) {
            for ($c = 0; $c < $n; $c++) {
                if ($reserved[$r][$c]) {
                    continue;
                }
                $invert = match ($mask) {
                    0 => (($r + $c) % 2) === 0,
                    1 => ($r % 2) === 0,
                    2 => ($c % 3) === 0,
                    3 => (($r + $c) % 3) === 0,
                    4 => (((int)($r / 2) + (int)($c / 3)) % 2) === 0,
                    5 => ((($r * $c) % 2) + (($r * $c) % 3)) === 0,
                    6 => (((($r * $c) % 2) + (($r * $c) % 3)) % 2) === 0,
                    7 => (((($r + $c) % 2) + (($r * $c) % 3)) % 2) === 0,
                    default => false,
                };
                if ($invert) {
                    $matrix[$r][$c] ^= 1;
                }
            }
        }
    }

    private static function placeFormatAndVersion(array &$matrix, int $n, int $mask, int $version): void
    {
        $fmt = self::FORMAT_BITS_M[$mask];
        for ($i = 0; $i <= 5; $i++) {
            $bit = ($fmt >> $i) & 1;
            $matrix[8][$i] = $bit;
            $matrix[$n - 1 - $i][8] = $bit;
        }
        $matrix[8][7] = ($fmt >> 6) & 1;
        $matrix[$n - 7][8] = ($fmt >> 6) & 1;

        $matrix[8][8] = ($fmt >> 7) & 1;
        $matrix[8][$n - 8] = ($fmt >> 7) & 1;

        $matrix[7][8] = ($fmt >> 8) & 1;
        $matrix[8][$n - 7] = ($fmt >> 8) & 1;

        for ($i = 9; $i < 15; $i++) {
            $bit = ($fmt >> $i) & 1;
            $matrix[14 - $i][8] = $bit;
            $matrix[8][$n - 15 + $i] = $bit;
        }

        if ($version >= 7 && isset(self::VERSION_INFO_BITS[$version])) {
            $vBits = self::VERSION_INFO_BITS[$version];
            for ($i = 0; $i < 18; $i++) {
                $bit = ($vBits >> $i) & 1;
                $r = (int)($i / 3);
                $c = $n - 11 + ($i % 3);
                $matrix[$r][$c] = $bit;
                $matrix[$c][$r] = $bit;
            }
        }
    }

    private static function penaltyScore(array $matrix, int $n): int
    {
        $score = 0;
        // Rule 1: consecutive modules
        for ($r = 0; $r < $n; $r++) {
            $run = 1;
            for ($c = 1; $c < $n; $c++) {
                if ($matrix[$r][$c] === $matrix[$r][$c - 1]) {
                    $run++;
                } else {
                    if ($run >= 5) {
                        $score += 3 + ($run - 5);
                    }
                    $run = 1;
                }
            }
            if ($run >= 5) {
                $score += 3 + ($run - 5);
            }
        }
        for ($c = 0; $c < $n; $c++) {
            $run = 1;
            for ($r = 1; $r < $n; $r++) {
                if ($matrix[$r][$c] === $matrix[$r - 1][$c]) {
                    $run++;
                } else {
                    if ($run >= 5) {
                        $score += 3 + ($run - 5);
                    }
                    $run = 1;
                }
            }
            if ($run >= 5) {
                $score += 3 + ($run - 5);
            }
        }
        // Rule 2: 2x2 blocks
        for ($r = 0; $r < $n - 1; $r++) {
            for ($c = 0; $c < $n - 1; $c++) {
                $v = $matrix[$r][$c];
                if ($v === $matrix[$r][$c + 1] && $v === $matrix[$r + 1][$c] && $v === $matrix[$r + 1][$c + 1]) {
                    $score += 3;
                }
            }
        }
        return $score;
    }
}
