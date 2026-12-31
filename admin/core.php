<?php
defined('QX') or exit;
// 后台公共层

// 剥出站点根
$qx_root_url = QX_BASE;
if (substr($qx_root_url, -6) === '/admin') $qx_root_url = substr($qx_root_url, 0, -6);
define('QX_ROOT_URL', $qx_root_url);
define('QX_ADMIN_URL', $qx_root_url . '/admin/');
// 站点 Logo
$qx_logo = qx_asset_path(qx_site('adminLogo', ''));
if ($qx_logo === '') $qx_logo = '/img/logo.svg';
define('QX_LOGO', preg_match('~^https?://~i', $qx_logo) ? $qx_logo : QX_ROOT_URL . $qx_logo);
// 后台右上角署名
$qx_author = trim((string)qx_site('author', ''));
define('QX_AUTHOR', $qx_author !== '' ? $qx_author : '管理员');

/* 会话 */
function qx_session() {
qx_session_start();
}

function qx_authed() {
qx_session();
if (empty($_SESSION['qx_admin']) || $_SESSION['qx_admin'] !== 1) return false;
if ((time() - (int)($_SESSION['qx_at'] ?? 0)) > QX_ADMIN_IDLE) {
unset($_SESSION['qx_admin'], $_SESSION['qx_at']);
qx_flash_set('info', '长时间未操作，已自动退出');
return false;
}
$_SESSION['qx_at'] = time();
return true;
}

function qx_login($pass) {
if (QX_ADMIN_HASH === '' || !password_verify($pass, QX_ADMIN_HASH)) return false;
session_regenerate_id(true);
$_SESSION['qx_admin'] = 1;
$_SESSION['qx_at'] = time();
qx_fail_clear();
return true;
}

/* 跳转 */
function qx_flash_set($t, $m) {
qx_session();
$_SESSION['qx_flash'] = array('t' => $t, 'm' => $m);
}

function qx_flash() {
qx_session();
if (empty($_SESSION['qx_flash'])) return null;
$f = $_SESSION['qx_flash'];
unset($_SESSION['qx_flash']);
return $f;
}

function qx_go($url) {
// 补后台前缀
if (strpos($url, '/') !== 0 && !preg_match('#^[a-z]+:#i', $url)) $url = QX_ADMIN_URL . $url;
header('Location: ' . $url);
exit;
}

function qx_self() {
$q = $_SERVER['QUERY_STRING'] ?? '';
return 'index.php' . ($q !== '' ? '?' . $q : '');
}

// 防开放重定向
function qx_back($fallback = 'index.php') {
$b = (string)($_POST['back'] ?? '');
return preg_match('#^index\.php(?:\?[^\r\n]*)?$#', $b) ? $b : $fallback;
}

/* 写盘 */
// 正文存储
function qx_save_body($slug, $body, $sub = 'page') {
$slug = basename($slug);
$sub = basename((string)$sub);
$body = rtrim(str_replace("\r\n", "\n", (string)$body), "\n");
// 拦截缩进定界符
if (preg_match('/^\s*QXDATA;/m', $body)) return false;
$path = QX_DATA . '/' . $sub . '/' . $slug . '.php';
// 保留 markdown 标记
$md = false;
if (is_file($path) && preg_match('/^\s*<!--markdown-->/', (string)@file_get_contents($path))) {
$md = true;
}
if ($md && !preg_match('/^\s*<!--markdown-->/', $body)) {
$body = "<!--markdown-->\n" . $body;
}
// 沿用原换行符
if (is_file($path) && strpos((string)file_get_contents($path), "\r") !== false) {
$body = str_replace("\n", "\r\n", $body);
}
return qx_write($path, "<?php\ndefined('QX') or exit;\nreturn <<<'QXDATA'\n" . $body . "\nQXDATA;\n");
}

/* 表单 */
function qx_field($k, $d = '') {
$v = $_POST[$k] ?? $d;
return is_string($v) ? trim($v) : $d;
}

function qx_field_list($k) {
$v = $_POST[$k] ?? array();
return is_array($v) ? $v : array();
}

// 防引号截断
function qx_attr($s) {
return h((string)$s);
}

