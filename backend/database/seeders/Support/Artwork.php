<?php

namespace Database\Seeders\Support;

use App\Services\ImageOptimizer;
use Illuminate\Support\Facades\Storage;

/**
 * Generates clean, branded artwork (product cards, category tiles, logos, hero banners)
 * with GD at seed time so the shop never ships with hotlinked or broken images.
 */
class Artwork
{
    private const FONT_BOLD = __DIR__.'/../../../resources/fonts/Cairo-Bold.ttf';

    private const INK = [24, 27, 34];
    private const MUTED = [98, 106, 122];
    private const PAPER = [247, 248, 250];

    public static function store(string $dir, string $basename, callable $draw, int $width = 1200, int $height = 900): string
    {
        $disk = Storage::disk('public');
        $relative = trim($dir, '/').'/'.$basename.'.png';
        $disk->makeDirectory(trim($dir, '/'));
        $full = $disk->path($relative);

        $im = imagecreatetruecolor($width, $height);
        imageantialias($im, true);
        imagealphablending($im, true);
        imagefilledrectangle($im, 0, 0, $width, $height, self::rgb($im, self::PAPER));
        $draw($im, $width, $height);
        imagepng($im, $full, 6);
        imagedestroy($im);

        return app(ImageOptimizer::class)->optimizeExisting($relative);
    }

    public static function rgb($im, array $c, int $alpha = 0)
    {
        return imagecolorallocatealpha($im, $c[0], $c[1], $c[2], $alpha);
    }

