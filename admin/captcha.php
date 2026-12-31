<?php
// 后台登录验证码
// 用法：?action=captcha 取 token，?t= 出图
define('QX', 1);
require dirname(__DIR__) . '/core.php';

/* JSON 接口 */
function qx_cap_out(array $arr) {
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode($arr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
exit;
}

if (($_GET['action'] ?? '') === 'captcha') {
// 单独限流防刷
if (!qx_rate_ok(qx_ip(), 'captcha', 120)) {
qx_cap_out(array('ok' => false, 'msg' => '请求过于频繁，请稍后再试'));
}
$c = qx_captcha_new();
qx_cap_out(array('ok' => true, 'token' => $c['token']));
}
if (isset($_GET['action'])) {
qx_cap_out(array('ok' => false, 'msg' => '未知操作'));
}

/* 图形输出 */
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

// 尺寸钳制
$w = (int)($_GET['w'] ?? 110);
$h = (int)($_GET['h'] ?? 40);
$w = max(60, min(240, $w));
$h = max(24, min(80, $h));

// GD 渲染
function qx_captcha_png($code, $w, $h) {
header('Content-Type: image/png');
$im = imagecreatetruecolor($w, $h);
imagefilledrectangle($im, 0, 0, $w, $h, imagecolorallocate($im, 247, 248, 250));
// 干扰线
for ($i = 0; $i < 5; $i++) {
$c = imagecolorallocate($im, random_int(150, 205), random_int(150, 205), random_int(150, 205));
imageline($im, random_int(0, $w), random_int(0, $h), random_int(0, $w), random_int(0, $h), $c);
}
// 噪点
for ($i = 0; $i < 60; $i++) {
imagesetpixel($im, random_int(0, $w), random_int(0, $h), imagecolorallocate($im, random_int(120, 220), random_int(120, 220), random_int(120, 220)));
}
// 四位数字
$x0 = (int)round($w * 0.13);
$step = (int)round($w * 0.22);
for ($i = 0; $i < 4; $i++) {
$c = imagecolorallocate($im, random_int(10, 90), random_int(10, 90), random_int(10, 90));
imagestring($im, 5, $x0 + $i * $step, random_int((int)round($h * 0.2), (int)round($h * 0.45)), $code[$i], $c);
}
// 缓冲吞 PHP 警告
ob_start();
imagepng($im);
$png = ob_get_clean();
echo $png;
}

// SVG 兜底
function qx_captcha_svg($code, $w, $h) {
header('Content-Type: image/svg+xml; charset=utf-8');
$dots = [
'0' => [1,1,1, 1,0,1, 1,0,1, 1,0,1, 1,1,1],
'1' => [0,1,0, 1,1,0, 0,1,0, 0,1,0, 1,1,1],
'2' => [1,1,1, 0,0,1, 1,1,1, 1,0,0, 1,1,1],
'3' => [1,1,1, 0,0,1, 1,1,1, 0,0,1, 1,1,1],
'4' => [1,0,1, 1,0,1, 1,1,1, 0,0,1, 0,0,1],
'5' => [1,1,1, 1,0,0, 1,1,1, 0,0,1, 1,1,1],
'6' => [1,1,1, 1,0,0, 1,1,1, 0,0,1, 1,1,1],
'7' => [1,1,1, 0,0,1, 0,1,0, 0,1,0, 0,1,0],
'8' => [1,1,1, 1,0,1, 1,1,1, 1,0,1, 1,1,1],
'9' => [1,1,1, 1,0,1, 1,1,1, 1,0,1, 1,1,1],
];
$colors = ['#165DFF', '#4080FF', '#F53F3F', '#00B42A', '#722ED1'];
$cell = max(3, (int)round($h * 0.1));
$baseX0 = (int)round($w * 0.07);
$stepX = (int)round($w * 0.236);
$baseY = (int)round($h * 0.25);
$shapes = '';
for ($i = 0; $i < 4; $i++) {
$d = $dots[$code[$i]] ?? $dots['0'];
$x = $baseX0 + $i * $stepX + random_int(-2, 2);
$y = $baseY + random_int(-2, 2);
$c = $colors[random_int(0, count($colors) - 1)];
foreach ($d as $k => $on) {
if (!$on) continue;
$shapes .= '<rect x="' . ($x + ($k % 3) * $cell) . '" y="' . ($y + intdiv($k, 3) * $cell) . '" width="' . $cell . '" height="' . $cell . '" fill="' . $c . '"/>';
}
}
$lines = '';
for ($i = 0; $i < 4; $i++) {
$lines .= '<polyline points="'
. random_int(0, $w) . ',' . random_int(0, $h) . ' '
. random_int(0, $w) . ',' . random_int(0, $h) . ' '
. random_int(0, $w) . ',' . random_int(0, $h)
. '" fill="none" stroke="#C9CDD4" stroke-width="1"/>';
}
$noise = '';
for ($i = 0; $i < 30; $i++) {
$noise .= '<circle cx="' . random_int(0, $w) . '" cy="' . random_int(0, $h) . '" r="1" fill="#86909C"/>';
}
echo '<svg xmlns="http://www.w3.org/2000/svg" width="' . $w . '" height="' . $h . '" shape-rendering="crispEdges">';
echo '<rect width="' . $w . '" height="' . $h . '" fill="#F7F8FA"/>';
echo $shapes;
echo $lines;
echo $noise;
echo '</svg>';
}

// 主流程
$code = qx_captcha_code_of(qx_get_str('t'));

if ($code === null) {
header('Content-Type: image/svg+xml; charset=utf-8');
echo '<svg xmlns="http://www.w3.org/2000/svg" width="' . $w . '" height="' . $h . '">'
. '<rect width="' . $w . '" height="' . $h . '" fill="#F7F8FA"/>'
. '<g transform="translate(' . (($w - 20) / 2) . ' ' . (($h - 20) / 2) . ') scale(.83)"'
. ' fill="none" stroke="#C9CDD4" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'
. '<path d="M3 12a9 9 0 0 1 15-6.7L21 8"/><path d="M21 3v5h-5"/>'
. '<path d="M21 12a9 9 0 0 1-15 6.7L3 16"/><path d="M3 21v-5h5"/>'
. '</g></svg>';
exit;
}

if (function_exists('imagecreatetruecolor')) {
qx_captcha_png($code, $w, $h);
} else {
qx_captcha_svg($code, $w, $h);
}
