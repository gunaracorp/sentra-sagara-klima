<?php
/**
 * SENTRA SAGARA KLIMA CMS — QR Code Generator (Roadmap #40)
 * ----------------------------------------------
 * Generator QR Model 2 murni-PHP (tanpa library eksternal) sesuai
 * ISO/IEC 18004: mode BYTE (UTF-8), versi 1–20, level ECC L/M/Q/H
 * dengan "boost" otomatis ke level lebih tinggi bila masih muat,
 * pemilihan mask otomatis via skor penalti standar, dan renderer
 * PNG berbasis GD (dengan quiet zone 4 modul).
 *
 * Implementasi algoritma standar (Reed–Solomon GF(2^8/0x11D), zigzag
 * placement, BCH format/version bits, 8 pola mask + penalti) — konstanta
 * tabel ECC per blok mengikuti tabel resmi ISO 18004 Tabel 13.
 *
 * Pemakaian:
 *   $matrix = qr_matrix('https://sagaraklima.web.id/produk/x');   // bool[][]
 *   $png    = qr_png('https://…', 8);                               // binary PNG
 */

declare(strict_types=1);

/* Tabel resmi ISO/IEC 18004 Tabel 13 — jumlah codeword ECC per blok,
   indeks [level][versi] (indeks 0 tidak dipakai). */
const QR_ECC_PER_BLOCK = [
    /* L */ [-1, 7, 10, 15, 20, 26, 18, 20, 24, 30, 18, 20, 24, 26, 30, 22, 24, 28, 30, 28, 28],
    /* M */ [-1, 10, 16, 26, 18, 24, 16, 18, 22, 22, 26, 30, 22, 22, 24, 24, 28, 28, 26, 26, 26],
    /* Q */ [-1, 13, 22, 18, 26, 18, 24, 18, 22, 20, 24, 28, 26, 24, 20, 30, 24, 28, 28, 26, 30],
    /* H */ [-1, 17, 28, 22, 16, 22, 28, 26, 26, 24, 28, 24, 28, 22, 24, 24, 30, 28, 28, 26, 28],
];

/* Tabel resmi ISO/IEC 18004 Tabel 13 — jumlah blok Reed–Solomon. */
const QR_NUM_BLOCKS = [
    /* L */ [-1, 1, 1, 1, 1, 1, 2, 2, 2, 2, 4, 4, 4, 4, 4, 6, 6, 6, 6, 7, 8],
    /* M */ [-1, 1, 1, 1, 2, 2, 4, 4, 4, 5, 5, 5, 8, 9, 9, 10, 10, 11, 13, 14, 16],
    /* Q */ [-1, 1, 1, 2, 2, 4, 4, 6, 6, 8, 8, 8, 10, 12, 16, 12, 17, 16, 18, 21, 20],
    /* H */ [-1, 1, 1, 2, 4, 4, 4, 5, 6, 8, 8, 11, 11, 16, 16, 18, 16, 19, 21, 25, 25],
];

/* formatBits level ECC (urutan internal) — Q dipetakan 3, H 2 (standar). */
const QR_LEVELS = ['L' => 0, 'M' => 1, 'Q' => 2, 'H' => 3];
const QR_FORMAT_BITS = [1, 0, 3, 2]; /* L=1, M=0, Q=3, H=2 (2-bit format) */

/**
 * Modul data mentah tersedia pada versi tertentu (setelah pola fungsi dikurang).
 */
function qr_raw_data_modules(int $ver): int
{
    $size = $ver * 4 + 17;
    $result = $size * $size;
    $result -= 8 * 8 * 3;          /* 3 finder + separator */
    $result -= 15 * 2 + 1;         /* format info + dark module */
    $result -= ($size - 16) * 2;   /* timing patterns */
    if ($ver >= 2) {
        $numAlign = intdiv($ver, 7) + 2;
        $result -= ($numAlign - 1) ** 2 * 25;
        $result -= ($numAlign - 2) * 2 * 20;
        if ($ver >= 7) {
            $result -= 6 * 3 * 2;  /* version info */
        }
    }
    return $result;
}

