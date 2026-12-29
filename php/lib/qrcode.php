<?php
declare(strict_types=1);

/**
 * Pure-PHP QR Code generator (Byte mode, ECC Level M, Versions 1–10).
 * Zero external dependencies — outputs standards-compliant SVG / data URI.
 */

function qrcode_gf_mul(int $a, int $b): int
{
    static $exp = null;
    static $log = null;
    if ($exp === null) {
        $exp = array_fill(0, 512, 0);
        $log = array_fill(0, 256, 0);
        $x = 1;
        for ($i = 0; $i < 255; $i++) {
            $exp[$i] = $x;
            $log[$x] = $i;
            $x <<= 1;
            if (($x & 0x100) !== 0) {
                $x ^= 0x11d;
            }
        }
        for ($i = 255; $i < 512; $i++) {
            $exp[$i] = $exp[$i - 255];
        }
    }
    if ($a === 0 || $b === 0) {
        return 0;
    }
    return $exp[$log[$a] + $log[$b]];
}

/** @return int[] */
function qrcode_rs_poly(int $degree): array
{
    static $cache = [];
    if (isset($cache[$degree])) {
        return $cache[$degree];
    }
    $poly = [1];
    $root = 1;
    for ($i = 0; $i < $degree; $i++) {
        $next = array_fill(0, count($poly) + 1, 0);
        foreach ($poly as $j => $coeff) {
            $next[$j] ^= $coeff;
            $next[$j + 1] ^= qrcode_gf_mul($coeff, $root);
        }
        $poly = $next;
        $root = qrcode_gf_mul($root, 2);
    }
    return $cache[$degree] = $poly;
}

/**
 * @param int[] $data
 * @return int[]
 */
function qrcode_rs_remainder(array $data, int $ecCount): array
{
    $gen = qrcode_rs_poly($ecCount);
    $rem = array_fill(0, $ecCount, 0);
    foreach ($data as $byte) {
        $factor = $byte ^ $rem[0];
        array_shift($rem);
        $rem[] = 0;
        if ($factor !== 0) {
            for ($i = 0; $i < $ecCount; $i++) {
                $rem[$i] ^= qrcode_gf_mul($gen[$i + 1], $factor);
            }
        }
    }
    return $rem;
}

/**
 * QR Version 1–10 table for ECC Level M:
 * [totalDataBytes, ecBytesPerBlock, group1Blocks, group1Data, group2Blocks, group2Data, alignmentCenters]
 * @return array<int, array{0:int,1:int,2:int,3:int,4:int,5:int,6:int[]}>
 */
function qrcode_version_table(): array
{
    return [
        1  => [16,  10, 1, 16, 0, 0,  []],
        2  => [28,  16, 1, 28, 0, 0,  [6, 18]],
        3  => [44,  26, 1, 44, 0, 0,  [6, 22]],
        4  => [64,  18, 2, 32, 0, 0,  [6, 26]],
        5  => [86,  24, 2, 43, 0, 0,  [6, 30]],
        6  => [108, 16, 4, 27, 0, 0,  [6, 34]],
        7  => [124, 18, 4, 31, 0, 0,  [6, 22, 38]],
        8  => [154, 22, 2, 38, 2, 39, [6, 24, 42]],
        9  => [182, 22, 3, 36, 2, 37, [6, 26, 46]],
        10 => [216, 26, 4, 43, 1, 44, [6, 28, 50]],
    ];
}

