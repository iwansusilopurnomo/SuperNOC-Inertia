<?php

function createCap($filename, $w, $h, $isLeft) {
    // 2x scale for crisp rendering
    $scale = 2;
    $sw = $w * $scale;
    $sh = $h * $scale;

    $im = imagecreatetruecolor($sw, $sh);
    imagealphablending($im, false);
    imagesavealpha($im, true);

    $trans = imagecolorallocatealpha($im, 0, 0, 0, 127);
    imagefill($im, 0, 0, $trans);

    imagealphablending($im, true);
    imageantialias($im, true);

    $bg = imagecolorallocate($im, 222, 222, 222); // #dedede
    $border = imagecolorallocate($im, 0, 0, 0);

    if ($isLeft) {
        // Left cap:
        // Top-right: (sw, 0)
        // Bottom-right: (sw, sh)
        // Bottom-left: (0, sh)
        $pts = [
            $sw, 0,
            $sw, $sh,
            0, $sh
        ];
        imagefilledpolygon($im, $pts, $bg);

        // Slanted line from bottom-left (0, sh) to top-right (sw, 0)
        imagesetthickness($im, 2 * $scale);
        imageline($im, 0, $sh, $sw, 0, $border);
        // Bottom line from (0, sh) to (sw, sh)
        imageline($im, 0, $sh, $sw, $sh, $border);
    } else {
        // Right cap:
        // Top-left: (0, 0)
        // Top-right: (sw, 0)
        // Bottom-left: (0, sh)
        $pts = [
            0, 0,
            $sw, 0,
            0, $sh
        ];
        imagefilledpolygon($im, $pts, $bg);

        // Slanted line from bottom-left (0, sh) to top-right (sw, 0)
        imagesetthickness($im, 2 * $scale);
        imageline($im, 0, $sh, $sw, 0, $border);
        // Top line from (0, 0) to (sw, 0)
        imageline($im, 0, 0, $sw, 0, $border);
    }

    imagepng($im, $filename);
    imagedestroy($im);
}

$targetDir = __DIR__ . '/../public/images';

// Terbilang box caps (w=20, h=40)
createCap($targetDir . '/slant-terbilang-left.png', 20, 40, true);
createCap($targetDir . '/slant-terbilang-right.png', 20, 40, false);

// Nominal box caps (w=16, h=32)
createCap($targetDir . '/slant-nominal-left.png', 16, 32, true);
createCap($targetDir . '/slant-nominal-right.png', 16, 32, false);

echo "Assets created in public/images successfully!\n";
