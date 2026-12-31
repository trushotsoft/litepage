<?php
// 后台入口
define('QX', 1);
require dirname(__DIR__) . '/core.php';
require __DIR__ . '/core.php';

qx_session();
// 后台页面与接口不缓存
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

// 触发定时发布
qx_release_due();

$act = $_POST['action'] ?? '';
$view = $_GET['m'] ?? 'post-list';
if (!is_string($view)) $view = 'post-list';
$loginErr = '';

/* 登录 */
if ($act === 'login') {
$lock = qx_fail_meta();
if (!qx_csrf_ok()) {
$loginErr = '会话已过期，请刷新页面后重试';
} elseif ($lock['locked']) {
$loginErr = '尝试次数过多，请 ' . max(1, (int)ceil($lock['left'] / 60)) . ' 分钟后再试';
} elseif (!qx_captcha_check((string)($_POST['token'] ?? ''), (string)($_POST['captcha'] ?? ''))) {
usleep(300000);
$loginErr = '验证码错误，请重试';
} else {
if (qx_login((string)($_POST['pass'] ?? ''))) qx_go('index.php');
usleep(300000);
qx_fail_record();
$m2 = qx_fail_meta();
$loginErr = $m2['locked']
? '密码错误，登录已临时锁定，请 ' . max(1, (int)ceil($m2['left'] / 60)) . ' 分钟后重试'
: '密码错误，请重试';
}
}

if (!qx_authed()) {
$cap = qx_captcha_new();
require __DIR__ . '/view/login.php';
exit;
}

/* 写操作 */
if ($act !== '') {
if ($act === 'logout') {
if (qx_csrf_ok()) unset($_SESSION['qx_admin'], $_SESSION['qx_at']);
qx_go('index.php');
}
if (!qx_csrf_ok() || !qx_authed()) {
qx_flash_set('error', '会话已过期，请刷新页面后重试');
qx_go(qx_back());
}
if ($act === 'post_save') qx_post_save();
if ($act === 'post_delete') qx_post_delete();
if ($act === 'page_save') qx_page_save();
if ($act === 'page_delete') qx_page_delete();
if ($act === 'image_upload') qx_image_upload();
if ($act === 'site_save') qx_site_save();
if ($act === 'chpass') qx_chpass();
if ($act === 'data_export') qx_data_export();
if ($act === 'data_import') qx_data_import();
if ($act === 'data_import_apply') qx_data_import_apply();
if ($act === 'data_import_cancel') qx_data_import_cancel();
if ($act === 'trash_restore') qx_trash_restore((string)($_POST['type'] ?? ''), (string)($_POST['slug'] ?? ''));
if ($act === 'trash_purge') qx_trash_purge((string)($_POST['type'] ?? ''), (string)($_POST['slug'] ?? ''));
if ($act === 'trash_empty') qx_trash_empty();
if ($act === 'media_delete') qx_media_delete();
if ($act === 'media_sweep') qx_media_sweep();
if ($act === 'media_restore') qx_media_restore();
if ($act === 'media_purge') qx_media_purge();
if ($act === 'media_empty') qx_media_empty();
if ($act === 'category_save') {
if (($_GET['do'] ?? '') === 'del') qx_category_delete(qx_get_str('cat'));
else qx_category_save();
}
qx_go(qx_back());
}

/* 图片清单 */
if ($view === 'imglist') {
header('Content-Type: application/json; charset=utf-8');
$dir = qx_get_str('dir');
$dir = preg_replace('#[^a-zA-Z0-9_\-/]#', '', $dir);
echo json_encode(array('items' => qx_images($dir), 'dirs' => qx_img_dirs()), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
exit;
}

/* 别名建议 */
if ($view === 'slug-suggest') {
header('Content-Type: application/json; charset=utf-8');
$type = ($_GET['type'] ?? 'post') === 'page' ? 'page' : 'post';
$title = qx_get_str('title');
$orig = qx_get_str('orig');
echo json_encode(array('slug' => qx_slug_suggest($type, $title, $orig)), JSON_UNESCAPED_UNICODE);
exit;
}

/* 分发 */
$views = array(
'post-list' => 'post-list', 'post-edit' => 'post-edit',
'category' => 'category',
'page-list' => 'page-list', 'page-edit' => 'page-edit',
'setting' => 'setting', 'system' => 'system', 'data' => 'data', 'trash' => 'trash',
'media' => 'media',
);
if (!isset($views[$view])) $view = 'post-list';
require __DIR__ . '/view/' . $views[$view] . '.php';