/** Jumlah codeword DATA untuk versi + level tertentu. */
function qr_num_data_codewords(int $ver, int $lvl): int
{
    return intdiv(qr_raw_data_modules($ver), 8)
        - QR_ECC_PER_BLOCK[$lvl][$ver] * QR_NUM_BLOCKS[$lvl][$ver];
}

/** Polinomial pembagi Reed–Solomon derajat tertentu (koefisien terendah di akhir). */
function qr_rs_divisor(int $degree): array
{
    $result = array_fill(0, $degree, 0);
    $result[$degree - 1] = 1;
    $root = 1;
    for ($i = 0; $i < $degree; $i++) {
        for ($j = 0; $j < $degree; $j++) {
            $result[$j] = qr_rs_mul($result[$j], $root);
            if ($j + 1 < $degree) {
                $result[$j] ^= $result[$j + 1];
            }
        }
        $root = qr_rs_mul($root, 0x02);
    }
    return $result;
}

/** Sisa pembagian polinomial (codeword ECC) untuk data & pembagi. */
function qr_rs_remainder(array $data, array $divisor): array
{
    $result = array_fill(0, count($divisor), 0);
    foreach ($data as $b) {
        $factor = ($b ^ array_shift($result));
        $result[] = 0;
        foreach ($result as $i => $v) {
            $result[$i] = $v ^ qr_rs_mul($divisor[$i], $factor);
        }
    }
    return $result;
}

/** Perkalian di GF(2^8) modulo 0x11D (Russian peasant). */
function qr_rs_mul(int $x, int $y): int
{
    $z = 0;
    for ($i = 7; $i >= 0; $i--) {
        $z = (($z << 1) ^ (($z >> 7) * 0x11D)) & 0xFF;
        $z ^= (($y >> $i) & 1) * $x;
    }
    return $z & 0xFF;
}

/**
 * Encode string UTF-8 (byte mode) → matriks QR bool[][].
 * Versi terkecil yang memuat data dipilih otomatis; ECC "di-boost"
 * bila versi tetap sama; mask dipilih otomatis via skor penalti.
 *
 * @return array{m: bool[][], size: int, ver: int, mask: int}
 */