// JS 转义
function qx_js($s) {
return json_encode((string)$s, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}

// slug 清洗
function qx_slug($s) {
$s = strtolower(trim((string)$s));
$s = preg_replace('/[^a-z0-9\-_]+/', '-', $s);
return trim((string)$s, '-');
}

/* 自动别名 */
// 转拼音
function qx_slug_pinyin($s, $initial = false) {
if (!class_exists('Transliterator')) return '';
$t = @Transliterator::create('Han-Latin; Latin-ASCII; Lower()');
if (!$t) return '';
$p = strtolower((string)$t->transliterate((string)$s));
if ($p === '') return '';
if ($initial) {
$parts = preg_split('/[^a-z0-9]+/', $p, -1, PREG_SPLIT_NO_EMPTY);
$p = '';
foreach ($parts as $w) $p .= $w[0];
}
$p = preg_replace('/[^a-z0-9]+/', '-', $p);
return trim((string)$p, '-');
}

// 已占用别名
function qx_slug_taken($exclude = '') {
$taken = array();
foreach (array_merge(qx_posts_all(), qx_pages()) as $it) {
$s = (string)($it['slug'] ?? '');
if ($s !== '' && $s !== $exclude) $taken[$s] = true;
}
return $taken;
}

// 别名去重
function qx_slug_unique($slug, $exclude = '') {
$slug = qx_slug($slug);
if ($slug === '') return '';
$taken = qx_slug_taken($exclude);
if (!isset($taken[$slug])) return $slug;
$i = 2;
while (isset($taken[$slug . '-' . $i])) $i++;
return $slug . '-' . $i;
}

// 日期 + 当日序号
function qx_slug_dated() {
$day = date('Ymd');
$max = 0;
foreach (array_merge(qx_posts_all(), qx_pages()) as $it) {
$s = (string)($it['slug'] ?? '');
if (preg_match('/^' . $day . '(\d{2,})$/', $s, $m)) $max = max($max, (int)$m[1]);
}
return $day . str_pad((string)($max + 1), 2, '0', STR_PAD_LEFT);
}

// 按当前规则生成
function qx_slug_make($title, $exclude = '') {
$c = qx_plugin('slug', array());
$mode = is_array($c) ? (string)($c['mode'] ?? 'date') : 'date';
$base = '';
if ($mode === 'pinyin') $base = qx_slug_pinyin($title, false);
elseif ($mode === 'initial') $base = qx_slug_pinyin($title, true);
elseif ($mode === 'datetime') $base = date('YmdHi');
elseif ($mode === 'timestamp') $base = 'post-' . time();
// 转换失败回落
if ($base === '') $base = qx_slug_dated();
return qx_slug_unique($base, $exclude);
}

// 按类型取用
function qx_slug_for($type, $title, $exclude = '') {
$c = qx_plugin('slug', array());
if (!is_array($c)) $c = array();
// 未配置过视为开启，与设置界面默认一致
if (!isset($c['auto'])) $c['auto'] = 1;
if (empty($c['auto'])) return '';
$scope = isset($c['scope']) && is_array($c['scope']) ? $c['scope'] : array('post' => 1, 'page' => 1);
if (empty($scope[$type])) return '';
return qx_slug_make($title, $exclude);
}

// 前端建议用：按类型作用域生成，作用域关闭时仍给建议
function qx_slug_suggest($type, $title, $exclude = '') {
$sug = qx_slug_for($type, $title, $exclude);
if ($sug === '') $sug = qx_slug_make($title, $exclude);
return $sug;
}

/* 图片 */
// 扫描图片
function qx_images($sub = '') {
$base = QX_ROOT . '/img';
$root = $sub === '' ? $base : $base . '/' . trim($sub, '/');
$out = array();
if (!is_dir($root)) return $out;
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
if (!$f->isFile()) continue;
$ext = strtolower($f->getExtension());
if (!in_array($ext, array('png', 'jpg', 'jpeg', 'gif', 'webp', 'svg', 'avif'), true)) continue;
// 跳过不安全名
if (preg_match('/[#?% ]/', basename($f->getPathname()))) continue;
$rel = str_replace('\\', '/', substr($f->getPathname(), strlen($base)));
$out[] = '/img' . $rel;
}
sort($out);
return $out;
}

