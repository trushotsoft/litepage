<?php
// 前台入口
define('QX', 1);
require __DIR__ . '/core.php';

$act = (string)($_POST['action'] ?? '');
$unlockError = null;

// 文章解锁
if ($act === 'unlock') {
if (!qx_csrf_ok()) { http_response_code(403); echo '会话已过期，请刷新后重试'; exit; }
$cid = qx_int($_POST['cid'] ?? 0);
$post = qx_post_by_cid($cid);
// 回退地址仅限站内相对路径，避免开放重定向
$back = qx_safe_path((string)($_POST['back'] ?? ''));
if ($back === '') $back = is_array($post) ? qx_post_url($post['slug']) : (string)($_SERVER['REQUEST_URI'] ?? '/');
// 单篇文章的尝试次数限制，防止无限爆破
if (!qx_rate_ok(qx_ip(), 'unlock' . $cid, 10)) {
$unlockError = '尝试次数过多，请稍后再试';
} else {
$pwd = (string)($_POST['pwd'] ?? '');
if (is_array($post) && qx_post_unlock($post, $pwd)) {
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Location: ' . qx_url_with_token($back, (string)$post['slug']));
exit;
}
$unlockError = '密码错误，请重试';
}
}

// 触发定时发布
qx_release_due();
$QX = qx_route();
if (isset($unlockError)) $QX['unlock_error'] = $unlockError;
$tpl = $QX['tpl'];
if (!preg_match('~^[a-z0-9/\-]+$~', $tpl) || strpos($tpl, '..') !== false) $tpl = '404';
ob_start();
if ($tpl === '404') http_response_code(404);
include QX_VIEW . '/' . $tpl . '.php';
$qx_html = ob_get_clean();
// 受保护内容不允许中间缓存留存
$qxPrivate = is_array($QX['post'] ?? null) && qx_post_protected($QX['post']);
if (!qx_send_cache_headers($qx_html, $qxPrivate)) echo $qx_html;
