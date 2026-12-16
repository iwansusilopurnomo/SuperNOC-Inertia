<?php

namespace App\Helpers;

class KwitansiHelper
{
    /**
     * Generate an anti-aliased base64 PNG parallelogram box with embedded text.
     */
    public static function parallelogram(
        string $text,
        int $w,
        int $h,
        bool $isItalic = true,
        bool $isBold = false,
        bool $isCentered = false,
        float $fontSizePt = 0
    ): string {
        $scale = 2;
        $sw = $w * $scale;
        $sh = $h * $scale;
        $slant = (int) round($h * 0.45 * $scale);

        $im = imagecreatetruecolor($sw, $sh);
        imagealphablending($im, false);
        imagesavealpha($im, true);

        $trans = imagecolorallocatealpha($im, 0, 0, 0, 127);
        imagefill($im, 0, 0, $trans);

        imagealphablending($im, true);
        imageantialias($im, true);

        $bg = imagecolorallocate($im, 222, 222, 222); // #dedede
        $border = imagecolorallocate($im, 0, 0, 0);

        // Parallelogram: (slant, 1), (sw - 2, 1), (sw - 2 - slant, sh - 2), (1, sh - 2)
        $pts = [
            $slant, 1,
            $sw - 2, 1,
            $sw - 2 - $slant, $sh - 2,
            1, $sh - 2,
        ];
        imagefilledpolygon($im, $pts, $bg);

        imagesetthickness($im, 1.5 * $scale);
        imageline($im, $slant, 1, $sw - 2, 1, $border);
        imageline($im, $sw - 2, 1, $sw - 2 - $slant, $sh - 2, $border);
        imageline($im, $sw - 2 - $slant, $sh - 2, 1, $sh - 2, $border);
        imageline($im, 1, $sh - 2, $slant, 1, $border);

        $fontPath = base_path('vendor/dompdf/dompdf/lib/fonts/');
        if ($isBold) {
            $font = $fontPath . 'DejaVuSans-Bold.ttf';
            $defaultSize = 11.0;
        } elseif ($isItalic) {
            $font = $fontPath . 'DejaVuSans-Oblique.ttf';
            $defaultSize = 9.0;
        } else {
            $font = $fontPath . 'DejaVuSans.ttf';
            $defaultSize = 10.0;
        }

        $fontSize = ($fontSizePt > 0 ? $fontSizePt : $defaultSize) * $scale;

        $bbox = imagettfbbox($fontSize, 0, $font, $text);
        $textW = abs($bbox[4] - $bbox[0]);
        $textH = abs($bbox[5] - $bbox[1]);

        if ($isCentered || $isBold) {
            $tx = ($sw - $textW) / 2;
        } else {
            $tx = $slant + 10 * $scale;
        }
        $ty = ($sh + $textH) / 2 - 1.5 * $scale;

        imagettftext($im, $fontSize, 0, (int) $tx, (int) $ty, $border, $font, $text);

        ob_start();
        imagepng($im);
        $data = ob_get_clean();
        imagedestroy($im);

        return 'data:image/png;base64,' . base64_encode($data);
    }
}