/* 系统信息 */
// 目录体积
function qx_dir_size($dir) {
$total = 0;
if (!is_dir($dir)) return 0;
try {
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
if ($f->isFile()) $total += $f->getSize();
}
} catch (Exception $e) {
return $total;
}
return $total;
}

// 体积文本
function qx_size_text($n) {
$n = (float)$n;
if ($n < 1024) return (int)$n . ' B';
if ($n < 1048576) return round($n / 1024, 1) . ' KB';
if ($n < 1073741824) return round($n / 1048576, 1) . ' MB';
return round($n / 1073741824, 2) . ' GB';
}

// ini 配置文本
function qx_ini_text($key, $dash = '不限') {
$v = trim((string)ini_get($key));
return ($v === '' || $v === '-1') ? $dash : $v;
}

// 状态徽章组（文章、页面、回收站共用）
function qx_status_badges(array $item) {
$map = array(
'publish' => array('badge-green', '已发布'),
'timed' => array('badge-blue', '定时'),
'private' => array('badge-red', '私密'),
'hidden' => array('badge-gray', '隐藏'),
);
$st = (string)($item['status'] ?? 'publish');
$cur = $map[$st] ?? $map['hidden'];
$pub = (int)($item['pubdate'] ?? 0);
$h = '<div class="badge-list"><span class="badge ' . $cur[0] . '"';
if ($st === 'timed' && $pub) $h .= ' title="' . qx_attr(date('Y-m-d H:i', $pub) . ' 发布') . '"';
$h .= '>' . $cur[1] . '</span>';
// 排除列表中的文章即使设了密码也不生效
if (qx_post_locked($item)) {
$tip = ($item['password'] ?? '') === '' ? ' title="自动加密，阅读密码 ' . qx_attr(qx_post_auto_pwd($item)) . '"' : '';
$h .= '<span class="badge badge-orange"' . $tip . '>已加密</span>';
}
if (!empty($item['sticky'])) $h .= '<span class="badge badge-blue">置顶</span>';
return $h . '</div>';
}

// 文章状态构成
function qx_post_stats() {
$s = array('total' => 0, 'timed' => 0, 'private' => 0, 'hidden' => 0, 'locked' => 0, 'sticky' => 0);
foreach (qx_posts_all() as $p) {
$s['total']++;
$cur = $p['status'] ?? 'publish';
if (isset($s[$cur])) $s[$cur]++;
if (qx_post_locked($p)) $s['locked']++;
if (!empty($p['sticky'])) $s['sticky']++;
}
return $s;
}

/* 分页 */
function qx_slice(array $rows, $per = 20) {
$total = count($rows);
$pages = max(1, (int)ceil($total / max(1, $per)));
$page = (int)($_GET['p'] ?? 1);
if ($page < 1) $page = 1;
if ($page > $pages) $page = $pages;
return array(
'rows' => array_slice($rows, ($page - 1) * $per, $per),
'page' => $page,
'pages' => $pages,
'total' => $total,
);
}

// 分页条
function qx_pager($page, $pages, $query = '') {
if ($pages <= 1) return;
$q = rtrim($query, '&');
if ($q !== '') $q .= '&';
echo '<div class="pager">';
if ($page > 1) echo '<a href="index.php?' . h($q) . 'p=' . ($page - 1) . '">' . qx_icon('chevron-left', 12) . '上一页</a>';
for ($i = 1; $i <= $pages; $i++) {
if ($i === $page) echo '<span class="cur">' . $i . '</span>';
else echo '<a href="index.php?' . h($q) . 'p=' . $i . '">' . $i . '</a>';
}
if ($page < $pages) echo '<a href="index.php?' . h($q) . 'p=' . ($page + 1) . '">下一页' . qx_icon('chevron-right', 12) . '</a>';
echo '</div>';
}