function qr_matrix(string $data, string $ecl = 'M'): array
{
    $lvl = QR_LEVELS[strtoupper($ecl)] ?? 1;
    $bytes = mb_convert_encoding($data, 'UTF-8', 'UTF-8');
    $len = strlen($bytes);
    if ($len === 0) {
        throw new InvalidArgumentException('QR: data kosong');
    }

    /* Pilih versi terkecil (1–20) yang memuat data pada level awal. */
    $ver = 0;
    $usedBits = 0;
    for ($v = 1; $v <= 20; $v++) {
        $ccBits = $v < 10 ? 8 : 16;
        $usedBits = 4 + $ccBits + $len * 8;
        if ($usedBits <= qr_num_data_codewords($v, $lvl) * 8) {
            $ver = $v;
            break;
        }
    }
    if ($ver === 0) {
        throw new RuntimeException('QR: data terlalu panjang (maks ~1.380 byte pada versi 20-L)');
    }

    /* Boost ECC: naikkan level bila data masih muat pada versi sama. */
    foreach (QR_LEVELS as $name => $cand) {
        if ($usedBits <= qr_num_data_codewords($ver, $cand) * 8) {
            $lvl = $cand;
        }
    }

    /* Bitbuffer: mode(4) + panjang + data + terminator + pad byte. */
    $bits = '';
    $bits .= str_pad(decbin(4), 4, '0', STR_PAD_LEFT);           /* mode byte = 0100 */
    $ccBits = $ver < 10 ? 8 : 16;
    $bits .= str_pad(decbin($len), $ccBits, '0', STR_PAD_LEFT);
    for ($i = 0; $i < $len; $i++) {
        $bits .= str_pad(decbin(ord($bytes[$i])), 8, '0', STR_PAD_LEFT);
    }
    $capBits = qr_num_data_codewords($ver, $lvl) * 8;
    $bits .= str_repeat('0', min(4, $capBits - strlen($bits)));
    $bits .= str_repeat('0', (8 - strlen($bits) % 8) % 8);
    $pad = 0xEC;
    while (strlen($bits) < $capBits) {
        $bits .= str_pad(decbin($pad), 8, '0', STR_PAD_LEFT);
        $pad ^= 0xEC ^ 0x11;
    }

    /* Bungkus bit → codeword data. */
    $dataCw = [];
    for ($i = 0; $i < strlen($bits); $i += 8) {
        $dataCw[] = bindec(substr($bits, $i, 8));
    }

    /* ECC + interleave antar blok. */
    $numBlocks = QR_NUM_BLOCKS[$lvl][$ver];
    $blockEccLen = QR_ECC_PER_BLOCK[$lvl][$ver];
    $rawCw = intdiv(qr_raw_data_modules($ver), 8);
    $numShort = $numBlocks - $rawCw % $numBlocks;
    $shortLen = intdiv($rawCw, $numBlocks);
    $blocks = [];
    $k = 0;
    $divisor = qr_rs_divisor($blockEccLen);
    for ($i = 0; $i < $numBlocks; $i++) {
        $datLen = $shortLen - $blockEccLen + ($i < $numShort ? 0 : 1);
        $dat = array_slice($dataCw, $k, $datLen);
        $k += $datLen;
        /* Blok selalu berukuran shortLen+1: blok "pendek" membawa 1 slot
           pad nol tepat setelah data (indeks shortLen - blockEccLen) yang
           DILEWATI saat interleave — semantik resmi ISO 18004. */
        $block = array_fill(0, $shortLen + 1, 0);
        for ($t = 0; $t < $datLen; $t++) {
            $block[$t] = $dat[$t];
        }
        $ecc = qr_rs_remainder($dat, $divisor);
        for ($t = 0; $t < $blockEccLen; $t++) {
            $block[$shortLen + 1 - $blockEccLen + $t] = $ecc[$t];
        }
        $blocks[] = $block;
    }
    $allCw = [];
    for ($i = 0, $k = 0; $i < count($blocks[0]); $i++) {
        for ($j = 0; $j < $numBlocks; $j++) {
            if ($i !== $shortLen - $blockEccLen || $j >= $numShort) {
                $allCw[$k++] = $blocks[$j][$i];
            }
        }
    }

    /* Bangun matriks. */
    $size = $ver * 4 + 17;
    $m = array_fill(0, $size, array_fill(0, $size, false));
    $fn = array_fill(0, $size, array_fill(0, $size, false));
    $setFn = function (int $x, int $y, bool $dark) use (&$m, &$fn, $size): void {
        if ($x >= 0 && $x < $size && $y >= 0 && $y < $size) {
            $m[$y][$x] = $dark;
            $fn[$y][$x] = true;
        }
    };

    /* Timing + finder + alignment + format dummy + version. */
    for ($i = 0; $i < $size; $i++) {
        $setFn(6, $i, $i % 2 === 0);
        $setFn($i, 6, $i % 2 === 0);
    }
    foreach ([[3, 3], [$size - 4, 3], [3, $size - 4]] as [$fx, $fy]) {
        for ($dy = -4; $dy <= 4; $dy++) {
            for ($dx = -4; $dx <= 4; $dx++) {
                $dist = max(abs($dx), abs($dy));
                $setFn($fx + $dx, $fy + $dy, $dist !== 2 && $dist !== 4);
            }
        }
    }
    if ($ver >= 2) {
        $numAlign = intdiv($ver, 7) + 2;
        $step = intdiv($ver * 8 + $numAlign * 3 + 5, ($numAlign * 4 - 4)) * 2;
        $pos = [];
        for ($i = 0, $p = $size - 7; $i < $numAlign; $i++, $p -= $step) {
            $pos[] = $p;
        }
        $pos[$numAlign - 1] = 6;
        $pos = array_reverse($pos);
        $n = count($pos);
        for ($i = 0; $i < $n; $i++) {
            for ($j = 0; $j < $n; $j++) {
                if (!(($i === 0 && $j === 0) || ($i === 0 && $j === $n - 1) || ($i === $n - 1 && $j === 0))) {
                    for ($dy = -2; $dy <= 2; $dy++) {
                        for ($dx = -2; $dx <= 2; $dx++) {
                            $setFn($pos[$i] + $dx, $pos[$j] + $dy, max(abs($dx), abs($dy)) !== 1);
                        }
                    }
                }
            }
        }
    }
    /* Format bits (dummy mask 0, ditimpa belakangan) — versi ≥7 juga. */
    $drawFormat = function (int $msk) use ($lvl, &$m, &$fn, $size, $setFn): void {
        $data = QR_FORMAT_BITS[$lvl] << 3 | $msk;
        $rem = $data;
        for ($i = 0; $i < 10; $i++) {
            $rem = (($rem << 1) ^ (($rem >> 9) * 0x537)) & 0x7FF;
        }
        $bits15 = (($data << 10 | $rem) ^ 0x5412) & 0x7FFF;
        for ($i = 0; $i <= 5; $i++) {
            $setFn(8, $i, (($bits15 >> $i) & 1) === 1);
        }
        $setFn(8, 7, (($bits15 >> 6) & 1) === 1);
        $setFn(8, 8, (($bits15 >> 7) & 1) === 1);
        $setFn(7, 8, (($bits15 >> 8) & 1) === 1);
        for ($i = 9; $i < 15; $i++) {
            $setFn(14 - $i, 8, (($bits15 >> $i) & 1) === 1);
        }
        for ($i = 0; $i < 8; $i++) {
            $setFn($size - 1 - $i, 8, (($bits15 >> $i) & 1) === 1);
        }
        for ($i = 8; $i < 15; $i++) {
            $setFn(8, $size - 15 + $i, (($bits15 >> $i) & 1) === 1);
        }
        $setFn(8, $size - 8, true);
    };
    $drawFormat(0);
    if ($ver >= 7) {
        $rem = $ver;
        for ($i = 0; $i < 12; $i++) {
            $rem = (($rem << 1) ^ (($rem >> 11) * 0x1F25)) & 0x1FFFF;
        }
        $bits18 = ($ver << 12 | $rem) & 0x3FFFF;
        for ($i = 0; $i < 18; $i++) {
            $bit = (($bits18 >> $i) & 1) === 1;
            $a = $size - 11 + $i % 3;
            $b = intdiv($i, 3);
            $setFn($a, $b, $bit);
            $setFn($b, $a, $bit);
        }
    }

    /* Tempatkan codeword zigzag. */
    $i = 0;
    $total = count($allCw) * 8;
    for ($right = $size - 1; $right >= 1; $right -= 2) {
        if ($right === 6) {
            $right = 5;
        }
        for ($vert = 0; $vert < $size; $vert++) {
            for ($j = 0; $j < 2; $j++) {
                $x = $right - $j;
                $upward = (($right + 1) & 2) === 0;
                $y = $upward ? $size - 1 - $vert : $vert;
                if (!$fn[$y][$x] && $i < $total) {
                    $m[$y][$x] = (($allCw[$i >> 3] >> (7 - ($i & 7))) & 1) === 1;
                    $i++;
                }
            }
        }
    }

    /* Mask otomatis via skor penalti. */
    $maskFn = function (int $msk) use (&$m, $fn, $size): void {
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                $invert = match ($msk) {
                    0 => ($x + $y) % 2 === 0,
                    1 => $y % 2 === 0,
                    2 => $x % 3 === 0,
                    3 => ($x + $y) % 3 === 0,
                    4 => (intdiv($x, 3) + intdiv($y, 2)) % 2 === 0,
                    5 => ($x * $y) % 2 + ($x * $y) % 3 === 0,
                    6 => (($x * $y) % 2 + ($x * $y) % 3) % 2 === 0,
                    default => ((($x + $y) % 2 + ($x * $y) % 3) % 2) === 0,
                };
                if ($invert && !$fn[$y][$x]) {
                    $m[$y][$x] = !$m[$y][$x];
                }
            }
        }
    };
    $penalty = function () use (&$m, $size): int {
        $N1 = 3;
        $N2 = 3;
        $N3 = 40;
        $N4 = 10;
        $res = 0;
        $countPatterns = function (array $rh): int {
            $n = $rh[1];
            $core = $n > 0 && $rh[2] === $n && $rh[3] === $n * 3 && $rh[4] === $n && $rh[5] === $n;
            return ($core && $rh[0] >= $n * 4 && $rh[6] >= $n ? 1 : 0)
                + ($core && $rh[6] >= $n * 4 && $rh[0] >= $n ? 1 : 0);
        };
        $addHist = function (int $run, array &$rh) use ($size): void {
            if ($rh[0] === 0) {
                $run += $size;
            }
            array_unshift($rh, $run);
            array_pop($rh);
        };
        for ($y = 0; $y < $size; $y++) {   /* baris */
            $runColor = false;
            $run = 0;
            $rh = [0, 0, 0, 0, 0, 0, 0];
            for ($x = 0; $x < $size; $x++) {
                if ($m[$y][$x] === $runColor) {
                    $run++;
                    if ($run === 5) {
                        $res += $N1;
                    } elseif ($run > 5) {
                        $res++;
                    }
                } else {
                    $addHist($run, $rh);
                    if (!$runColor) {
                        $res += $countPatterns($rh) * $N3;
                    }
                    $runColor = $m[$y][$x];
                    $run = 1;
                }
            }
            if ($runColor) {
                $addHist($run, $rh);
                $run = 0;
            }
            $run += $size;
            $addHist($run, $rh);
            $res += $countPatterns($rh) * $N3;
        }
        for ($x = 0; $x < $size; $x++) {   /* kolom */
            $runColor = false;
            $run = 0;
            $rh = [0, 0, 0, 0, 0, 0, 0];
            for ($y = 0; $y < $size; $y++) {
                if ($m[$y][$x] === $runColor) {
                    $run++;
                    if ($run === 5) {
                        $res += $N1;
                    } elseif ($run > 5) {
                        $res++;
                    }
                } else {
                    $addHist($run, $rh);
                    if (!$runColor) {
                        $res += $countPatterns($rh) * $N3;
                    }
                    $runColor = $m[$y][$x];
                    $run = 1;
                }
            }
            if ($runColor) {
                $addHist($run, $rh);
                $run = 0;
            }
            $run += $size;
            $addHist($run, $rh);
            $res += $countPatterns($rh) * $N3;
        }
        for ($y = 0; $y < $size - 1; $y++) {   /* blok 2×2 */
            for ($x = 0; $x < $size - 1; $x++) {
                $c = $m[$y][$x];
                if ($c === $m[$y][$x + 1] && $c === $m[$y + 1][$x] && $c === $m[$y + 1][$x + 1]) {
                    $res += $N2;
                }
            }
        }
        $dark = 0;
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if ($m[$y][$x]) {
                    $dark++;
                }
            }
        }
        $totalM = $size * $size;
        $k = intdiv(abs($dark * 20 - $totalM * 10) + $totalM - 1, $totalM) - 1;
        $res += $k * $N4;
        return $res;
    };
    $best = 0;
    $bestPen = PHP_INT_MAX;
    for ($msk = 0; $msk < 8; $msk++) {
        $maskFn($msk);
        $drawFormat($msk);
        $pen = $penalty();
        if ($pen < $bestPen) {
            $bestPen = $pen;
            $best = $msk;
        }
        $maskFn($msk);   /* XOR sama → unmask */
    }
    $maskFn($best);
    $drawFormat($best);

    return ['m' => $m, 'size' => $size, 'ver' => $ver, 'mask' => $best];
}

/**
 * Render matriks QR → binary PNG (GD). Margin quiet zone default 4 modul.
 */
function qr_png(string $data, int $scale = 8, int $margin = 4, string $ecl = 'M'): string
{
    $q = qr_matrix($data, $ecl);
    $m = $q['m'];
    $size = $q['size'];
    $px = ($size + 2 * $margin) * $scale;
    $img = imagecreatetruecolor($px, $px);
    $white = imagecolorallocate($img, 255, 255, 255);
    $black = imagecolorallocate($img, 0, 0, 0);
    imagefill($img, 0, 0, $white);
    for ($y = 0; $y < $size; $y++) {
        for ($x = 0; $x < $size; $x++) {
            if ($m[$y][$x]) {
                imagefilledrectangle(
                    $img,
                    ($x + $margin) * $scale,
                    ($y + $margin) * $scale,
                    ($x + $margin + 1) * $scale - 1,
                    ($y + $margin + 1) * $scale - 1,
                    $black
                );
            }
        }
    }
    ob_start();
    imagepng($img, null, 6);
    $bin = (string)ob_get_clean();
    imagedestroy($img);
    return $bin;
}