    public static function hex($im, string $hex)
    {
        $hex = ltrim($hex, '#');
        return imagecolorallocate($im, hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2)));
    }

    public static function gradient($im, int $w, int $h, array $from, array $to, bool $vertical = true): void
    {
        $steps = $vertical ? $h : $w;
        for ($i = 0; $i < $steps; $i++) {
            $t = $steps > 1 ? $i / ($steps - 1) : 0;
            $c = [
                (int) round($from[0] + ($to[0] - $from[0]) * $t),
                (int) round($from[1] + ($to[1] - $from[1]) * $t),
                (int) round($from[2] + ($to[2] - $from[2]) * $t),
            ];
            $col = imagecolorallocate($im, $c[0], $c[1], $c[2]);
            if ($vertical) {
                imageline($im, 0, $i, $w, $i, $col);
            } else {
                imageline($im, $i, 0, $i, $h, $col);
            }
        }
    }

    public static function roundedRect($im, int $x1, int $y1, int $x2, int $y2, int $r, $color): void
    {
        if ($r <= 0) {
            imagefilledrectangle($im, $x1, $y1, $x2, $y2, $color);
            return;
        }
        $r = min($r, (int) floor(($x2 - $x1) / 2), (int) floor(($y2 - $y1) / 2));
        imagefilledrectangle($im, $x1 + $r, $y1, $x2 - $r, $y2, $color);
        imagefilledrectangle($im, $x1, $y1 + $r, $x2, $y2 - $r, $color);
        imagefilledellipse($im, $x1 + $r, $y1 + $r, $r * 2, $r * 2, $color);
        imagefilledellipse($im, $x2 - $r, $y1 + $r, $r * 2, $r * 2, $color);
        imagefilledellipse($im, $x1 + $r, $y2 - $r, $r * 2, $r * 2, $color);
        imagefilledellipse($im, $x2 - $r, $y2 - $r, $r * 2, $r * 2, $color);
    }

    public static function roundedOutline($im, int $x1, int $y1, int $x2, int $y2, int $r, $color, int $thickness = 3): void
    {
        imagesetthickness($im, $thickness);
        imagerectangle($im, $x1, $y1, $x2, $y2, $color);
        imagearc($im, $x1 + $r, $y1 + $r, $r * 2, $r * 2, 180, 270, $color);
        imagearc($im, $x2 - $r, $y1 + $r, $r * 2, $r * 2, 270, 360, $color);
        imagearc($im, $x2 - $r, $y2 - $r, $r * 2, $r * 2, 0, 90, $color);
        imagearc($im, $x1 + $r, $y2 - $r, $r * 2, $r * 2, 90, 180, $color);
        imagefilledrectangle($im, $x1 + $r, $y1, $x2 - $r, $y1, $color);
        imagefilledrectangle($im, $x1 + $r, $y2 - $thickness + 1, $x2 - $r, $y2, $color);
        imagefilledrectangle($im, $x1, $y1 + $r, $x1 + $thickness - 1, $y2 - $r, $color);
        imagefilledrectangle($im, $x2 - $thickness + 1, $y1 + $r, $x2, $y2 - $r, $color);
        imagesetthickness($im, 1);
    }

    public static function text($im, float $size, int $x, int $y, $color, string $text, string $anchor = 'left', float $angle = 0): array
    {
        // imagettfbbox angle: 0 = left to right. For RTL anchors we shift using measured width.
        $box = imagettfbbox($size, $angle, self::FONT_BOLD, $text);
        $width = abs($box[2] - $box[0]);
        if ($anchor === 'center') {
            $x = (int) round($x - $width / 2);
        } elseif ($anchor === 'right') {
            $x = (int) round($x - $width);
        }
        imagettftext($im, $size, $angle, $x, $y, $color, self::FONT_BOLD, $text);
        return ['x' => $x, 'y' => $y, 'width' => $width];
    }

    public static function wrapText($im, float $size, int $x, int $y, $color, string $text, int $maxWidth, int $lineHeight): void
    {
        $words = preg_split('/\s+/', trim($text)) ?: [];
        $line = '';
        foreach ($words as $word) {
            $try = $line === '' ? $word : $line.' '.$word;
            $box = imagettfbbox($size, 0, self::FONT_BOLD, $try);
            if (abs($box[2] - $box[0]) > $maxWidth && $line !== '') {
                self::text($im, $size, $x, $y, $color, $line);
                $y += $lineHeight;
                $line = $word;
            } else {
                $line = $try;
            }
        }
        if ($line !== '') {
            self::text($im, $size, $x, $y, $color, $line);
        }
    }

    /**
     * Draw a simple flat illustration for a component category, centred in the given box.
     */
    public static function pictogram($im, string $kind, int $cx, int $cy, int $size, string $accentHex, string $inkHex = '#1b1f27'): void
    {
        $accent = self::hex($im, $accentHex);
        $ink = self::hex($im, $inkHex);
        $paper = self::hex($im, '#ffffff');
        $soft = self::hex($im, '#dfe3ea');
        $s = $size;
        $t = max(4, (int) round($s / 40));

        switch ($kind) {
            case 'cpu':
                // pins
                for ($i = 0; $i < 9; $i++) {
                    $off = (int) ($cx - $s * 0.32 + $i * ($s * 0.08));
                    imagefilledrectangle($im, $off, (int) ($cy - $s * 0.48), $off + (int) ($s * 0.035), (int) ($cy - $s * 0.38), $ink);
                    imagefilledrectangle($im, $off, (int) ($cy + $s * 0.38), $off + (int) ($s * 0.035), (int) ($cy + $s * 0.48), $ink);
                    $offY = (int) ($cy - $s * 0.32 + $i * ($s * 0.08));
                    imagefilledrectangle($im, (int) ($cx - $s * 0.48), $offY, (int) ($cx - $s * 0.38), $offY + (int) ($s * 0.035), $ink);
                    imagefilledrectangle($im, (int) ($cx + $s * 0.38), $offY, (int) ($cx + $s * 0.48), $offY + (int) ($s * 0.035), $ink);
                }
                self::roundedRect($im, (int) ($cx - $s * 0.38), (int) ($cy - $s * 0.38), (int) ($cx + $s * 0.38), (int) ($cy + $s * 0.38), (int) ($s * 0.07), $ink);
                self::roundedRect($im, (int) ($cx - $s * 0.28), (int) ($cy - $s * 0.28), (int) ($cx + $s * 0.28), (int) ($cy + $s * 0.28), (int) ($s * 0.05), $accent);
                self::roundedRect($im, (int) ($cx - $s * 0.16), (int) ($cy - $s * 0.16), (int) ($cx + $s * 0.16), (int) ($cy + $s * 0.16), (int) ($s * 0.03), $paper);
                self::roundedRect($im, (int) ($cx - $s * 0.08), (int) ($cy - $s * 0.08), (int) ($cx + $s * 0.08), (int) ($cy + $s * 0.08), (int) ($s * 0.02), $ink);
                break;

            case 'motherboard':
                self::roundedRect($im, (int) ($cx - $s * 0.45), (int) ($cy - $s * 0.48), (int) ($cx + $s * 0.45), (int) ($cy + $s * 0.48), (int) ($s * 0.05), $ink);
                self::roundedRect($im, (int) ($cx - $s * 0.40), (int) ($cy - $s * 0.43), (int) ($cx + $s * 0.40), (int) ($cy + $s * 0.43), (int) ($s * 0.03), $soft);
                // CPU socket
                self::roundedRect($im, (int) ($cx - $s * 0.28), (int) ($cy - $s * 0.32), (int) ($cx + $s * 0.02), (int) ($cy - $s * 0.04), (int) ($s * 0.025), $accent);
                self::roundedRect($im, (int) ($cx - $s * 0.23), (int) ($cy - $s * 0.27), (int) ($cx - $s * 0.03), (int) ($cy - $s * 0.09), (int) ($s * 0.02), $paper);
                // RAM slots
                for ($i = 0; $i < 4; $i++) {
                    $x = (int) ($cx + $s * 0.12 + $i * $s * 0.065);
                    imagefilledrectangle($im, $x, (int) ($cy - $s * 0.33), $x + (int) ($s * 0.035), (int) ($cy + $s * 0.08), $ink);
                }
                // PCIe slots
                imagefilledrectangle($im, (int) ($cx - $s * 0.34), (int) ($cy + $s * 0.12), (int) ($cx + $s * 0.10), (int) ($cy + $s * 0.19), $ink);
                imagefilledrectangle($im, (int) ($cx - $s * 0.34), (int) ($cy + $s * 0.28), (int) ($cx + $s * 0.10), (int) ($cy + $s * 0.33), $accent);
                // M.2
                imagefilledrectangle($im, (int) ($cx - $s * 0.05), (int) ($cy + $s * 0.02), (int) ($cx + $s * 0.30), (int) ($cy + $s * 0.07), $ink);
                break;

            case 'memory':
                for ($k = 0; $k < 2; $k++) {
                    $ox = (int) ($cx - $s * 0.40 + $k * $s * 0.42);
                    self::roundedRect($im, $ox, (int) ($cy - $s * 0.34), $ox + (int) ($s * 0.20), (int) ($cy + $s * 0.34), (int) ($s * 0.02), $ink);
                    self::roundedRect($im, $ox + $t, (int) ($cy - $s * 0.30), $ox + (int) ($s * 0.20) - $t, (int) ($cy + $s * 0.18), (int) ($s * 0.02), $accent);
                    for ($j = 0; $j < 4; $j++) {
                        self::roundedRect($im, $ox + (int) ($s * 0.03), (int) ($cy + $s * 0.23), $ox + (int) ($s * 0.17), (int) ($cy + $s * 0.30), 2, $ink);
                    }
                    for ($j = 0; $j < 4; $j++) {
                        $xx = $ox + (int) ($s * 0.03 + $j * $s * 0.04);
                        imagefilledrectangle($im, $xx, (int) ($cy - $s * 0.24), $xx + (int) ($s * 0.025), (int) ($cy - $s * 0.08), $paper);
                    }
                }
                break;

            case 'gpu':
                self::roundedRect($im, (int) ($cx - $s * 0.50), (int) ($cy - $s * 0.22), (int) ($cx + $s * 0.48), (int) ($cy + $s * 0.24), (int) ($s * 0.04), $ink);
                imagefilledrectangle($im, (int) ($cx - $s * 0.50), (int) ($cy + $s * 0.30), (int) ($cx - $s * 0.42), (int) ($cy + $s * 0.42), $ink);
                for ($k = 0; $k < 2; $k++) {
                    $fx = (int) ($cx - $s * 0.20 + $k * $s * 0.46);
                    imagefilledellipse($im, $fx, (int) ($cy + $s * 0.01), (int) ($s * 0.36), (int) ($s * 0.36), $accent);
                    imagefilledellipse($im, $fx, (int) ($cy + $s * 0.01), (int) ($s * 0.12), (int) ($s * 0.12), $paper);
                    for ($a = 0; $a < 6; $a++) {
                        $ang = deg2rad($a * 60);
                        imageline($im, $fx, (int) ($cy + $s * 0.01), (int) ($fx + cos($ang) * $s * 0.17), (int) ($cy + $s * 0.01 + sin($ang) * $s * 0.17), $ink);
                    }
                }
                imagefilledrectangle($im, (int) ($cx - $s * 0.46), (int) ($cy - $s * 0.18), (int) ($cx - $s * 0.40), (int) ($cy + $s * 0.20), $accent);
                break;

            case 'storage':
                self::roundedRect($im, (int) ($cx - $s * 0.46), (int) ($cy - $s * 0.13), (int) ($cx + $s * 0.46), (int) ($cy + $s * 0.13), (int) ($s * 0.04), $ink);
                self::roundedRect($im, (int) ($cx - $s * 0.42), (int) ($cy - $s * 0.09), (int) ($cx + $s * 0.20), (int) ($cy + $s * 0.09), (int) ($s * 0.025), $accent);
                for ($k = 0; $k < 4; $k++) {
                    self::roundedRect($im, (int) ($cx - $s * 0.38 + $k * $s * 0.13), (int) ($cy - $s * 0.055), (int) ($cx - $s * 0.30 + $k * $s * 0.13), (int) ($cy + $s * 0.055), 2, $ink);
                }
                imagefilledellipse($im, (int) ($cx - $s * 0.40), (int) ($cy), (int) ($s * 0.06), (int) ($s * 0.06), $paper);
                self::roundedRect($im, (int) ($cx + $s * 0.24), (int) ($cy - $s * 0.07), (int) ($cx + $s * 0.42), (int) ($cy + $s * 0.07), 3, $ink);
                break;

            case 'power-supplies':
                self::roundedRect($im, (int) ($cx - $s * 0.40), (int) ($cy - $s * 0.36), (int) ($cx + $s * 0.40), (int) ($cy + $s * 0.36), (int) ($s * 0.05), $ink);
                imagefilledellipse($im, (int) ($cx - $s * 0.08), (int) ($cy - $s * 0.02), (int) ($s * 0.52), (int) ($s * 0.52), $accent);
                imagefilledellipse($im, (int) ($cx - $s * 0.08), (int) ($cy - $s * 0.02), (int) ($s * 0.16), (int) ($s * 0.16), $paper);
                for ($a = 0; $a < 8; $a++) {
                    $ang = deg2rad($a * 45);
                    imageline($im, (int) ($cx - $s * 0.08), (int) ($cy - $s * 0.02), (int) ($cx - $s * 0.08 + cos($ang) * $s * 0.24), (int) ($cy - $s * 0.02 + sin($ang) * $s * 0.24), $ink);
                }
                for ($k = 0; $k < 4; $k++) {
                    self::roundedRect($im, (int) ($cx - $s * 0.32 + $k * $s * 0.07), (int) ($cy - $s * 0.28), (int) ($cx - $s * 0.28 + $k * $s * 0.07), (int) ($cy - $s * 0.20), 2, $paper);
                }
                break;

            case 'cases':
                self::roundedRect($im, (int) ($cx - $s * 0.28), (int) ($cy - $s * 0.48), (int) ($cx + $s * 0.28), (int) ($cy + $s * 0.48), (int) ($s * 0.04), $ink);
                self::roundedRect($im, (int) ($cx - $s * 0.21), (int) ($cy - $s * 0.42), (int) ($cx + $s * 0.21), (int) ($cy + $s * 0.42), (int) ($s * 0.025), $soft);
                for ($k = 0; $k < 2; $k++) {
                    $fy = (int) ($cy - $s * 0.18 + $k * $s * 0.42);
                    imagefilledellipse($im, (int) ($cx - $s * 0.02), $fy, (int) ($s * 0.24), (int) ($s * 0.24), $accent);
                    imagefilledellipse($im, (int) ($cx - $s * 0.02), $fy, (int) ($s * 0.07), (int) ($s * 0.07), $paper);
                }
                imagefilledrectangle($im, (int) ($cx - $s * 0.17), (int) ($cy + $s * 0.10), (int) ($cx + $s * 0.13), (int) ($cy + $s * 0.15), $ink);
                break;

            case 'cooling':
                for ($k = 0; $k < 2; $k++) {
                    $fx = (int) ($cx - $s * 0.26 + $k * $s * 0.34);
                    imagefilledellipse($im, $fx, (int) ($cy), (int) ($s * 0.44), (int) ($s * 0.44), $ink);
                    imagefilledellipse($im, $fx, (int) ($cy), (int) ($s * 0.36), (int) ($s * 0.36), $accent);
                    imagefilledellipse($im, $fx, (int) ($cy), (int) ($s * 0.11), (int) ($s * 0.11), $paper);
                    for ($a = 0; $a < 3; $a++) {
                        $ang = deg2rad($a * 120 + 30);
                        imagesetthickness($im, $t);
                        imagearc($im, $fx, (int) ($cy), (int) ($s * 0.26), (int) ($s * 0.26), rad2deg($ang), rad2deg($ang) + 70, $paper);
                    }
                    imagesetthickness($im, 1);
                }
                break;

            case 'monitors':
                self::roundedRect($im, (int) ($cx - $s * 0.46), (int) ($cy - $s * 0.36), (int) ($cx + $s * 0.46), (int) ($cy + $s * 0.20), (int) ($s * 0.04), $ink);
                self::roundedRect($im, (int) ($cx - $s * 0.41), (int) ($cy - $s * 0.31), (int) ($cx + $s * 0.41), (int) ($cy + $s * 0.15), (int) ($s * 0.025), $accent);
                imagefilledpolygon($im, [
                    (int) ($cx - $s * 0.20), (int) ($cy + $s * 0.15),
                    (int) ($cx + $s * 0.20), (int) ($cy + $s * 0.15),
                    (int) ($cx + $s * 0.08), (int) ($cy + $s * 0.34),
                    (int) ($cx - $s * 0.08), (int) ($cy + $s * 0.34),
                ], $ink);
                self::roundedRect($im, (int) ($cx - $s * 0.22), (int) ($cy + $s * 0.34), (int) ($cx + $s * 0.22), (int) ($cy + $s * 0.40), 4, $ink);
                for ($k = 0; $k < 3; $k++) {
                    imagefilledellipse($im, (int) ($cx - $s * 0.26 + $k * $s * 0.26), (int) ($cy + $s * 0.53), (int) ($s * 0.09), (int) ($s * 0.09), $soft);
                }
                break;

            case 'keyboards':
                self::roundedRect($im, (int) ($cx - $s * 0.50), (int) ($cy - $s * 0.24), (int) ($cx + $s * 0.50), (int) ($cy + $s * 0.26), (int) ($s * 0.05), $ink);
                for ($r = 0; $r < 3; $r++) {
                    for ($c = 0; $c < 9; $c++) {
                        $kx = (int) ($cx - $s * 0.43 + $c * $s * 0.10);
                        $ky = (int) ($cy - $s * 0.17 + $r * $s * 0.12);
                        $col = ($r === 1 && $c === 4) ? $accent : $paper;
                        self::roundedRect($im, $kx, $ky, (int) ($kx + $s * 0.075), (int) ($ky + $s * 0.085), 3, $col);
                    }
                }
                self::roundedRect($im, (int) ($cx - $s * 0.25), (int) ($cy + $s * 0.17), (int) ($cx + $s * 0.25), (int) ($cy + $s * 0.22), 3, $accent);
                break;

            case 'mice':
                self::roundedRect($im, (int) ($cx - $s * 0.25), (int) ($cy - $s * 0.44), (int) ($cx + $s * 0.25), (int) ($cy + $s * 0.44), (int) ($s * 0.24), $ink);
                self::roundedRect($im, (int) ($cx - $s * 0.20), (int) ($cy - $s * 0.38), (int) ($cx + $s * 0.20), (int) ($cy + $s * 0.20), (int) ($s * 0.20), $accent);
                imagefilledellipse($im, (int) ($cx), (int) ($cy - $s * 0.16), (int) ($s * 0.07), (int) ($s * 0.17), $ink);
                imageline($im, (int) ($cx), (int) ($cy - $s * 0.38), (int) ($cx), (int) ($cy + $s * 0.02), $ink);
                imagesetthickness($im, $t);
                imageline($im, (int) ($cx - $s * 0.16), (int) ($cy), (int) ($cx + $s * 0.16), (int) ($cy), $paper);
                imagesetthickness($im, 1);
                break;

            default:
                self::roundedRect($im, (int) ($cx - $s * 0.34), (int) ($cy - $s * 0.34), (int) ($cx + $s * 0.34), (int) ($cy + $s * 0.34), (int) ($s * 0.08), $ink);
                self::roundedRect($im, (int) ($cx - $s * 0.24), (int) ($cy - $s * 0.24), (int) ($cx + $s * 0.24), (int) ($cy + $s * 0.24), (int) ($s * 0.05), $accent);
                self::roundedRect($im, (int) ($cx - $s * 0.10), (int) ($cy - $s * 0.10), (int) ($cx + $s * 0.10), (int) ($cy + $s * 0.10), (int) ($s * 0.03), $paper);
                break;
        }
    }
}
