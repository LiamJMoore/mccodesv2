<?php
declare(strict_types=1);
/**
 * MCCodes v2 by Dabomstew & ColdBlooded
 * 
 * Repository: https://github.com/davemacaulay/mccodesv2
 * License: MIT License
 */

if (is_file(__DIR__ . '/engine/gate.lock')) {
    require_once __DIR__ . '/engine/Gate.php';          // new files may be on their way in
    gate_pass();
}
require_once('lib/session.php');
mcc_session_start();
$code = $_SESSION['captcha'] ?? '';
if (!is_string($code) || $code === '')
{
    http_response_code(404);
    exit;
}

/** The background asked for, as red, green and blue: "C3C3C3" or "CCC". Black for anything else. */
function parse_bgcolor(string $hex): array
{
    if (!preg_match('/^(?:[0-9a-f]{3}){1,2}\z/i', $hex))
    {
        return [0, 0, 0];
    }
    $each = str_split($hex, intdiv(strlen($hex), 3));
    return array_map(fn (string $c): int => (int) hexdec(strlen($c) === 1 ? $c . $c : $c), $each);
}
$bgcolor = is_string($_GET['bgcolor'] ?? null) ? parse_bgcolor($_GET['bgcolor']) : [255, 255, 255];
$text = [255 - $bgcolor[0], 255 - $bgcolor[1], 255 - $bgcolor[2]];
$distort = rand(80, 120) / 100;
$distort2 = rand(80, 120) / 100;
$f_x = (int)round(75 * $distort);
$f_y = (int)round(25 * $distort);
$s_x = (int)round(175 * $distort2);
$s_y = (int)round(70 * $distort2);
$first = imagecreatetruecolor($f_x, $f_y);
$second = imagecreatetruecolor($s_x, $s_y);
$white = imagecolorallocate($first, $bgcolor[0], $bgcolor[1], $bgcolor[2]);
$black = imagecolorallocate($first, 0, 0, 0);
$red = imagecolorallocate($first, 255, 0, 0);
$green = imagecolorallocate($first, 0, 128, 0);
$blue = imagecolorallocate($first, 0, 0, 255);
imagefill($first, 0, 0, $white);
imagestring($first, 4, rand(0, (int)($f_x / 3)), rand(0, (int)($f_y / 2.5)),
        $code, $black);
imagecopyresized($second, $first, 0, 0, 0, 0, $s_x, $s_y, $f_x, $f_y);
imagedestroy($first);
$red = imagecolorallocate($second, 255, 0, 0);
$green = imagecolorallocate($second, 0, 128, 0);
$blue = imagecolorallocate($second, 0, 0, 255);
$RandomPixels = ceil($s_x * $s_y / 100);
for ($i = 0; $i < $RandomPixels; $i++)
{
    $locx = rand(0, $s_x - 1);
    $locy = rand(0, $s_y - 1);
    imagesetpixel($second, $locx, $locy, $red);
}
for ($i = 0; $i < $RandomPixels; $i++)
{
    $locx = rand(0, $s_x - 1);
    $locy = rand(0, $s_y - 1);
    imagesetpixel($second, $locx, $locy, $green);
}
for ($i = 0; $i < $RandomPixels; $i++)
{
    $locx = rand(0, $s_x - 1);
    $locy = rand(0, $s_y - 1);
    imagesetpixel($second, $locx, $locy, $blue);
}
$randcolor =
        imagecolorallocate($second, rand(100, 255), rand(100, 255),
                rand(100, 255));
for ($i = 0; $i < 5; $i++)
{
    imageline($second, rand(0, $s_x), rand(0, $s_y), rand(0, $s_x),
            rand(0, $s_y), $randcolor);
    $randcolor =
            imagecolorallocate($second, rand(100, 255), rand(100, 255),
                    rand(100, 255));
}
header('Content-Type: image/png');
header('Cache-Control: no-store');
$finished =
        imagerotate($second, rand(0, 15) - 7.5,
                $bgcolor[2] * 65536 + $bgcolor[1] * 256 + $bgcolor[0]);
imagedestroy($second);
imagepng($finished);
imagedestroy($finished);