/** @return array<int, array<int, bool>> */
function qrcode_matrix(string $text): array
{
    $bytes = array_values(unpack('C*', $text) ?: []);
    $len = count($bytes);
    $table = qrcode_version_table();
    $version = 0;
    foreach ($table as $v => $spec) {
        $countBits = $v <= 9 ? 8 : 16;
        $maxBytes = intdiv($spec[0] * 8 - 4 - $countBits, 8);
        if ($len <= $maxBytes) {
            $version = $v;
            break;
        }
    }
    if ($version === 0) {
        throw new InvalidArgumentException('QR payload too long');
    }

    [$totalData, $ecPerBlock, $g1Blocks, $g1Data, $g2Blocks, $g2Data, $aligns] = $table[$version];

    // 1. Encode bit stream (Byte mode = 0100)
    $bits = [];
    $pushBits = static function (int $val, int $width) use (&$bits): void {
        for ($i = $width - 1; $i >= 0; $i--) {
            $bits[] = ($val >> $i) & 1;
        }
    };
    $pushBits(0b0100, 4);
    $pushBits($len, $version <= 9 ? 8 : 16);
    foreach ($bytes as $b) {
        $pushBits($b, 8);
    }
    $capacityBits = $totalData * 8;
    $termLen = min(4, $capacityBits - count($bits));
    for ($i = 0; $i < $termLen; $i++) {
        $bits[] = 0;
    }
    while (count($bits) % 8 !== 0) {
        $bits[] = 0;
    }
    $dataBytes = [];
    for ($i = 0; $i < count($bits); $i += 8) {
        $byte = 0;
        for ($j = 0; $j < 8; $j++) {
            $byte = ($byte << 1) | $bits[$i + $j];
        }
        $dataBytes[] = $byte;
    }
    $pad = [0xec, 0x11];
    $padIdx = 0;
    while (count($dataBytes) < $totalData) {
        $dataBytes[] = $pad[$padIdx];
        $padIdx ^= 1;
    }

    // 2. Split into blocks + compute Reed-Solomon EC + interleave
    $blocks = [];
    $ecBlocks = [];
    $offset = 0;
    for ($i = 0; $i < $g1Blocks; $i++) {
        $blk = array_slice($dataBytes, $offset, $g1Data);
        $offset += $g1Data;
        $blocks[] = $blk;
        $ecBlocks[] = qrcode_rs_remainder($blk, $ecPerBlock);
    }
    for ($i = 0; $i < $g2Blocks; $i++) {
        $blk = array_slice($dataBytes, $offset, $g2Data);
        $offset += $g2Data;
        $blocks[] = $blk;
        $ecBlocks[] = qrcode_rs_remainder($blk, $ecPerBlock);
    }
    $codewords = [];
    $maxDataLen = max($g1Data, $g2Data);
    for ($i = 0; $i < $maxDataLen; $i++) {
        foreach ($blocks as $blk) {
            if (isset($blk[$i])) {
                $codewords[] = $blk[$i];
            }
        }
    }
    for ($i = 0; $i < $ecPerBlock; $i++) {
        foreach ($ecBlocks as $ec) {
            $codewords[] = $ec[$i];
        }
    }

    // 3. Build function patterns
    $size = $version * 4 + 17;
    $modules = array_fill(0, $size, array_fill(0, $size, false));
    $isFunc = array_fill(0, $size, array_fill(0, $size, false));

    $setFunc = static function (int $r, int $c, bool $dark) use (&$modules, &$isFunc, $size): void {
        if ($r >= 0 && $r < $size && $c >= 0 && $c < $size) {
            $modules[$r][$c] = $dark;
            $isFunc[$r][$c] = true;
        }
    };

    // Finder patterns + separators
    foreach ([[0, 0], [0, $size - 7], [$size - 7, 0]] as [$fr, $fc]) {
        for ($dr = -1; $dr <= 7; $dr++) {
            for ($dc = -1; $dc <= 7; $dc++) {
                $dark = ($dr >= 0 && $dr <= 6 && $dc >= 0 && $dc <= 6)
                    && ($dr === 0 || $dr === 6 || $dc === 0 || $dc === 6 || ($dr >= 2 && $dr <= 4 && $dc >= 2 && $dc <= 4));
                $setFunc($fr + $dr, $fc + $dc, $dark);
            }
        }
    }

    // Timing patterns
    for ($i = 8; $i < $size - 8; $i++) {
        $setFunc(6, $i, $i % 2 === 0);
        $setFunc($i, 6, $i % 2 === 0);
    }

    // Alignment patterns
    foreach ($aligns as $ar) {
        foreach ($aligns as $ac) {
            if ($isFunc[$ar][$ac]) {
                continue;
            }
            for ($dr = -2; $dr <= 2; $dr++) {
                for ($dc = -2; $dc <= 2; $dc++) {
                    $dist = max(abs($dr), abs($dc));
                    $setFunc($ar + $dr, $ac + $dc, $dist !== 1);
                }
            }
        }
    }

    // Dark module + reserve format areas
    $setFunc($size - 8, 8, true);
    for ($i = 0; $i <= 8; $i++) {
        if ($i !== 6) {
            $setFunc(8, $i, false);
            $setFunc($i, 8, false);
        }
    }
    for ($i = 0; $i < 8; $i++) {
        $setFunc(8, $size - 1 - $i, false);
    }
    for ($i = 0; $i < 7; $i++) {
        $setFunc($size - 1 - $i, 8, false);
    }

    // Version info (version >= 7)
    if ($version >= 7) {
        $rem = $version;
        for ($i = 0; $i < 12; $i++) {
            $rem = ($rem << 1) ^ ((($rem >> 11) & 1) * 0x1f25);
        }
        $vBits = ($version << 12) | $rem;
        for ($i = 0; $i < 18; $i++) {
            $dark = (($vBits >> $i) & 1) === 1;
            $a = intdiv($i, 3);
            $b = $size - 11 + ($i % 3);
            $setFunc($a, $b, $dark);
            $setFunc($b, $a, $dark);
        }
    }

    // 4. Place data bits in zigzag
    $bitIdx = 0;
    $totalBits = count($codewords) * 8;
    $upward = true;
    for ($col = $size - 1; $col >= 1; $col -= 2) {
        if ($col === 6) {
            $col = 5;
        }
        for ($step = 0; $step < $size; $step++) {
            $row = $upward ? ($size - 1 - $step) : $step;
            for ($dx = 0; $dx < 2; $dx++) {
                $c = $col - $dx;
                if (!$isFunc[$row][$c]) {
                    $dark = false;
                    if ($bitIdx < $totalBits) {
                        $dark = (($codewords[$bitIdx >> 3] >> (7 - ($bitIdx & 7))) & 1) === 1;
                        $bitIdx++;
                    }
                    $modules[$row][$c] = $dark;
                }
            }
        }
        $upward = !$upward;
    }

    // 5. Apply mask 0 ((r + c) % 2 === 0) and write format bits (ECC M = 00, mask 0 = 000)
    $mask = 0;
    for ($r = 0; $r < $size; $r++) {
        for ($c = 0; $c < $size; $c++) {
            if (!$isFunc[$r][$c] && (($r + $c) % 2 === 0)) {
                $modules[$r][$c] = !$modules[$r][$c];
            }
        }
    }

    $fmtData = (0b00 << 3) | $mask; // ECC M = 00
    $rem = $fmtData;
    for ($i = 0; $i < 10; $i++) {
        $rem = ($rem << 1) ^ ((($rem >> 9) & 1) * 0x537);
    }
    $fmtBits = (($fmtData << 10) | $rem) ^ 0x5412;

    for ($i = 0; $i <= 5; $i++) {
        $modules[8][$i] = (($fmtBits >> (14 - $i)) & 1) === 1;
    }
    $modules[8][7] = (($fmtBits >> 8) & 1) === 1;
    $modules[8][8] = (($fmtBits >> 7) & 1) === 1;
    $modules[7][8] = (($fmtBits >> 6) & 1) === 1;
    for ($i = 0; $i <= 5; $i++) {
        $modules[5 - $i][8] = (($fmtBits >> (5 - $i)) & 1) === 1;
    }
    for ($i = 0; $i <= 7; $i++) {
        $modules[8][$size - 1 - $i] = (($fmtBits >> $i) & 1) === 1;
    }
    for ($i = 0; $i <= 6; $i++) {
        $modules[$size - 1 - $i][8] = (($fmtBits >> (14 - $i)) & 1) === 1;
    }

    return $modules;
}

