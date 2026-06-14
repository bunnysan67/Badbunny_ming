<?php
// assets/placeholder.php - generates placeholder images dynamically
// Usage: placeholder.php?w=400&h=300&text=Gig+Cover&bg=0d0d22&color=00ffcc

$w     = min(1200, max(10, (int)($_GET['w'] ?? 400)));
$h     = min(800,  max(10, (int)($_GET['h'] ?? 300)));
$text  = substr($_GET['text'] ?? 'NEON DYNASTY', 0, 40);
$bg    = preg_replace('/[^a-fA-F0-9]/', '', $_GET['bg'] ?? '0d0d22');
$color = preg_replace('/[^a-fA-F0-9]/', '', $_GET['color'] ?? '00ffcc');

if (!extension_loaded('gd')) {
    header('Content-Type: text/plain');
    echo 'GD extension not loaded.';
    exit();
}

$img = imagecreatetruecolor($w, $h);

// Background
$bgR = hexdec(substr($bg,0,2)); $bgG = hexdec(substr($bg,2,2)); $bgB = hexdec(substr($bg,4,2));
$cR  = hexdec(substr($color,0,2)); $cG = hexdec(substr($color,2,2)); $cB = hexdec(substr($color,4,2));

$bgColor   = imagecolorallocate($img, $bgR, $bgG, $bgB);
$fgColor   = imagecolorallocate($img, $cR, $cG, $cB);
$dimColor  = imagecolorallocate($img, 50, 50, 80);

imagefill($img, 0, 0, $bgColor);

// Draw grid lines
for ($x = 0; $x < $w; $x += 40) {
    imageline($img, $x, 0, $x, $h, imagecolorallocatealpha($img, $cR, $cG, $cB, 120));
}
for ($y = 0; $y < $h; $y += 40) {
    imageline($img, 0, $y, $w, $y, imagecolorallocatealpha($img, $cR, $cG, $cB, 120));
}

// Border
imagerectangle($img, 1, 1, $w-2, $h-2, $fgColor);

// Text
$fontSize = max(3, min(5, intval($w/80)));
$textWidth  = strlen($text) * imagefontwidth($fontSize);
$textHeight = imagefontheight($fontSize);
$tx = ($w - $textWidth) / 2;
$ty = ($h - $textHeight) / 2;
imagestring($img, $fontSize, $tx, $ty, $text, $fgColor);

// Corner chars
imagestring($img, 3, 6, 6, '龍', $fgColor);
imagestring($img, 3, $w - 22, $h - 18, '鳳', $dimColor);

header('Content-Type: image/png');
header('Cache-Control: public, max-age=86400');
imagepng($img);
imagedestroy($img);
