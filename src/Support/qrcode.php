<?php
declare(strict_types=1);

// Générateur de QR code autonome (ISO/IEC 18004) : mode octet, correction d'erreur niveau M,
// versions 1 à 15 (jusqu'à 412 octets), sortie SVG. Aucune dépendance et aucun service externe :
// indispensable pour la double authentification, dont la clé secrète ne doit jamais quitter le serveur.

final class QrCode
{
    // Niveau M par version : [codewords EC par bloc, [nb blocs, codewords données], [nb blocs, codewords données]]
    private const BLOCKS_M = [
        1 => [10, [1, 16]], 2 => [16, [1, 28]], 3 => [26, [1, 44]], 4 => [18, [2, 32]], 5 => [24, [2, 43]],
        6 => [16, [4, 27]], 7 => [18, [4, 31]], 8 => [22, [2, 38], [2, 39]], 9 => [22, [3, 36], [2, 37]],
        10 => [26, [4, 43], [1, 44]], 11 => [30, [1, 50], [4, 51]], 12 => [22, [6, 36], [2, 37]],
        13 => [22, [8, 37], [1, 38]], 14 => [24, [4, 40], [5, 41]], 15 => [24, [5, 41], [5, 42]],
    ];
    private const ALIGN = [
        1 => [], 2 => [6, 18], 3 => [6, 22], 4 => [6, 26], 5 => [6, 30], 6 => [6, 34], 7 => [6, 22, 38],
        8 => [6, 24, 42], 9 => [6, 26, 46], 10 => [6, 28, 50], 11 => [6, 30, 54], 12 => [6, 32, 58],
        13 => [6, 34, 62], 14 => [6, 26, 46, 66], 15 => [6, 26, 48, 70],
    ];
    private const REMAINDER = [1 => 0, 2 => 7, 3 => 7, 4 => 7, 5 => 7, 6 => 7, 14 => 3, 15 => 3];

    /** @var array<int,int> */ private static array $exp = [];
    /** @var array<int,int> */ private static array $log = [];

