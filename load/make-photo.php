<?php
mt_srand(2026);
$img = imagecreatetruecolor(1280, 960);
for ($y = 0; $y < 960; $y += 4) {
    for ($x = 0; $x < 1280; $x += 4) {
        imagefilledrectangle($img, $x, $y, $x + 3, $y + 3, imagecolorallocate($img, mt_rand(0, 255), mt_rand(0, 255), mt_rand(0, 255)));
    }
}
imagejpeg($img, __DIR__ . '/photo.jpg', 85);