function qrcode_svg(string $text, int $pixelSize = 280): string
{
    $matrix = qrcode_matrix($text);
    $n = count($matrix);
    $quiet = 4;
    $dim = $n + $quiet * 2;
    $paths = [];
    for ($r = 0; $r < $n; $r++) {
        for ($c = 0; $c < $n; $c++) {
            if ($matrix[$r][$c]) {
                $x = $c + $quiet;
                $y = $r + $quiet;
                $paths[] = "M{$x},{$y}h1v1h-1z";
            }
        }
    }
    $d = implode('', $paths);
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $dim . ' ' . $dim
        . '" width="' . $pixelSize . '" height="' . $pixelSize . '" shape-rendering="crispEdges">'
        . '<rect width="100%" height="100%" fill="#ffffff"/>'
        . '<path d="' . $d . '" fill="#111827"/>'
        . '</svg>';
}

function qrcode_data_uri(string $text, int $pixelSize = 280): string
{
    return 'data:image/svg+xml;base64,' . base64_encode(qrcode_svg($text, $pixelSize));
}

/**
 * แบ่งข้อความยาว (รองรับภาษาไทย) เป็นบรรทัดย่อยไม่เกิน $maxLines บรรทัดสำหรับวางใน SVG Poster
 *
 * @return list<string>
 */