    /** Matrice de modules (true = noir) pour la chaîne donnée. @return list<list<bool>> */
    public static function matrix(string $data): array
    {
        $len = strlen($data);
        $version = 0;
        foreach (self::BLOCKS_M as $v => $b) {
            $dataCw = $b[1][0] * $b[1][1] + (isset($b[2]) ? $b[2][0] * $b[2][1] : 0);
            $bits = 4 + ($v < 10 ? 8 : 16) + 8 * $len;
            if ($bits <= $dataCw * 8) { $version = $v; break; }
        }
        if ($version === 0) throw new InvalidArgumentException('Texte trop long pour le QR code.');

        $codewords = self::interleave(self::dataCodewords($data, $version), $version);
        $size = 17 + 4 * $version;
        [$grid, $reserved] = self::functionPatterns($version, $size);

        // Placement en zigzag des bits de données, de droite à gauche par colonnes de 2
        $bits = '';
        foreach ($codewords as $cw) $bits .= str_pad(decbin($cw), 8, '0', STR_PAD_LEFT);
        $bits .= str_repeat('0', self::REMAINDER[$version] ?? 0);
        $i = 0; $n = strlen($bits);
        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) $right = 5; // la colonne 6 est la ligne de synchronisation verticale
            for ($vert = 0; $vert < $size; $vert++) {
                for ($j = 0; $j < 2; $j++) {
                    $x = $right - $j;
                    $upward = (($right + 1) & 2) === 0;
                    $y = $upward ? $size - 1 - $vert : $vert;
                    if (!$reserved[$y][$x] && $i < $n) { $grid[$y][$x] = $bits[$i] === '1'; $i++; }
                }
            }
        }

        // Choix du masque le moins pénalisant (règles N1 à N4)
        $best = null; $bestScore = PHP_INT_MAX;
        for ($mask = 0; $mask < 8; $mask++) {
            $g = self::applyMask($grid, $reserved, $mask, $size);
            self::drawFormat($g, $mask, $size);
            $score = self::penalty($g, $size);
            if ($score < $bestScore) { $bestScore = $score; $best = $g; }
        }
        return $best;
    }

    /** QR code en SVG (modules carrés, zone de silence de 4 modules), à intégrer directement dans le HTML. */
    public static function svg(string $data, int $pixelSize = 220, string $label = 'QR code'): string
    {
        $m = self::matrix($data);
        $size = count($m);
        $q = 4; $dim = $size + 2 * $q;
        $path = '';
        foreach ($m as $y => $row) {
            foreach ($row as $x => $on) if ($on) $path .= 'M'.($x + $q).' '.($y + $q).'h1v1h-1z';
        }
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$dim.' '.$dim.'" width="'.$pixelSize.'" height="'.$pixelSize
            .'" shape-rendering="crispEdges" role="img" aria-label="'.htmlspecialchars($label, ENT_QUOTES, 'UTF-8').'">'
            .'<rect width="100%" height="100%" fill="#fff"/><path fill="#000" d="'.$path.'"/></svg>';
    }

    // ---------------------------------------------------------------------------------------------

    /** @return list<int> */
    private static function dataCodewords(string $data, int $version): array
    {
        $b = self::BLOCKS_M[$version];
        $capacity = $b[1][0] * $b[1][1] + (isset($b[2]) ? $b[2][0] * $b[2][1] : 0);
        $bits = '0100'.str_pad(decbin(strlen($data)), $version < 10 ? 8 : 16, '0', STR_PAD_LEFT);
        foreach (str_split($data) as $c) $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
        $bits .= str_repeat('0', min(4, $capacity * 8 - strlen($bits)));      // terminateur
        $bits .= str_repeat('0', (8 - strlen($bits) % 8) % 8);                  // alignement sur l'octet
        $out = array_map('bindec', str_split($bits, 8));
        for ($pad = 0; count($out) < $capacity; $pad ^= 1) $out[] = $pad ? 0x11 : 0xEC;
        return array_map('intval', $out);
    }

    /** Découpe en blocs, ajoute la correction Reed-Solomon et entrelace. @return list<int> */
    private static function interleave(array $data, int $version): array
    {
        $b = self::BLOCKS_M[$version];
        $ecLen = $b[0];
        $blocks = [];
        $pos = 0;
        foreach (array_slice($b, 1) as [$count, $len]) {
            for ($k = 0; $k < $count; $k++) { $blocks[] = array_slice($data, $pos, $len); $pos += $len; }
        }
        $gen = self::generator($ecLen);
        $ecBlocks = array_map(fn($blk) => self::rsRemainder($blk, $gen), $blocks);
        $out = [];
        $maxLen = max(array_map('count', $blocks));
        for ($i = 0; $i < $maxLen; $i++) foreach ($blocks as $blk) if (isset($blk[$i])) $out[] = $blk[$i];
        for ($i = 0; $i < $ecLen; $i++) foreach ($ecBlocks as $ec) $out[] = $ec[$i];
        return $out;
    }

    private static function gfInit(): void
    {
        if (self::$exp) return;
        $x = 1;
        for ($i = 0; $i < 255; $i++) {
            self::$exp[$i] = $x; self::$log[$x] = $i;
            $x <<= 1; if ($x & 0x100) $x ^= 0x11D;
        }
        for ($i = 255; $i < 512; $i++) self::$exp[$i] = self::$exp[$i - 255];
    }

    private static function gfMul(int $a, int $b): int
    {
        return ($a === 0 || $b === 0) ? 0 : self::$exp[self::$log[$a] + self::$log[$b]];
    }

    /** Polynôme générateur de degré $deg (coefficients du degré le plus haut au plus bas, le premier vaut 1). @return list<int> */
    private static function generator(int $deg): array
    {
        self::gfInit();
        $g = [1];
        for ($i = 0; $i < $deg; $i++) {
            $next = array_fill(0, count($g) + 1, 0);
            foreach ($g as $j => $c) {
                $next[$j] ^= $c;
                $next[$j + 1] ^= self::gfMul($c, self::$exp[$i]);
            }
            $g = $next;
        }
        return $g;
    }

    /** @return list<int> */
    private static function rsRemainder(array $data, array $gen): array
    {
        $deg = count($gen) - 1;
        $rem = array_merge($data, array_fill(0, $deg, 0));
        $n = count($data);
        for ($i = 0; $i < $n; $i++) {
            $coef = $rem[$i];
            if ($coef === 0) continue;
            for ($j = 1; $j <= $deg; $j++) $rem[$i + $j] ^= self::gfMul($gen[$j], $coef);
        }
        return array_slice($rem, $n);
    }

    /** Motifs fixes (repérage, synchronisation, alignement, zones de format/version). */
    private static function functionPatterns(int $version, int $size): array
    {
        $g = array_fill(0, $size, array_fill(0, $size, false));
        $r = array_fill(0, $size, array_fill(0, $size, false));
        $set = static function (int $x, int $y, bool $on) use (&$g, &$r, $size): void {
            if ($x < 0 || $y < 0 || $x >= $size || $y >= $size) return;
            $g[$y][$x] = $on; $r[$y][$x] = true;
        };
        // Lignes de synchronisation
        for ($i = 0; $i < $size; $i++) { $set(6, $i, $i % 2 === 0); $set($i, 6, $i % 2 === 0); }
        // Motifs de repérage + séparateurs blancs
        foreach ([[3, 3], [$size - 4, 3], [3, $size - 4]] as [$cx, $cy]) {
            for ($dy = -4; $dy <= 4; $dy++) for ($dx = -4; $dx <= 4; $dx++) {
                $d = max(abs($dx), abs($dy));
                $set($cx + $dx, $cy + $dy, $d !== 2 && $d !== 4);
            }
        }
        // Motifs d'alignement (sauf ceux qui chevauchent les repères)
        $pos = self::ALIGN[$version]; $last = count($pos) - 1;
        foreach ($pos as $i => $ay) foreach ($pos as $j => $ax) {
            if (($i === 0 && $j === 0) || ($i === 0 && $j === $last) || ($i === $last && $j === 0)) continue;
            for ($dy = -2; $dy <= 2; $dy++) for ($dx = -2; $dx <= 2; $dx++) $set($ax + $dx, $ay + $dy, max(abs($dx), abs($dy)) !== 1);
        }
        // Réservation des zones de format (remplies après masquage) et module sombre fixe
        for ($i = 0; $i < 9; $i++) { $r[8][$i] = true; $r[$i][8] = true; }
        for ($i = 0; $i < 8; $i++) { $r[8][$size - 1 - $i] = true; $r[$size - 1 - $i][8] = true; }
        $set(8, $size - 8, true);
        // Informations de version (versions 7 et plus)
        if ($version >= 7) {
            $rem = $version;
            for ($i = 0; $i < 12; $i++) $rem = ($rem << 1) ^ ((($rem >> 11) & 1) * 0x1F25);
            $bits = ($version << 12) | $rem;
            for ($i = 0; $i < 18; $i++) {
                $on = (($bits >> $i) & 1) === 1;
                $a = $size - 11 + $i % 3; $b = intdiv($i, 3);
                $set($a, $b, $on); $set($b, $a, $on);
            }
        }
        return [$g, $r];
    }

    private static function applyMask(array $grid, array $reserved, int $mask, int $size): array
    {
        for ($y = 0; $y < $size; $y++) for ($x = 0; $x < $size; $x++) {
            if ($reserved[$y][$x]) continue;
            $flip = match ($mask) {
                0 => ($x + $y) % 2 === 0,
                1 => $y % 2 === 0,
                2 => $x % 3 === 0,
                3 => ($x + $y) % 3 === 0,
                4 => (intdiv($y, 2) + intdiv($x, 3)) % 2 === 0,
                5 => ($x * $y) % 2 + ($x * $y) % 3 === 0,
                6 => (($x * $y) % 2 + ($x * $y) % 3) % 2 === 0,
                default => ((($x + $y) % 2) + ($x * $y) % 3) % 2 === 0,
            };
            if ($flip) $grid[$y][$x] = !$grid[$y][$x];
        }
        return $grid;
    }

    /** Bits de format : niveau M (00) + masque, code BCH(15,5), XOR 0x5412. */
    private static function drawFormat(array &$g, int $mask, int $size): void
    {
        $data = (0b00 << 3) | $mask;
        $rem = $data;
        for ($i = 0; $i < 10; $i++) $rem = ($rem << 1) ^ ((($rem >> 9) & 1) * 0x537);
        $bits = (($data << 10) | $rem) ^ 0x5412;
        $bit = static fn(int $i): bool => (($bits >> $i) & 1) === 1;
        for ($i = 0; $i <= 5; $i++) $g[$i][8] = $bit($i);
        $g[7][8] = $bit(6); $g[8][8] = $bit(7); $g[8][7] = $bit(8);
        for ($i = 9; $i < 15; $i++) $g[8][14 - $i] = $bit($i);
        for ($i = 0; $i < 8; $i++) $g[8][$size - 1 - $i] = $bit($i);
        for ($i = 8; $i < 15; $i++) $g[$size - 15 + $i][8] = $bit($i);
        $g[$size - 8][8] = true;
    }

    private static function penalty(array $g, int $size): int
    {
        $score = 0;
        // N1 : suites de 5 modules ou plus de même couleur (lignes et colonnes) ; N3 : motifs 1:1:3:1:1
        for ($pass = 0; $pass < 2; $pass++) {
            for ($a = 0; $a < $size; $a++) {
                $run = 1; $line = '';
                for ($b = 0; $b < $size; $b++) {
                    $v = $pass === 0 ? $g[$a][$b] : $g[$b][$a];
                    $line .= $v ? '1' : '0';
                    if ($b > 0) {
                        $prev = $pass === 0 ? $g[$a][$b - 1] : $g[$b - 1][$a];
                        if ($v === $prev) { $run++; } else { if ($run >= 5) $score += $run - 2; $run = 1; }
                    }
                }
                if ($run >= 5) $score += $run - 2;
                $score += 40 * (substr_count($line, '10111010000') + substr_count($line, '00001011101'));
            }
        }
        // N2 : blocs 2x2 de même couleur
        for ($y = 0; $y < $size - 1; $y++) for ($x = 0; $x < $size - 1; $x++) {
            $c = $g[$y][$x];
            if ($c === $g[$y][$x + 1] && $c === $g[$y + 1][$x] && $c === $g[$y + 1][$x + 1]) $score += 3;
        }
        // N4 : équilibre noir/blanc
        $dark = 0;
        foreach ($g as $row) foreach ($row as $v) if ($v) $dark++;
        $score += 10 * intdiv(abs($dark * 20 - $size * $size * 10), $size * $size);
        return $score;
    }
}
