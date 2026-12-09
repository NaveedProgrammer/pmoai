<?php

/**
 * Generate favicon PNG/ICO from public/images/pmo-ai-icon.jpg
 */
$root = dirname(__DIR__);
$source = $root.'/public/images/pmo-ai-icon.jpg';
if (! file_exists($source)) {
    fwrite(STDERR, "Missing source image: {$source}\n");
    exit(1);
}

$img = imagecreatefromjpeg($source);
if (! $img) {
    fwrite(STDERR, "Could not read JPEG\n");
    exit(1);
}

$sizes = [16, 32, 48];
$pngs = [];
foreach ($sizes as $size) {
    $scaled = imagescale($img, $size, $size);
    $path = $root.'/public/favicon-'.$size.'.png';
    imagepng($scaled, $path);
    $pngs[$size] = file_get_contents($path);
    imagedestroy($scaled);
}
imagedestroy($img);

file_put_contents($root.'/public/favicon.png', $pngs[32]);

// ICO with embedded PNG (32px) — supported by modern browsers and Windows
$png = $pngs[32];
$offset = 6 + 16;
$ico = pack('vvv', 0, 1, 1);
$ico .= pack('CCCCvvVV', 32, 32, 0, 0, 1, 32, strlen($png), $offset);
$ico .= $png;
file_put_contents($root.'/public/favicon.ico', $ico);

echo "Generated favicon.ico, favicon.png, favicon-16/32/48.png\n";