function qrcode_wrap_lines(string $text, int $maxChars = 26, int $maxLines = 2): array
{
    $clean = trim((string) preg_replace('/\s+/u', ' ', $text));
    if ($clean === '') {
        return ['กิจกรรมเข้าร่วมงาน'];
    }
    if (mb_strlen($clean, 'UTF-8') <= $maxChars) {
        return [$clean];
    }

    $lines = [];
    $rest = $clean;
    while ($rest !== '' && count($lines) < $maxLines) {
        if (mb_strlen($rest, 'UTF-8') <= $maxChars) {
            $lines[] = $rest;
            $rest = '';
            break;
        }
        if (count($lines) === $maxLines - 1) {
            $lines[] = rtrim(mb_strimwidth($rest, 0, $maxChars, '…', 'UTF-8'));
            $rest = '';
            break;
        }
        $slice = mb_substr($rest, 0, $maxChars + 1, 'UTF-8');
        $breakPos = mb_strrpos($slice, ' ', 0, 'UTF-8');
        if ($breakPos !== false && $breakPos >= (int) floor($maxChars * 0.45)) {
            $lines[] = trim(mb_substr($rest, 0, $breakPos, 'UTF-8'));
            $rest = ltrim(mb_substr($rest, $breakPos + 1, null, 'UTF-8'));
        } else {
            $lines[] = mb_substr($rest, 0, $maxChars, 'UTF-8');
            $rest = ltrim(mb_substr($rest, $maxChars, null, 'UTF-8'));
        }
    }
    return $lines !== [] ? $lines : [$clean];
}

/**
 * Pure-PHP SVG Poster ธีม Rajabhat Expo 2027 (น้ำเงินกรมท่า-ทอง)
 * พร้อมชื่อกิจกรรม สถานที่ QR Code และรหัสสั้น (รองรับภาษาไทยครบ)
 */
