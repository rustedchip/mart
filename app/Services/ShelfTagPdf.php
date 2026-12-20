<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Milon\Barcode\DNS1D;

class ShelfTagPdf
{
    public const PAPERS = [
        'letter' => [215.9, 279.4],
        'a4' => [210.0, 297.0],
        'legal' => [215.9, 355.6],
    ];

    public const DEFAULT_TAG = '63.5x31.75';

    public const TAG_PRESETS = [
        '63.5x31.75' => [63.5, 31.75],
        '60x40' => [60, 40],
        '50x30' => [50, 30],
        '70x35' => [70, 35],
        '100x50' => [100, 50],
    ];

    public static function options(array $input = []): array
    {
        $paper = $input['paper'] ?? 'letter';
        if (!array_key_exists($paper, self::PAPERS)) {
            $paper = 'letter';
        }

        $preset = $input['tag_size'] ?? self::DEFAULT_TAG;
        [$w, $h] = self::TAG_PRESETS[$preset] ?? self::TAG_PRESETS[self::DEFAULT_TAG];

        if (isset($input['tag_width'], $input['tag_height'])) {
            $w = max(20, min(150, (float) $input['tag_width']));
            $h = max(15, min(150, (float) $input['tag_height']));
        }

        return ['paper' => $paper, 'tag_width' => $w, 'tag_height' => $h, 'tag_size' => $w . 'x' . $h];
    }

    public static function barcodeSrc(?string $code): ?string
    {
        if (!$code) {
            return null;
        }

        $type = (ctype_digit($code) && strlen($code) === 13 && self::validEan13($code)) ? 'EAN13' : 'C128';

        try {
            $svg = (new DNS1D())->getBarcodeSVG($code, $type, 2, 60);
        } catch (\Throwable $e) {
            return null;
        }

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    public static function isEan(?string $code): bool
    {
        return (bool) $code && ctype_digit($code) && strlen($code) === 13 && self::validEan13($code);
    }

    public static function validEan13(string $code): bool
    {
        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += (int) $code[$i] * (($i % 2) ? 3 : 1);
        }
        return ((10 - ($sum % 10)) % 10) === (int) $code[12];
    }

    public static function layout(array $opts): array
    {
        [$pw, $ph] = self::PAPERS[$opts['paper']];
        $tw = $opts['tag_width'];
        $th = $opts['tag_height'];
        $gapX = 4.3;
        $gapY = 3.6;
        $marginX = 6.0;
        $marginY = 10.16;

        $columns = max(1, (int) floor(($pw - 2 * $marginX + $gapX) / ($tw + $gapX)));
        $rows = max(1, (int) floor(($ph - 2 * $marginY + $gapY) / ($th + $gapY)));
        $gridW = $columns * $tw + ($columns - 1) * $gapX;
        $scale = min($tw / 63.5, $th / 31.75);

        return [
            'page_w' => $pw,
            'page_h' => $ph,
            'margin_top' => $marginY,
            'margin_left' => round(($pw - $gridW) / 2, 2),
            'grid_w' => round($gridW, 2),
            'gap_x' => $gapX,
            'gap_y' => $gapY,
            'columns' => $columns,
            'rows' => $rows,
            'tag_w' => $tw,
            'tag_h' => $th,
            'band_pt' => round(7.5 * $scale, 2),
            'price_pt' => round(22.5 * $scale, 2),
            'digits_pt' => round(6.75 * $scale, 2),
            'unit_pt' => round(6.5 * $scale, 2),
            'barcode_h' => round($th * 0.30, 2),
            'band_h' => round(5.8 * $scale, 2),
            'name_max' => (int) max(12, round(34 * min(1, $scale + 0.2))),
        ];
    }

    public static function render(array $tags, array $opts = []): string
    {
        $opts = self::options($opts);
        $layout = self::layout($opts);

        return Pdf::loadView('tags.print', ['tags' => $tags, 'layout' => $layout])
            ->setOptions(['defaultFont' => 'sans-serif', 'isRemoteEnabled' => false])
            ->setPaper([0, 0, $layout['page_w'] * 2.83465, $layout['page_h'] * 2.83465], 'portrait')
            ->output();
    }
}