/* 骨架 */
// 页面类型名
function qx_tpl_names() {return array('home' => '首页模板', 'page' => '普通页面');}
// 菜单
function qx_nav() {return array(
array('文章', array(
array('post-list', '文章管理', 'news'),
array('category', '文章分类', 'tag'),
)),
array('页面', array(
array('page-list', '页面管理', 'file'),
)),
array('站点', array(
array('setting', '站点设置', 'settings'),
array('system', '系统管理', 'info'),
)),
array('数据', array(
array('media', '媒体管理', 'image'),
array('data', '数据备份', 'archive'),
array('trash', '回收站', 'trash'),
)),
);
}

function qx_open($active, $title, $desc = '') {
$brand = trim((string)qx_site('name', ''));
if ($brand === '') $brand = '轻页 LitePage';
?><!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="qx-csrf" content="<?php echo qx_csrf_token(); ?>">
<meta name="qx-endpoint" content="<?php echo QX_ADMIN_URL; ?>index.php">
<title><?php echo h($title . ' - ' . $brand . ' 管理'); ?></title>
<link rel="stylesheet" href="<?php echo QX_ADMIN_URL; ?>style.css">
<link rel="shortcut icon" href="<?php echo h(qx_favicon()); ?>">
<script src="<?php echo QX_ADMIN_URL; ?>admin.js" defer></script>
</head>
<body class="pg-<?php echo h($active); ?>">
<div class="topbar">
<div class="topbar-left">
<button type="button" class="menu-toggle" data-toggle-side aria-label="菜单"><?php echo qx_icon('menu', 20); ?></button>
<div class="brand"><img class="brand-logo" src="<?php echo h(QX_LOGO); ?>" alt="<?php echo h($brand); ?>" onerror='this.outerHTML=<?php echo qx_js($brand); ?>'></div>
</div>
<div class="user-box">
<span class="topbar-user"><?php echo qx_icon('user', 16); ?> <?php echo h(QX_AUTHOR); ?></span>
<form method="post" class="inline-form"><?php echo qx_csrf_field(); ?>
<input type="hidden" name="action" value="logout">
<button type="submit" class="link-btn"><?php echo qx_icon('logout', 14); ?> 退出登录</button>
</form>
</div>
</div>
<aside class="sidebar" id="qx-sidebar">
<?php foreach (qx_nav() as $g): ?>
<div class="nav-label"><?php echo h($g[0]); ?></div>
<?php foreach ($g[1] as $n): ?>
<a class="nav-item<?php echo $n[0] === $active ? ' active' : ''; ?>" href="<?php echo QX_ADMIN_URL; ?>?m=<?php echo h($n[0]); ?>">
<span class="nav-main"><?php echo qx_icon($n[2], 16); ?><span><?php echo h($n[1]); ?></span></span>
</a>
<?php endforeach; ?>
<?php endforeach; ?>
</aside>
<div class="content">
<div class="page-head">
<div>
<div class="page-title"><?php echo h($title); ?></div>
<?php if ($desc !== ''): ?><div class="page-desc"><?php echo h($desc); ?></div><?php endif; ?>
</div>
</div>
<?php
}

function qx_tip($text, $label = '说明') {
echo '<button type="button" class="tip" aria-label="' . qx_attr($label) . '" data-tip="' . qx_attr($text) . '">' . qx_icon('info', 14) . '</button>';
}

function qx_close() {
?>
<div class="modal-overlay" id="qx-confirm">
<div class="modal confirm-modal">
<div class="modal-head"><span class="modal-title" id="qx-confirm-title"></span></div>
<div class="modal-body"><p class="confirm-text" id="qx-confirm-text"></p></div>
<div class="modal-foot">
<button type="button" class="btn" data-confirm-cancel>取消操作</button>
<button type="button" class="btn btn-danger" id="qx-confirm-ok"></button>
</div>
</div>
</div>
</div>
</body>
</html>
<?php
}

require_once __DIR__ . '/actions.php';

function qx_alert() {
$f = qx_flash();
if (!$f) return;
$icons = array('success' => 'check-circle', 'error' => 'alert', 'warning' => 'alert', 'info' => 'info');
$i = isset($icons[$f['t']]) ? $icons[$f['t']] : 'info';
echo '<div class="alert alert-' . h($f['t']) . '">' . qx_icon($i, 16) . '<span>' . h($f['m']) . '</span></div>';
}