function qrcode_poster_svg(string $text, string $title, string $place = '', string $shortCode = '', int $pixelSize = 640): string
{
    $matrix = qrcode_matrix($text);
    $n = count($matrix);
    $quiet = 2;
    $w = 600;
    $h = 800;

    $esc = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_XML1, 'UTF-8');
    $font = "Sarabun, 'Noto Sans Thai', Tahoma, sans-serif";

    $titleLines = qrcode_wrap_lines($title, 26, 2);
    $lineCount = count($titleLines);
    $firstLen = mb_strlen($titleLines[0], 'UTF-8');
    if ($lineCount === 1) {
        $titleSize = $firstLen <= 18 ? 30 : 25;
    } else {
        $titleSize = 23;
    }

    $placeText = trim($place);
    $placeSafe = $placeText !== '' ? $esc(mb_strimwidth($placeText, 0, 52, '…', 'UTF-8')) : '';
    $shortSafe = $esc(trim($shortCode));

    // คำนวณตำแหน่ง Y ของหัวข้อและกล่อง QR ให้สมดุล
    $titleStartY = $lineCount === 1 ? 182 : 172;
    $titleBottomY = $titleStartY + ($lineCount - 1) * 34;
    $placeY = $titleBottomY + 30;
    $dividerY = $placeSafe !== '' ? ($placeY + 18) : ($titleBottomY + 20);

    $qrBox = 368;
    $qrX = ($w - $qrBox) / 2.0;
    $qrY = (float) ($dividerY + 26);
    $cell = $qrBox / ($n + $quiet * 2);

    $paths = [];
    for ($r = 0; $r < $n; $r++) {
        for ($c = 0; $c < $n; $c++) {
            if ($matrix[$r][$c]) {
                $x = round($qrX + ($c + $quiet) * $cell, 2);
                $y = round($qrY + ($r + $quiet) * $cell, 2);
                $s = round($cell, 2);
                $paths[] = "M{$x},{$y}h{$s}v{$s}h-{$s}z";
            }
        }
    }

    $frameX = $qrX - 18;
    $frameY = $qrY - 18;
    $frameW = $qrBox + 36;
    $frameH = $qrBox + 36;
    $cLen = 26;
    $fx2 = $frameX + $frameW;
    $fy2 = $frameY + $frameH;

    $shortPillY = (int) round($frameY + $frameH + 26);
    $hintY = $shortSafe !== '' ? ($shortPillY + 66) : ($shortPillY + 22);
    $outH = (int) round($pixelSize * ($h / $w));

    $titleSvg = '';
    foreach ($titleLines as $idx => $line) {
        $ly = $titleStartY + $idx * 34;
        $titleSvg .= '<text x="300" y="' . $ly . '" text-anchor="middle" font-family="' . $font
            . '" font-size="' . $titleSize . '" font-weight="800" fill="#101f46">' . $esc($line) . '</text>';
    }

    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $w . ' ' . $h . '" width="' . $pixelSize . '" height="' . $outH . '">'
        . '<defs>'
        . '<linearGradient id="qrHdr" x1="0%" y1="0%" x2="100%" y2="100%">'
        . '<stop offset="0%" stop-color="#101f46"/>'
        . '<stop offset="100%" stop-color="#193b78"/>'
        . '</linearGradient>'
        . '<linearGradient id="qrGold" x1="0%" y1="0%" x2="100%" y2="0%">'
        . '<stop offset="0%" stop-color="#c99f4c"/>'
        . '<stop offset="50%" stop-color="#e4c57e"/>'
        . '<stop offset="100%" stop-color="#c99f4c"/>'
        . '</linearGradient>'
        . '<clipPath id="qrCardClip"><rect x="16" y="16" width="568" height="768" rx="26"/></clipPath>'
        . '</defs>'
        . '<rect width="100%" height="100%" fill="#f4f7fc"/>'
        . '<g clip-path="url(#qrCardClip)">'
        . '<rect x="16" y="16" width="568" height="768" fill="#ffffff"/>'
        . '<rect x="16" y="16" width="568" height="114" fill="url(#qrHdr)"/>'
        . '<polygon points="488,16 516,16 474,130 446,130" fill="#d8b36a" opacity="0.28"/>'
        . '<polygon points="526,16 544,16 502,130 484,130" fill="#d8b36a" opacity="0.16"/>'
        . '<rect x="16" y="126" width="568" height="5" fill="url(#qrGold)"/>'
        . '<rect x="142" y="33" width="316" height="30" rx="15" fill="#d8b36a" opacity="0.2"/>'
        . '<text x="300" y="53" text-anchor="middle" font-family="' . $font . '" font-size="13" font-weight="700" letter-spacing="1.2" fill="#f5deab">RAJABHAT EXPO 2027 · CHECK-IN</text>'
        . '<text x="300" y="96" text-anchor="middle" font-family="' . $font . '" font-size="22" font-weight="700" fill="#ffffff">จุดสแกนเช็กอินเข้าร่วมกิจกรรม</text>'
        . $titleSvg
        . ($placeSafe !== '' ? '<text x="300" y="' . $placeY . '" text-anchor="middle" font-family="' . $font . '" font-size="16" font-weight="500" fill="#475569">' . $placeSafe . '</text>' : '')
        . '<rect x="266" y="' . $dividerY . '" width="68" height="4" rx="2" fill="url(#qrGold)"/>'
        . '<rect x="' . $frameX . '" y="' . $frameY . '" width="' . $frameW . '" height="' . $frameH . '" rx="22" fill="#ffffff" stroke="#dce5f2" stroke-width="2"/>'
        . '<path d="M' . ($frameX + 10) . ',' . ($frameY + $cLen) . 'V' . ($frameY + 10) . 'H' . ($frameX + $cLen)
        . 'M' . ($fx2 - $cLen) . ',' . ($frameY + 10) . 'H' . ($fx2 - 10) . 'V' . ($frameY + $cLen)
        . 'M' . ($frameX + 10) . ',' . ($fy2 - $cLen) . 'V' . ($fy2 - 10) . 'H' . ($frameX + $cLen)
        . 'M' . ($fx2 - $cLen) . ',' . ($fy2 - 10) . 'H' . ($fx2 - 10) . 'V' . ($fy2 - $cLen)
        . '" fill="none" stroke="#d8b36a" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>'
        . '<path d="' . implode('', $paths) . '" fill="#101f46" shape-rendering="crispEdges"/>'
        . ($shortSafe !== ''
            ? '<rect x="145" y="' . $shortPillY . '" width="310" height="44" rx="22" fill="#f6f9ff" stroke="#d8b36a" stroke-width="1.8"/>'
              . '<text x="300" y="' . ($shortPillY + 29) . '" text-anchor="middle" font-family="' . $font . '" font-size="19" font-weight="700" fill="#101f46">รหัสสั้น: ' . $shortSafe . '</text>'
            : '')
        . '<text x="300" y="' . $hintY . '" text-anchor="middle" font-family="' . $font . '" font-size="14" font-weight="500" fill="#64748b">เปิดกล้องมือถือสแกน QR Code เพื่อบันทึกการเข้าร่วมกิจกรรม</text>'
        . '</g>'
        . '<rect x="16" y="16" width="568" height="768" rx="26" fill="none" stroke="#d8b36a" stroke-width="3"/>'
        . '</svg>';
}

function qrcode_poster_data_uri(string $text, string $title, string $place = '', string $shortCode = '', int $pixelSize = 640): string
{
    return 'data:image/svg+xml;base64,' . base64_encode(qrcode_poster_svg($text, $title, $place, $shortCode, $pixelSize));
}

function qrcode_png_chunk(string $type, string $data): string
{
    return pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
}

/**
 * Pure-PHP PNG encoder (8-bit grayscale, zero GD dependency — requires only zlib).
 */
function qrcode_png(string $text, int $scale = 12): string
{
    $matrix = qrcode_matrix($text);
    $n = count($matrix);
    $quiet = 4;
    $dim = ($n + $quiet * 2) * $scale;

    $whiteRow = str_repeat("\xFF", $dim);
    $raw = '';
    for ($i = 0; $i < $quiet * $scale; $i++) {
        $raw .= "\x00" . $whiteRow;
    }
    $quietPad = str_repeat("\xFF", $quiet * $scale);
    $darkCell = str_repeat("\x11", $scale);
    $lightCell = str_repeat("\xFF", $scale);
    for ($r = 0; $r < $n; $r++) {
        $line = $quietPad;
        for ($c = 0; $c < $n; $c++) {
            $line .= $matrix[$r][$c] ? $darkCell : $lightCell;
        }
        $line .= $quietPad;
        for ($s = 0; $s < $scale; $s++) {
            $raw .= "\x00" . $line;
        }
    }
    for ($i = 0; $i < $quiet * $scale; $i++) {
        $raw .= "\x00" . $whiteRow;
    }

    $ihdr = pack('NNCCCCC', $dim, $dim, 8, 0, 0, 0, 0);
    $idat = gzcompress($raw, 6);
    if (!is_string($idat)) {
        throw new RuntimeException('PNG compression failed');
    }
    return "\x89PNG\r\n\x1a\n"
        . qrcode_png_chunk('IHDR', $ihdr)
        . qrcode_png_chunk('IDAT', $idat)
        . qrcode_png_chunk('IEND', '');
}

/**
 * Pure-PHP A4 printable vector PDF 1.4 generator (zero external dependencies).
 */
function qrcode_pdf(string $text, string $shortCode = '', string $code = ''): string
{
    $matrix = qrcode_matrix($text);
    $n = count($matrix);
    $pageW = 595.28;
    $pageH = 841.89;
    $qrPt = 320.0;
    $cell = $qrPt / $n;
    $originX = ($pageW - $qrPt) / 2.0;
    $originY = 480.0; // top of QR box in PDF coordinates

    $stream = "0.07 0.10 0.16 rg\n";
    for ($r = 0; $r < $n; $r++) {
        for ($c = 0; $c < $n; $c++) {
            if ($matrix[$r][$c]) {
                $x = $originX + $c * $cell;
                $y = $originY - ($r + 1) * $cell;
                $stream .= sprintf("%.2F %.2F %.2F %.2F re f\n", $x, $y, $cell, $cell);
            }
        }
    }

    $pdfEsc = static fn (string $s): string => str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], preg_replace('/[^\x20-\x7E]/', '', $s) ?? '');
    $caption1 = $pdfEsc('Rajabhat Expo 2027 - Activity Check-in QR');
    $caption2 = $shortCode !== '' ? $pdfEsc('Short Code: ' . $shortCode) : '';
    $caption3 = $code !== '' ? $pdfEsc('QR Code: ' . $code) : '';

    $stream .= "BT /F1 18 Tf 1 0 0 1 115 560 Tm ({$caption1}) Tj ET\n";
    if ($caption2 !== '') {
        $stream .= "BT /F1 16 Tf 1 0 0 1 215 125 Tm ({$caption2}) Tj ET\n";
    }
    if ($caption3 !== '') {
        $stream .= "BT /F2 11 Tf 1 0 0 1 200 100 Tm ({$caption3}) Tj ET\n";
    }

    $objs = [
        1 => "<< /Type /Catalog /Pages 2 0 R >>",
        2 => "<< /Type /Pages /Kids [3 0 R] /Count 1 >>",
        3 => sprintf("<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>", $pageW, $pageH),
        4 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>",
        5 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>",
        6 => "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream",
    ];

    $pdf = "%PDF-1.4\n";
    $offsets = [0];
    foreach ($objs as $num => $body) {
        $offsets[$num] = strlen($pdf);
        $pdf .= "{$num} 0 obj\n{$body}\nendobj\n";
    }
    $xrefPos = strlen($pdf);
    $pdf .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
    for ($i = 1; $i <= count($objs); $i++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
    }
    $pdf .= "trailer\n<< /Size " . (count($objs) + 1) . " /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF";
    return $pdf;
}
