<?php
// 轻页 LitePage 引擎核心
defined('QX') or exit;

ini_set('display_errors', '0');

// 安全响应头
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header_remove('X-Powered-By');

define('QX_ROOT', __DIR__);
define('QX_DATA', QX_ROOT . '/data');
define('QX_VIEW', QX_ROOT . '/view');

$qx_dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
define('QX_BASE', $qx_dir === '/' || $qx_dir === '.' ? '' : rtrim($qx_dir, '/'));

mb_internal_encoding('UTF-8');
date_default_timezone_set('Asia/Shanghai');

require __DIR__ . '/config.php';

// 未安装时引导到安装向导
if (PHP_SAPI !== 'cli' && QX_ADMIN_HASH === '' && basename((string)($_SERVER['SCRIPT_NAME'] ?? '')) !== 'install.php') {
header('Location: ' . qx_base_url() . '/install.php');
exit;
}

/* 排版 */
// 中英加空格
function qx_spacing($s) {
if (!is_string($s) || $s === '' || !preg_match('~\p{Han}~u', $s)) return $s;
static $rules = [
'~(\p{Han})([a-zA-Z0-9\p{Ps}])(?![^<]*>)~u' => '\1 \2',
'~([a-zA-Z0-9\p{Pe}])(\p{Han})(?![^<]*>)~u' => '\1 \2',
'~([!?‽:;,.%])(\p{Han})~u' => '\1 \2',
'~(&amp;?(?:amp)?;) (\p{Han})(?![^<]*>)~u' => '\1\2',
'~(\p{Han})(<[a-zA-Z]+?.*?>)~u' => '\1 \2',
'~(\p{Han})(</[a-zA-Z]+>)~u' => '\1\2 ',
'~(</[a-zA-Z]+>)(\p{Han})~u' => '\1 \2',
'~(<[a-zA-Z]+?.*?>)(\p{Han})~u' => ' \1\2',
'~[ ]*([「」『』（）〈〉《》【】〔〕〖〗〘〙〚〛])[ ]*~u' => '\1',
];
foreach ($rules as $p => $r) {
$out = preg_replace($p, $r, $s);
if ($out !== null) $s = $out;
}
return $s;
}

// 安全取整
function qx_int($v, $d = 0) {
return is_numeric($v) ? (int)$v : $d;
}

// 安全取字符串参数，数组注入视为缺省
function qx_get_str($key, $d = '') {
return isset($_GET[$key]) && is_string($_GET[$key]) ? $_GET[$key] : $d;
}

// 还原 autoP 分段
function qx_autop($text) {
$text = (string)$text;
if ($text === '') return '';
$text = str_replace(array("\r\n", "\r"), "\n", $text);
// 归一化 br
$text = preg_replace('/<br\s*\/?>\s*/i', "\n", $text);

// 保护块级容器
$holders = array();
$protect = '~<(pre|code|script|style|blockquote)[^>]*>.*?</\1>~is';
$text = preg_replace_callback($protect, function($m) use (&$holders) {
$holders[] = $m[0];
return "\x1A" . (count($holders) - 1) . "\x1A";
}, $text);

// 跳过标签
$skip = '(?:<\/?[a-zA-Z][^>]*?>|<!--.*?-->)(*SKIP)(*FAIL)';
// 空白行分段
$text = preg_replace('~' . $skip . '|\n{2,}~', "</p>\n\n<p>", $text);
// 换行转 br
$text = preg_replace('~' . $skip . '|([^\n])\n([^\n])~', '$1<br>' . "\n" . '$2', $text);

// 包裹 p
$text = '<p>' . $text . '</p>';

// 还原保护块
$text = preg_replace_callback('/\x1A(\d+)\x1A/', function($m) use ($holders) {
return isset($holders[(int)$m[1]]) ? $holders[(int)$m[1]] : $m[0];
}, $text);

// 清理块级边界
$blockOpen = '(?:blockquote|ul|ol|li|table|thead|tbody|tr|td|th|div|pre|h[1-6]|hr|p|dl|dt|dd|figure|section|article|header|footer|nav|aside|form|fieldset|address|script|style)';
$text = preg_replace('~<p>\s*(</?' . $blockOpen . '[^>]*>)~i', '$1', $text);
$text = preg_replace('~(</?' . $blockOpen . '[^>]*>)\s*</p>~i', '$1', $text);

// 去掉多余 br
$text = preg_replace('~>(\s*<br\s*/?>\s*)+~i', '>', $text);
$text = preg_replace('~(\s*<br\s*/?>\s*)+<~i', '<', $text);

// 引用内换行转 br
$text = preg_replace_callback('~<blockquote[^>]*>(.*?)</blockquote>~is', function($m) {
return '<blockquote>' . preg_replace('/([^\n])\n([^\n])/', '$1<br>' . "\n" . '$2', $m[1]) . '</blockquote>';
}, $text);

return $text;
}

/* Markdown 转换 */
function qx_md_escape($s) {
return str_replace(array('&', '<', '>', '"', "'"), array('&amp;', '&lt;', '&gt;', '&quot;', '&#39;'), $s);
}
function qx_md_inline($s) {
$s = qx_md_escape($s);
$s = preg_replace('/`([^`]+)`/', '<code>$1</code>', $s);
// 图片与链接地址只放行安全协议
$s = preg_replace_callback('/!\[([^\]]*)\]\(([^)\s]+)\)/', function ($m) {
$u = qx_safe_url(html_entity_decode($m[2], ENT_QUOTES, 'UTF-8'));
return $u === '' ? $m[1] : '<img src="' . h($u) . '" alt="' . $m[1] . '">';
}, $s);
$s = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/', function ($m) {
$u = qx_safe_url(html_entity_decode($m[2], ENT_QUOTES, 'UTF-8'));
return $u === '' ? $m[1] : '<a href="' . h($u) . '">' . $m[1] . '</a>';
}, $s);
$s = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $s);
$s = preg_replace('/(^|[^\\*])\*([^*]+)\*/', '$1<em>$2</em>', $s);
$s = preg_replace('/__([^_]+)__/', '<strong>$1</strong>', $s);
return $s;
}
function qx_markdown($text) {
$text = str_replace(array("\r\n", "\r"), "\n", (string)$text);
$lines = explode("\n", $text);
$out = array();
$para = array();
$listType = null;
$listBuf = array();
$inCode = false;
$codeBuf = array();
$flushPara = function () use (&$out, &$para) {
if (!$para) return;
$block = implode("\n", $para);
if (preg_match('~<[a-zA-Z/!][^>]*>~', $block)) {
$out[] = $block;
} else {
$out[] = '<p>' . implode("<br>", array_map('qx_md_inline', $para)) . '</p>';
}
$para = array();
};
$flushList = function () use (&$out, &$listType, &$listBuf) {
if (!$listType || !$listBuf) { $listType = null; $listBuf = array(); return; }
$tag = $listType === 'ul' ? 'ul' : 'ol';
$items = '';
foreach ($listBuf as $x) $items .= '<li>' . qx_md_inline($x) . '</li>';
$out[] = '<' . $tag . '>' . $items . '</' . $tag . '>';
$listType = null; $listBuf = array();
};
foreach ($lines as $line) {
$s = trim($line);
if (strpos($s, '```') === 0) {
if (!$inCode) { $flushPara(); $flushList(); $inCode = true; $codeBuf = array(); }
else { $out[] = '<pre><code>' . qx_md_escape(implode("\n", $codeBuf)) . '</code></pre>'; $inCode = false; }
continue;
}
if ($inCode) { $codeBuf[] = $line; continue; }
if ($s === '') { $flushPara(); $flushList(); continue; }
$h = '';
if (substr($s, 0, 6) === '######') { $h = '<h6>' . qx_md_inline(substr($s, 6)) . '</h6>'; }
elseif (substr($s, 0, 5) === '#####') { $h = '<h5>' . qx_md_inline(substr($s, 5)) . '</h5>'; }
elseif (substr($s, 0, 4) === '####') { $h = '<h4>' . qx_md_inline(substr($s, 4)) . '</h4>'; }
elseif (substr($s, 0, 3) === '###') { $h = '<h3>' . qx_md_inline(substr($s, 3)) . '</h3>'; }
elseif (substr($s, 0, 2) === '##') { $h = '<h2>' . qx_md_inline(substr($s, 2)) . '</h2>'; }
elseif (substr($s, 0, 1) === '#') { $h = '<h1>' . qx_md_inline(substr($s, 1)) . '</h1>'; }
if ($h !== '') { $flushPara(); $flushList(); $out[] = $h; continue; }
if (substr($s, 0, 1) === '>') { $flushPara(); $flushList(); $out[] = '<blockquote>' . qx_md_inline(ltrim(substr($s, 1))) . '</blockquote>'; continue; }
if (preg_match('/^(\s*)([-*]|\d+\.)\s+(.*)$/', $s, $m)) {
$flushPara();
$t = ($m[2] === '-' || $m[2] === '*') ? 'ul' : 'ol';
if ($listType !== $t) { $flushList(); $listType = $t; }
$listBuf[] = $m[3];
continue;
}
$flushList();
$para[] = $s;
}
$flushPara(); $flushList();
return implode("\n", $out);
}

/* 数据层 */

/* 写盘 */
// 导出字面量
function qx_export($v) {
if (is_bool($v)) return $v ? 'true' : 'false';
if (is_int($v)) return (string)$v;
if (is_float($v)) return rtrim(rtrim(sprintf('%.10F', $v), '0'), '.');
if ($v === null) return 'null';
if (is_string($v)) return "'" . str_replace(array('\\', "'"), array('\\\\', "\\'"), $v) . "'";
if (!is_array($v)) return 'null';
if (!$v) return '[]';
$isList = array_keys($v) === range(0, count($v) - 1);
if ($isList) {
$out = '';
foreach ($v as $x) $out .= "\n" . qx_export($x) . ',';
return '[' . $out . "\n]";
}
$scalar = true;
foreach ($v as $x) if (is_array($x)) { $scalar = false; break; }
if ($scalar) {
$parts = array();
foreach ($v as $k => $x) $parts[] = qx_export((string)$k) . ' => ' . qx_export($x);
return '[' . implode(', ', $parts) . ']';
}
$out = '';
foreach ($v as $k => $x) $out .= "\n" . qx_export((string)$k) . ' => ' . qx_export($x) . ',';
return '[' . $out . "\n]";
}

// 原子替换
function qx_write($path, $content) {
$dir = dirname($path);
if (!is_dir($dir)) @mkdir($dir, 0775, true);
$tmp = $path . '.' . getmypid() . '.tmp.php';
if (@file_put_contents($tmp, $content, LOCK_EX) === false) return false;
if (!@rename($tmp, $path)) {
@unlink($tmp);
return false;
}
if (function_exists('opcache_invalidate')) @opcache_invalidate($path, true);
return true;
}

// 保存数据
function qx_data_save($name, array $data) {
$name = basename($name);
$ok = qx_write(QX_DATA . '/' . $name . '.php',
"<?php\ndefined('QX') or exit;\nreturn " . qx_export($data) . ";\n");
// 同步内存缓存，避免同请求内读到旧值
if ($ok) {
$cache = &qx_data_cache();
$cache[$name] = $data;
}
return $ok;
}

/* 底层读取 */
// 数据缓存
function &qx_data_cache() {
static $cache = array();
return $cache;
}

function &qx_data_ref($name) {
$cache = &qx_data_cache();
if (!array_key_exists($name, $cache)) {
$file = QX_DATA . '/' . $name . '.php';
$cache[$name] = is_file($file) ? include $file : array();
}
return $cache[$name];
}

function qx_data($name) {
$d = &qx_data_ref($name);
return $d;
}

// 保存 items
function qx_items_save($name, array $items) {
$name = basename($name);
$d = &qx_data_ref($name);
if (!is_array($d)) $d = array();
$d['items'] = $items;
return qx_data_save($name, $d);
}

function qx_items($name) {
$d = qx_data($name);
return is_array($d) && isset($d['items']) && is_array($d['items']) ? $d['items'] : [];
}

function qx_site($key = null, $default = null) {
$site = qx_data('site');
if ($key === null) return $site;
return array_key_exists($key, $site) ? $site[$key] : $default;
}

// 私密内容前台不可访问，隐藏内容不列入列表但可凭链接打开
function qx_viewable($status) {
return $status === 'publish' || $status === 'hidden';
}

/* 页面 */
function qx_pages() {
return qx_items('page');
}

function qx_page($slug) {
foreach (qx_pages() as $p) {
if ($p['slug'] === $slug) return $p;
}
return null;
}

function qx_page_body($slug) {
$file = QX_DATA . '/page/' . basename((string)$slug) . '.php';
return is_file($file) ? include $file : '';
}

/* 路由 */
// 不依赖 PATH_INFO
function qx_route() {
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$path = rawurldecode(is_string($path) ? $path : '/');
if (QX_BASE !== '' && strpos($path, QX_BASE) === 0) $path = substr($path, strlen(QX_BASE));
$path = '/' . trim($path, '/');
if ($path === '/sitemap.xml') return array('tpl' => qx_sitemap_on('xml') ? 'sitemap' : '404');
if ($path === '/sitemap.html') return array('tpl' => qx_sitemap_on('html') ? 'sitemap-html' : '404');

// 搜索只认站点根地址，其它路径带 s 时跳回根，避免同一内容多出一批地址
if (isset($_GET['s']) && is_string($_GET['s']) && trim($_GET['s']) !== '') {
if ($path === '/' || $path === '') return array('tpl' => 'search', 'keywords' => trim($_GET['s']));
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
header('Location: ' . qx_base_url() . '/?s=' . rawurlencode(trim($_GET['s'])), true, 301);
exit;
}
}

// 首页
if ($path === '/' || $path === '') {
$home = qx_home_page();
if ($home) return array('tpl' => 'home', 'page' => $home, 'home' => true);
return array('tpl' => 'blog', 'home' => true);
}

// 首页页面只认站点根地址
$homeSlug = (string)qx_site('homeSlug', '');
if ($homeSlug !== '' && $path === '/' . $homeSlug && !in_array($homeSlug, array('blog', 'archive'), true)) {
header('Location: ' . qx_base_url() . '/', true, 301);
exit;
}

if ($path === '/blog') {
$page = isset($_GET['p']) ? max(1, (int)$_GET['p']) : 1;
return array('tpl' => 'blog', 'page' => $page);
}
if ($path === '/archive') {
return array('tpl' => 'archive');
}

// 固定链接前缀路径（分类页与文章，段数与单段路由互不干扰）
$segs = $path === '/' ? array() : explode('/', trim($path, '/'));
$n = count($segs);
$catPre = qx_category_prefix();
if ($catPre !== '' && $n === 2 && $segs[0] === $catPre && $segs[1] !== '') {
$cat = qx_category($segs[1]);
if ($cat === null) return array('tpl' => '404');
return array('tpl' => 'category', 'cat' => $cat, 'page' => max(1, (int)($_GET['p'] ?? 1)));
}
$postPre = qx_permalink_prefix();
if ($postPre !== '' && $n >= 2 && implode('/', array_slice($segs, 0, $n - 1)) === $postPre && $segs[$n - 1] !== '') {
$post = qx_post($segs[$n - 1]);
if ($post === null || !qx_viewable($post['status'] ?? 'publish')) return array('tpl' => '404');
return array('tpl' => 'post', 'post' => $post);
}

$slug = trim($path, '/');
if ($slug !== '' && strpos($slug, '/') === false) {
// 文章优先
$post = qx_post($slug);
if ($post !== null) {
if (!qx_viewable($post['status'] ?? 'publish')) return array('tpl' => '404');
// 设置了前缀后旧单段地址 301 到新地址
// 解锁失败时不跳转，否则错误提示会被跳转吞掉
$unlocking = (($_POST['action'] ?? '') === 'unlock');
if ($postPre !== '' && !$unlocking) {
header('Location: ' . qx_post_url($slug), true, 301);
exit;
}
return array('tpl' => 'post', 'post' => $post);
}
// 页面
$pg = qx_page($slug);
if ($pg !== null) {
if (!qx_viewable($pg['status'] ?? 'publish')) return array('tpl' => '404');
$tpl = ($pg['template'] ?? 'page') === 'home' ? 'home' : 'page';
return array('tpl' => $tpl, 'page' => $pg);
}
}
return array('tpl' => '404');
}

// 文档标题
function qx_doc_title($name = '') {
$site = qx_site('name', '');
if ($name === '' || $name === null) return h($site);
return h($name . ' - ' . $site);
}

// 当前主题
// 目录名统一小写，同时兼容历史设置中的大写主题名
function qx_active_theme() {
$t = strtolower(trim((string)qx_site('theme', 'default')));
$t = preg_replace('/[^a-z0-9_\-]/', '', $t);
if ($t !== '' && is_file(QX_ROOT . '/themes/' . $t . '/style.css')) return $t;
return 'default';
}
function qx_theme_css() {
return QX_BASE . '/themes/' . qx_active_theme() . '/style.css';
}

// 图片等资源地址，只放行 http(s) 与站内路径
function qx_asset_path($u) {
$u = qx_safe_url($u);
if ($u === '') return '';
if (preg_match('~^https?://~i', $u)) return $u;
if (preg_match('~^[a-z][a-z0-9+.\-]*:~i', $u)) return '';
return '/' . ltrim($u, '/');
}

// 站内资源补站点前缀，允许站点装在二级目录
// 只认 img/vid/themes 三个目录，外部地址与相对路径原样返回
function qx_asset_base($u) {
$u = (string)$u;
if ($u === '' || QX_BASE === '' || $u[0] !== '/') return $u;
if (isset($u[1]) && $u[1] === '/') return $u;
return preg_match('~^/(img|vid|themes)/~', $u) ? QX_BASE . $u : $u;
}

// 正文里的资源地址补前缀
function qx_asset_html($html) {
if (QX_BASE === '' || !is_string($html) || $html === '') return $html;
if (strpos($html, '/img/') === false && strpos($html, '/vid/') === false && strpos($html, '/themes/') === false) return $html;
return preg_replace_callback('~(\s(?:src|href|poster)=["\'])(/[^"\']*)~i', function ($m) {
return $m[1] . qx_asset_base($m[2]);
}, $html);
}

// 站点图标，填写站点 Logo 后一并使用
function qx_favicon() {
$base = defined('QX_ROOT_URL') ? QX_ROOT_URL : QX_BASE;
$u = qx_asset_path(qx_site('adminLogo', ''));
if ($u === '') return $base . (is_file(QX_ROOT . '/img/favicon.ico') ? '/img/favicon.ico' : '/img/logo.svg');
return preg_match('~^https?://~i', $u) ? $u : $base . $u;
}

// 数据版本（全部数据文件的最新修改时间）
function qx_data_version() {
$max = 0;
$files = glob(QX_DATA . '/*.php');
if (is_array($files)) foreach ($files as $f) { $t = @filemtime($f); if ($t > $max) $max = $t; }
// store 存放验证码与限流计数，与内容无关，不参与版本计算
foreach (array('post', 'page') as $sub) {
$more = glob(QX_DATA . '/' . $sub . '/*.php');
if (is_array($more)) foreach ($more as $f) { $t = @filemtime($f); if ($t > $max) $max = $t; }
}
return $max;
}

// 前台缓存响应头，命中校验时返回 true（调用方应停止输出）
// $private 为 true 时强制最严格策略：受保护内容不允许任何中间缓存留存
function qx_send_cache_headers($html, $private = false) {
$c = qx_plugin('cdn', array());
if (!is_array($c)) $c = array();
// 未配置视为开启，显式关闭才不发缓存头
if (isset($c['on']) && empty($c['on'])) return false;
$mode = (string)($c['mode'] ?? 'smart');
if (!in_array($mode, array('smart', 'live', 'cache'), true)) $mode = 'smart';
$ver = qx_data_version();
$etag = '"' . md5((string)$html) . '"';
header('ETag: ' . $etag);
header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $ver > 0 ? $ver : time()) . ' GMT');
if ($private || $mode === 'live') {
header('Cache-Control: private, no-cache, no-store, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: ' . gmdate('D, d M Y H:i:s', time() - 86400) . ' GMT');
header('Vary: Cookie');
if ($mode === 'live') return false;
$inm = trim((string)($_SERVER['HTTP_IF_NONE_MATCH'] ?? ''));
if ($inm !== '' && ($inm === $etag || $inm === 'W/' . $etag)) {
http_response_code(304);
return true;
}
return false;
}
if ($mode === 'cache') {
$ttl = (int)($c['ttl'] ?? 60);
if ($ttl < 10 || $ttl > 3600) $ttl = 60;
header('Cache-Control: public, max-age=' . $ttl . ', stale-while-revalidate=' . ($ttl * 5));
} else {
header('Cache-Control: public, max-age=0, must-revalidate');
}
$inm = trim((string)($_SERVER['HTTP_IF_NONE_MATCH'] ?? ''));
if ($inm !== '' && ($inm === $etag || $inm === 'W/' . $etag)) {
http_response_code(304);
return true;
}
return false;
}

/* 博客领域 */

/* 分类 */
function qx_blog_categories() {
$d = qx_data('category');
return is_array($d) && isset($d['items']) ? $d['items'] : array();
}

// 按别名取分类
function qx_category($slug) {
foreach (qx_blog_categories() as $c) {
if (($c['slug'] ?? '') === $slug) return $c;
}
return null;
}

// 分类页地址
function qx_category_url($slug) {
return qx_base_url() . '/' . qx_category_prefix() . '/' . rawurlencode($slug) . '/';
}

// 分类下已发布文章
function qx_posts_cat($slug) {
$rows = array();
foreach (qx_posts() as $p) {
if (($p['category'] ?? '') === $slug) $rows[] = $p;
}
return $rows;
}

/* 文章 */
function qx_posts_all() {
return qx_items('post');
}

/* 定时发布 */
function qx_release_due() {
$now = time();
foreach (array('post', 'page') as $name) {
$d = &qx_data_ref($name);
if (!is_array($d) || !isset($d['items']) || !is_array($d['items'])) continue;
$dirty = false;
foreach ($d['items'] as $k => $it) {
if (($it['status'] ?? '') !== 'timed') continue;
if ((int)($it['pubdate'] ?? 0) > $now) continue;
$d['items'][$k]['status'] = 'publish';
$d['items'][$k]['modified'] = $now;
$dirty = true;
}
if ($dirty) qx_items_save($name, $d['items']);
}
}

// 前台列表排序
function qx_posts() {
$rows = array();
foreach (qx_posts_all() as $p) {
if (($p['status'] ?? 'publish') === 'publish') $rows[] = $p;
}
usort($rows, function ($a, $b) {
$sa = !empty($a['sticky']) ? 1 : 0;
$sb = !empty($b['sticky']) ? 1 : 0;
if ($sa !== $sb) return $sb - $sa;
return (int)($b['created'] ?? 0) - (int)($a['created'] ?? 0);
});
return $rows;
}
function qx_post($slug) {
foreach (qx_posts_all() as $p) if (($p['slug'] ?? '') === $slug) return $p;
return null;
}
function qx_post_body($slug) {
$file = QX_DATA . '/post/' . basename((string)$slug) . '.php';
return is_file($file) ? (string)include $file : '';
}
// 站点根 URL
function qx_base_url() {
if (defined('QX_ROOT_URL')) return QX_ROOT_URL;
$base = QX_BASE;
if (substr($base, -6) === '/admin') $base = substr($base, 0, -6);
return $base;
}
/* 固定链接 */
// 前缀清洗
function qx_permalink_clean($s) {
$s = strtolower(trim((string)$s));
$s = preg_replace('~[^a-z0-9\-/]+~', '', $s);
return trim($s, '/');
}
// 保留路径（真实文件系统路径）
function qx_permalink_reserved() {
return array('admin', 'data', 'themes', 'view', 'img', 'vid', 'config.php', 'router.php', 'index.php', 'robots.txt', 'sitemap.xml', 'sitemap.html', 'favicon.ico');
}
// 页面别名不许占用内置列表与归档路径
function qx_page_reserved() {
return array_merge(qx_permalink_reserved(), array('blog', 'archive'));
}
// 前缀可用：空值或非保留且不与另一前缀相同
function qx_permalink_ok($prefix, $other = '') {
return $prefix === '' || (!in_array($prefix, qx_permalink_reserved(), true) && $prefix !== $other);
}
// 文章路径前缀，空为单段路径
function qx_permalink_prefix() {
$c = qx_plugin('permalink', array());
$p = qx_permalink_clean(is_array($c) ? ($c['post'] ?? '') : '');
return qx_permalink_ok($p) ? $p : '';
}
// 分类路径前缀，默认 categories
function qx_category_prefix() {
$c = qx_plugin('permalink', array());
$p = qx_permalink_clean(is_array($c) ? ($c['cat'] ?? '') : '');
$post = qx_permalink_prefix();
if ($p !== '' && qx_permalink_ok($p, $post)) return $p;
foreach (array('categories', 'category', 'topics') as $d) {
if ($d !== $post) return $d;
}
return 'cat-x';
}

function qx_post_url($slug) {
$pre = qx_permalink_prefix();
return qx_base_url() . ($pre !== '' ? '/' . $pre : '') . '/' . rawurlencode($slug) . '/';
}
function qx_post_by_cid($cid) {
foreach (qx_posts_all() as $p) if ((int)($p['cid'] ?? 0) === (int)$cid) return $p;
return null;
}

/* 单个页面 */
function qx_page_url($slug) {
return qx_base_url() . '/' . rawurlencode($slug) . '/';
}
function qx_home_page() {
$slug = qx_site('homeSlug', '');
if ($slug === '') return null;
return qx_page($slug);
}

/* 渲染 */
function qx_plugin($key = null, $default = null) {
$d = qx_data('plugin');
if (!is_array($d)) $d = array();
if ($key === null) return $d;
return array_key_exists($key, $d) ? $d[$key] : $default;
}
function qx_space_on($field) {
$sp = qx_plugin('space', array());
return !empty($sp[$field]);
}
// 正文渲染
function qx_render_content($html, $spacing = true) {
$html = (string)$html;
if (preg_match('/^\s*<!--markdown-->/', $html)) {
$html = preg_replace('/^\s*<!--markdown-->\s*/', '', $html, 1);
$html = qx_markdown($html);
} else {
$html = qx_autop($html);
}
if ($spacing && qx_space_on('content')) $html = qx_spacing($html);
$html = qx_asset_html($html);
return $html;
}

// 编辑页读正文
function qx_body_edit($slug, $sub = 'post') {
$file = QX_DATA . '/' . basename((string)$sub) . '/' . basename((string)$slug) . '.php';
$c = is_file($file) ? (string)include $file : '';
return preg_replace('/^\s*<!--markdown-->\s*/', '', $c, 1);
}
function qx_render_title($t) {
$t = (string)$t;
if (qx_space_on('title')) $t = qx_spacing($t);
return h($t);
}

/* 密码保护 */
function qx_protect_conf() {
$p = qx_plugin('protect', array());
if (empty($p['secret'])) {
// 回退密钥
$p['secret'] = defined('QX_SECRET') ? QX_SECRET : 'hao-blog-secret';
}
return $p;
}
// 自动加密，发表超过设定天数后追加阅读密码
function qx_auto_conf() {
$conf = qx_protect_conf();
$at = isset($conf['auto']) && is_array($conf['auto']) ? $conf['auto'] : array();
$days = (int)($at['days'] ?? 0);
if (!in_array($days, array(30, 180, 365, 1095), true)) $days = 365;
return array('on' => !empty($at['on']), 'days' => $days);
}
// 发表至今是否已超过设定时长
function qx_post_aged($post) {
$conf = qx_auto_conf();
if (!$conf['on']) return false;
$t = max((int)($post['created'] ?? 0), (int)($post['pubdate'] ?? 0));
return $t > 0 && time() - $t >= $conf['days'] * 86400;
}
// 每篇独立的 6 位数字密码，按编号与站点密钥推导，不落库
function qx_post_auto_pwd($post) {
$cid = (int)($post['cid'] ?? 0);
$seed = $cid > 0 ? 'p' . $cid : 's' . (string)($post['slug'] ?? '');
$v = hexdec(substr(hash_hmac('sha256', $seed, (string)qx_protect_conf()['secret']), 0, 7));
return str_pad((string)($v % 1000000), 6, '0', STR_PAD_LEFT);
}
// 全站访问密码是否生效
function qx_global_on() {
$conf = qx_protect_conf();
return !empty($conf['global']) && !empty($conf['global_password']);
}
function qx_post_auto_locked($post) {
if (!is_array($post) || !empty($post['password'])) return false;
// 全站访问密码已生效时无需重复
if (qx_global_on()) return false;
return qx_post_aged($post);
}
function qx_post_protected($post) {
if (!is_array($post)) return false;
$cid = (int)($post['cid'] ?? 0);
$conf = qx_protect_conf();
// 排除列表
if (in_array($cid, (array)($conf['exclude'] ?? array()), true)) return false;
if (!empty($post['password'])) return true;
if (qx_global_on()) return true;
return qx_post_auto_locked($post);
}
// 该篇是否实际带密码，单篇密码或自动加密
function qx_post_locked($post) {
if (!is_array($post)) return false;
if (empty($post['password']) && !qx_post_auto_locked($post)) return false;
return qx_post_protected($post);
}
// 所需密码
function qx_post_required_pwd($post) {
if (!empty($post['password'])) return (string)$post['password'];
if (qx_global_on()) return (string)qx_protect_conf()['global_password'];
if (qx_post_auto_locked($post)) return qx_post_auto_pwd($post);
return '';
}
// 全站密码：同一浏览器 10 分钟内免重复输入
// 单篇密码与自动加密密码不享受此待遇，仍是每次打开都要输
function qx_global_ttl() {
return 600;
}
function qx_cookie_path() {
return QX_BASE === '' ? '/' : QX_BASE . '/';
}
function qx_global_sign($exp, $pwd) {
return hash_hmac('sha256', 'global|' . (int)$exp . '|' . (string)$pwd, qx_protect_conf()['secret']);
}
function qx_global_remember($pwd) {
$exp = time() + qx_global_ttl();
$val = $exp . '.' . qx_global_sign($exp, $pwd);
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
setcookie('qx_gp', $val, array(
'expires' => $exp, 'path' => qx_cookie_path(), 'httponly' => true, 'samesite' => 'Lax', 'secure' => $secure
));
$_COOKIE['qx_gp'] = $val;
}
function qx_global_remembered($pwd) {
$v = isset($_COOKIE['qx_gp']) && is_string($_COOKIE['qx_gp']) ? $_COOKIE['qx_gp'] : '';
if ($v === '') return false;
$parts = explode('.', $v, 2);
if (count($parts) !== 2) return false;
$exp = (int)$parts[0];
if ($exp < time()) return false;
return hash_equals(qx_global_sign($exp, $pwd), $parts[1]);
}
// 一次性访问票据
// 解锁成功后只把票据放在紧随的跳转地址上，不写 Cookie、不记忆
// 票据到期或地址上不带票据，正文就不再输出，刷新或重开都要重新输入密码
function qx_unlock_ttl() {
return 10;
}
function qx_unlock_sign($slug, $exp, $nonce) {
return hash_hmac('sha256', 'unlock|' . (string)$slug . '|' . (int)$exp . '|' . (string)$nonce, qx_protect_conf()['secret']);
}
function qx_unlock_token($slug) {
$exp = time() + qx_unlock_ttl();
$nonce = bin2hex(random_bytes(6));
return $exp . '.' . $nonce . '.' . qx_unlock_sign($slug, $exp, $nonce);
}
// 地址附票据
function qx_url_with_token($url, $slug) {
$url = (string)$url;
// 旧票据不带到新地址上
if (strpos($url, 'qxk=') !== false) {
$parts = explode('?', $url, 2);
$q = array();
if (isset($parts[1])) parse_str($parts[1], $q);
unset($q['qxk']);
$url = $parts[0] . ($q ? '?' . http_build_query($q) : '');
}
$sep = strpos($url, '?') === false ? '?' : '&';
return $url . $sep . 'qxk=' . qx_unlock_token($slug);
}
// 票据是否为该篇本次有效
// 一次一用：刷新、重开、把地址发给别人都拿不到正文
function qx_token_ok($slug) {
$t = isset($_GET['qxk']) && is_string($_GET['qxk']) ? $_GET['qxk'] : '';
if ($t === '') return false;
$parts = explode('.', $t, 3);
if (count($parts) !== 3) return false;
$exp = (int)$parts[0];
$nonce = $parts[1];
if ($exp < time() || !preg_match('~^[0-9a-f]{12}$~', $nonce)) return false;
if (!hash_equals(qx_unlock_sign($slug, $exp, $nonce), $parts[2])) return false;
qx_session_start();
$used = isset($_SESSION['qx_used']) && is_array($_SESSION['qx_used']) ? $_SESSION['qx_used'] : array();
if (isset($used[$nonce])) return false;
$used[$nonce] = time();
if (count($used) > 20) $used = array_slice($used, -20, null, true);
$_SESSION['qx_used'] = $used;
return true;
}
function qx_post_unlocked($post) {
if (!qx_post_protected($post)) return true;
$pwd = qx_post_required_pwd($post);
if ($pwd === '') return true;
// 全站密码记住 10 分钟；单篇与自动加密仍凭一次性票据
if (empty($post['password']) && qx_global_on() && qx_global_remembered($pwd)) return true;
return qx_token_ok((string)($post['slug'] ?? ''));
}
// 提交解锁
function qx_post_unlock($post, $input) {
if (!qx_post_protected($post)) return true;
$pwd = qx_post_required_pwd($post);
if ($pwd === '' || !is_string($input)) return false;
if (!hash_equals($pwd, $input)) return false;
if (empty($post['password']) && qx_global_on()) qx_global_remember($pwd);
return true;
}

/* 搜索 */
function qx_search_posts($kw) {
$kw = trim((string)$kw);
$out = array();
if (mb_strlen($kw, 'UTF-8') > 50) $kw = mb_substr($kw, 0, 50, 'UTF-8');
foreach (qx_posts() as $p) {
if ($kw === '' || mb_stripos($p['title'], $kw) !== false || mb_stripos(strip_tags(qx_post_body($p['slug'])), $kw) !== false) {
$out[] = $p;
}
}
return $out;
}

/* 归档 */
function qx_archives() {
$map = array();
foreach (qx_posts() as $p) {
$y = date('Y', (int)($p['created'] ?? 0));
$m = date('m', (int)($p['created'] ?? 0));
$map[$y][$m][] = $p;
}
return $map;
}

/* 分页 */
// 页码规范化：第 1 页不带 p、越界归到末页，非正式地址 301 过去
function qx_pager_guard($page, $totalPages, $prefix) {
$page = max(1, (int)$page);
$totalPages = max(1, (int)$totalPages);
if ($page > $totalPages) $page = $totalPages;
$raw = isset($_GET['p']) && is_string($_GET['p']) ? $_GET['p'] : '';
if ($raw === ($page > 1 ? (string)$page : '')) return;
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') return;
header('Location: ' . ($page > 1 ? $prefix . '?p=' . $page : $prefix), true, 301);
exit;
}

// 前台分页条
function qx_pager_html($page, $totalPages, $prefix = '') {
$page = (int)$page;
$totalPages = (int)$totalPages;
if ($totalPages <= 1) return '';
// 第 1 页的正式地址不带 p 参数，避免同一内容两个 URL
$href = function ($n) use ($prefix) { return $prefix . ($n > 1 ? '?p=' . $n : ''); };
$out = $page > 1
? '<a class="pager-prev" href="' . h($href($page - 1)) . '">上一页</a>'
: '<span class="pager-prev is-disabled">上一页</span>';
// 页码窗口：首末页 + 当前前后两页
$nums = array(1, $totalPages);
for ($i = $page - 2; $i <= $page + 2; $i++) {
if ($i >= 1 && $i <= $totalPages) $nums[] = $i;
}
$nums = array_unique($nums);
sort($nums);
$last = 0;
foreach ($nums as $n) {
if ($last && $n - $last > 1) $out .= '<span class="pager-gap">…</span>';
$out .= $n === $page
? '<span class="pager-num current">' . $n . '</span>'
: '<a class="pager-num" href="' . h($href($n)) . '">' . $n . '</a>';
$last = $n;
}
$out .= $page < $totalPages
? '<a class="pager-next" href="' . h($href($page + 1)) . '">下一页</a>'
: '<span class="pager-next is-disabled">下一页</span>';
return '<nav class="pager">' . $out . '</nav>';
}

/* 站点地图 */
// 开关
function qx_sitemap_on($which = '') {
$c = qx_plugin('sitemap', array());
if (!is_array($c) || empty($c['on'])) return false;
if ($which !== '' && empty($c[$which])) return false;
return true;
}

// 链接集合
function qx_sitemap_urls() {
$site = rtrim((string)qx_site('siteUrl', ''), '/');
$base = rtrim(qx_base_url(), '/');
$prefix = $site !== '' ? $site : $base;
$link = function ($path) use ($prefix) { return $prefix . '/' . ltrim((string)$path, '/'); };
$rel = function ($u) use ($base) {
$u = (string)$u;
if ($base !== '' && strpos($u, $base) === 0) $u = substr($u, strlen($base));
return ltrim($u, '/');
};
$home = (string)qx_site('homeSlug', '');
$posts = qx_posts();
$latest = 0;
foreach ($posts as $p) {
$latest = max($latest, (int)($p['modified'] ?? 0), (int)($p['created'] ?? 0));
}
$out = array();
$out[] = array('loc' => $link(''), 'lastmod' => $latest);
$out[] = array('loc' => $link('blog/'), 'lastmod' => $latest);
$out[] = array('loc' => $link('archive/'), 'lastmod' => $latest);
foreach (qx_pages() as $pg) {
if (($pg['status'] ?? 'publish') !== 'publish') continue;
$s = (string)($pg['slug'] ?? '');
if ($s === '' || $s === $home) continue;
if (in_array($s, qx_page_reserved(), true)) continue;
$out[] = array('loc' => $link(rawurlencode($s) . '/'), 'lastmod' => 0);
}
foreach (qx_blog_categories() as $c) {
$s = (string)($c['slug'] ?? '');
if ($s === '') continue;
$out[] = array('loc' => $link($rel(qx_category_url($s))), 'lastmod' => 0);
}
foreach ($posts as $p) {
$out[] = array(
'loc' => $link($rel(qx_post_url($p['slug']))),
'lastmod' => max((int)($p['modified'] ?? 0), (int)($p['created'] ?? 0)),
);
}
return $out;
}

// XML 内容
function qx_sitemap_xml() {
$o = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
$o .= '<!-- LitePage sitemap -->' . "\n";
$o .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach (qx_sitemap_urls() as $u) {
$o .= '  <url><loc>' . h($u['loc']) . '</loc>';
if (!empty($u['lastmod'])) $o .= '<lastmod>' . date('Y-m-d', (int)$u['lastmod']) . '</lastmod>';
$o .= '</url>' . "\n";
}
$o .= '</urlset>' . "\n";
return $o;
}

// HTML 内容
function qx_sitemap_html() {
$name = (string)qx_site('name', '博客');
$css = 'body{margin:0;padding:40px 20px;background:#f5f5f5;color:#000;font-size:14px;'
. 'font-family:-apple-system,"PingFang SC","Microsoft YaHei",sans-serif;line-height:1.8;}'
. 'h1{max-width:640px;margin:0 auto 20px;font-size:16px;}'
. 'ul{max-width:640px;margin:0 auto;padding:0;list-style:none;}'
. 'li{display:flex;justify-content:space-between;gap:20px;padding:5px 0;border-bottom:1px solid #e5e5e5;}'
. 'li a{color:#000;text-decoration:none;word-break:break-all;}'
. 'li a:hover{color:#999;}'
. 'li span{color:#999;font-size:12px;white-space:nowrap;}';
$o = "<!DOCTYPE html>\n<html lang=\"zh-CN\">\n<head>\n<meta charset=\"UTF-8\">\n";
$o .= "<meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">\n";
$o .= '<title>' . h('站点地图 - ' . $name) . "</title>\n";
$o .= '<style>' . $css . "</style>\n</head>\n<body>\n";
$o .= '<!-- LitePage sitemap -->' . "\n";
$o .= '<h1>站点地图</h1>' . "\n<ul>\n";
foreach (qx_sitemap_urls() as $u) {
$o .= '<li><a href="' . h($u['loc']) . '">' . h($u['loc']) . '</a>';
if (!empty($u['lastmod'])) $o .= '<span>' . date('Y-m-d', (int)$u['lastmod']) . '</span>';
$o .= "</li>\n";
}
$o .= "</ul>\n</body>\n</html>\n";
return $o;
}

// 原子写普通文件（临时文件带 .php 后缀，防直读泄露）
function qx_write_plain($path, $content) {
$tmp = $path . '.' . getmypid() . '.tmp.php';
if (@file_put_contents($tmp, $content, LOCK_EX) === false) return false;
if (!@rename($tmp, $path)) {
@unlink($tmp);
return false;
}
if (function_exists('opcache_invalidate')) @opcache_invalidate($path, true);
return true;
}

// 删除本程序生成的地图
function qx_sitemap_drop($path) {
if (!is_file($path)) return;
$s = (string)@file_get_contents($path);
if (strpos($s, 'LitePage sitemap') === false) return;
@unlink($path);
if (function_exists('opcache_invalidate')) @opcache_invalidate($path, true);
}

// 写出站点地图
function qx_sitemap_write($conf = null) {
if ($conf === null) $conf = qx_plugin('sitemap', array());
if (!is_array($conf)) $conf = array();
$xmlPath = QX_ROOT . '/sitemap.xml';
$htmlPath = QX_ROOT . '/sitemap.html';
if (empty($conf['on'])) {
// 关闭时清理，仅删带标记的文件
qx_sitemap_drop($xmlPath);
qx_sitemap_drop($htmlPath);
return true;
}
$ok = true;
if (!empty($conf['xml'])) $ok = qx_write_plain($xmlPath, qx_sitemap_xml()) && $ok;
else qx_sitemap_drop($xmlPath);
if (!empty($conf['html'])) $ok = qx_write_plain($htmlPath, qx_sitemap_html()) && $ok;
else qx_sitemap_drop($htmlPath);
return $ok;
}

/* robots.txt */
// 内容
function qx_robots_text($conf = null) {
if ($conf === null) $conf = qx_plugin('robots', array());
if (!is_array($conf)) $conf = array();
$o = "User-agent: *\n";
if (!empty($conf['block'])) {
$o .= "Disallow: /\n";
} else {
$lines = preg_split('/\r\n|\r|\n/', (string)($conf['paths'] ?? ''));
foreach ($lines as $l) {
$l = trim((string)$l);
if ($l === '') continue;
if ($l[0] !== '/') $l = '/' . $l;
$o .= 'Disallow: ' . $l . "\n";
}
if (!empty($conf['sitemap']) && qx_sitemap_on('xml')) {
$site = rtrim((string)qx_site('siteUrl', ''), '/');
if ($site === '') $site = rtrim(qx_base_url(), '/');
$o .= "\nSitemap: " . $site . "/sitemap.xml\n";
}
}
$o .= "\n# LitePage robots\n";
return $o;
}

// 写出（关闭时不碰文件）
function qx_robots_write($conf = null) {
if ($conf === null) $conf = qx_plugin('robots', array());
if (!is_array($conf) || empty($conf['on'])) return true;
return qx_write_plain(QX_ROOT . '/robots.txt', qx_robots_text($conf));
}

/* 存储层 */

// php 防下载
function qx_store_file($name) {
return QX_STORE_DATA . '/' . $name . '.php';
}

function qx_store_load($name, $initial = null) {
$path = qx_store_file($name);
if (!is_file($path)) return $initial;
$raw = trim((string)include $path);
if ($raw === '') return $initial;
$d = json_decode($raw, true);
return is_array($d) ? $d : $initial;
}

// 防并发覆盖
function qx_store_mutate($name, callable $fn, $initial = null) {
$path = qx_store_file($name);
$tmp  = $path . '.' . getmypid() . '.tmp.php';
if (!is_dir(QX_STORE_DATA)) @mkdir(QX_STORE_DATA, 0775, true);
$lock = @fopen($path . '.lock', 'c');
if (!$lock) return false;
if (!flock($lock, LOCK_EX)) { fclose($lock); return false; }
$raw = is_file($path) ? trim((string)(include $path)) : '';
$data = ($raw === '') ? $initial : json_decode($raw, true);
if (!is_array($data)) $data = $initial;
$fn($data);
$json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
if ($json === false || strpos($json, "\nQXDATA;") !== false) {
flock($lock, LOCK_UN); fclose($lock);
return false;
}
$src = "<?php\ndefined('QX') or exit;\nreturn <<<'QXDATA'\n" . $json . "\nQXDATA;\n";
$ok = false;
if (@file_put_contents($tmp, $src, LOCK_EX) !== false && @rename($tmp, $path)) {
$ok = true;
if (function_exists('opcache_invalidate')) @opcache_invalidate($path, true);
}
if (!$ok) @unlink($tmp);
flock($lock, LOCK_UN);
fclose($lock);
return $ok;
}

/* 图形验证码 */
// 答案带 TTL
function qx_captcha_new() {
$code = str_pad((string)random_int(0, 9999), 4, '0', STR_PAD_LEFT);
$id   = bin2hex(random_bytes(16));
$ts   = time();
qx_store_mutate('captcha', function (&$d) use ($id, $code, $ts) {
if (!is_array($d)) $d = array();
$cut = $ts - QX_CAPTCHA_TTL;
foreach ($d as $k => $v) {
if (!is_array($v) || ($v['ts'] ?? 0) < $cut) unset($d[$k]);
}
$d[$id] = array('code' => $code, 'ts' => $ts);
}, array());
return array('token' => $id . '.' . hash_hmac('sha256', $id, QX_SECRET));
}

// 读答案
function qx_captcha_code_of($token) {
if (!is_string($token)) return null;
$p = explode('.', $token);
if (count($p) !== 2) return null;
$id = $p[0];
$sig = $p[1];
if (!ctype_xdigit($id) || strlen($id) !== 32) return null;
if (!hash_equals(hash_hmac('sha256', $id, QX_SECRET), $sig)) return null;
$d = qx_store_load('captcha', array());
if (!is_array($d) || !isset($d[$id]) || !is_array($d[$id])) return null;
$row = $d[$id];
if (($row['ts'] ?? 0) < time() - QX_CAPTCHA_TTL) return null;
return (string)$row['code'];
}

// 校验并消费
function qx_captcha_check($token, $answer) {
if (!is_string($token) || !is_string($answer)) return false;
$p = explode('.', $token);
if (count($p) !== 2) return false;
$id = $p[0];
if (!ctype_xdigit($id) || strlen($id) !== 32) return false;
if (!hash_equals(hash_hmac('sha256', $id, QX_SECRET), $p[1])) return false;
$a = trim($answer);
if ($a === '' || !ctype_digit($a)) return false;
$ok = false;
$done = qx_store_mutate('captcha', function (&$d) use ($id, $a, &$ok) {
if (!is_array($d) || !isset($d[$id]) || !is_array($d[$id])) return;
if (($d[$id]['ts'] ?? 0) < time() - QX_CAPTCHA_TTL) { unset($d[$id]); return; }
$ok = hash_equals((string)$d[$id]['code'], $a);
unset($d[$id]);
}, array());
return $done && $ok;
}

/* 提交限流 */
// 分桶限流
function qx_rate_ok($ip, $bucket = 'submit', $max = 0) {
$limit = $max > 0 ? $max : QX_RATE_MAX;
// 无法区分访客时放宽额度，避免一人触发、全员受限
if (qx_ip_shared()) $limit *= 20;
$allowed = true;
$ok = qx_store_mutate('rate', function (&$d) use ($ip, $bucket, $limit, &$allowed) {
if (!is_array($d)) $d = array();
$key = $bucket . '|' . qx_ip_key($ip);
$now = time();
$cut = $now - QX_RATE_WINDOW;
$list = isset($d[$key]) && is_array($d[$key]) ? $d[$key] : array();
$list = array_values(array_filter($list, function ($t) use ($cut) { return $t > $cut; }));
if (count($list) >= $limit) {
$allowed = false;
} else {
$list[] = $now;
}
$d[$key] = $list;
foreach ($d as $k => $v) {
$last = is_array($v) && $v ? (int)end($v) : 0;
if ($k !== $key && $now - $last > QX_RATE_WINDOW * 3) unset($d[$k]);
}
}, array());
return $ok ? $allowed : false;
}

/* 会话与安全 */

/* 会话 */
function qx_session_start() {
if (session_status() === PHP_SESSION_ACTIVE) return;
ini_set('session.gc_maxlifetime', 7 * 86400);
if (!headers_sent()) {
$remote = $_SERVER['REMOTE_ADDR'] ?? '';
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
|| (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' && qx_ip_trusted($remote));
session_set_cookie_params([
'lifetime' => 7 * 86400,
'path'     => '/',
'httponly' => true,
'samesite' => 'Lax',
'secure'   => $secure,
]);
session_name('qx_sess');
}
session_start();
}

/* 转义 */
function h($s) {
return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

// 安全链接，仅放行 http / https / mailto / tel 与站内相对地址
function qx_safe_url($u) {
$u = preg_replace('/[\x00-\x20]/', '', trim((string)$u));
// 浏览器把反斜杠按斜杠处理，一律拒绝
if ($u === '' || strpos($u, '\\') !== false) return '';
// 协议相对地址按 https 处理
if (strpos($u, '//') === 0) $u = 'https:' . $u;
if (preg_match('~^([a-zA-Z][a-zA-Z0-9+.\-]*):~', $u, $m)) {
if (!in_array(strtolower($m[1]), array('http', 'https', 'mailto', 'tel'), true)) return '';
}
return $u;
}

// 站内相对路径，用于跳转回退地址
function qx_safe_path($u) {
$u = trim((string)$u);
if ($u === '' || preg_match('~[\x00-\x20]~', $u)) return '';
// 反斜杠在浏览器中等同于斜杠，可绕过 // 判断
if (strpos($u, '\\') !== false) return '';
if (strpos($u, '//') === 0) return '';
$p = parse_url($u);
if (!is_array($p) || !empty($p['scheme']) || !empty($p['host'])) return '';
$path = (string)($p['path'] ?? '');
if ($path === '' || $path[0] !== '/') return '';
return $path . (empty($p['query']) ? '' : '?' . $p['query']);
}

/* 客户端 IP */
function qx_ip_in_cidr($ip, $cidr) {
if (strpos($cidr, '/') === false) return $ip === $cidr;
list($net, $mask) = explode('/', $cidr, 2);
$net = ip2long($net);
$ipL = ip2long($ip);
if ($net === false || $ipL === false) return false;
$mask = (int)$mask;
if ($mask <= 0 || $mask > 32) return false;
$bits = $mask === 32 ? 0xffffffff : ((-1 << (32 - $mask)) & 0xffffffff);
return ($ipL & $bits) === ($net & $bits);
}

// 不可公网路由的地址：内网、回环、链路本地等
function qx_ip_internal($ip) {
$ip = (string)$ip;
if (!filter_var($ip, FILTER_VALIDATE_IP)) return false;
static $ranges = array(
'10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16', '127.0.0.0/8',
'169.254.0.0/16', '100.64.0.0/10', '0.0.0.0/8',
'::1/128', 'fc00::/7', 'fe80::/10',
);
foreach ($ranges as $c) {
if (qx_ip_in_cidr($ip, $c)) return true;
}
return false;
}

// 可信代理：内网地址 + 配置里另行补充的网段
function qx_ip_trusted($ip) {
if (qx_ip_internal($ip)) return true;
foreach (QX_TRUSTED_PROXIES as $c) {
if (qx_ip_in_cidr((string)$ip, (string)$c)) return true;
}
return false;
}

function qx_ip() {
$remote = (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
if (!filter_var($remote, FILTER_VALIDATE_IP)) $remote = '0.0.0.0';
$xff = trim((string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''));
if ($xff === '' || !qx_ip_trusted($remote)) return $remote;
// 从右往左跳过可信代理，取第一个不可信地址
$parts = array_reverse(explode(',', $xff));
$fallback = '';
foreach ($parts as $p) {
$ip = trim($p);
if (!filter_var($ip, FILTER_VALIDATE_IP)) continue;
if ($fallback === '') $fallback = $ip;
if (!qx_ip_trusted($ip)) return $ip;
}
return $fallback !== '' ? $fallback : $remote;
}

// 是否存在无法区分访客的代理（如未配置回源网段的 CDN）
// 此时所有访客会被算成同一个 IP，须放宽按 IP 的限制
function qx_ip_shared() {
$remote = (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
$xff = trim((string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''));
return $xff !== '' && !qx_ip_trusted($remote);
}

// IP 转键名
function qx_ip_key($ip) {
return preg_replace('/[^0-9a-fA-F:.]/', '_', (string)$ip);
}

/* CSRF */
function qx_csrf_token() {
qx_session_start();
if (empty($_SESSION['qx_csrf'])) $_SESSION['qx_csrf'] = bin2hex(random_bytes(16));
return $_SESSION['qx_csrf'];
}
function qx_csrf_field() {
return '<input type="hidden" name="_csrf" value="' . qx_csrf_token() . '">';
}
function qx_csrf_ok($p = null) {
$p = $p ?? $_POST;
qx_session_start();
// 数组提交拦截
if (empty($p['_csrf']) || !is_string($p['_csrf'])) return false;
return isset($_SESSION['qx_csrf']) && hash_equals($_SESSION['qx_csrf'], $p['_csrf']);
}

/* 登录锁定 */
function qx_fail_meta() {
$d = qx_store_load('fail', array());
$ip = qx_ip_key(qx_ip());
$now = time();
$c = (int)($d[$ip]['c'] ?? 0);
$u = (int)($d[$ip]['u'] ?? 0);
// 无法区分访客时不锁定，否则一人试错会锁住所有人，改由验证码承担防护
if (qx_ip_shared()) return array('count' => $c, 'until' => 0, 'locked' => false, 'left' => 0);
if ($u > 0 && $now < $u) {
return array('count' => $c, 'until' => $u, 'locked' => true, 'left' => $u - $now);
}
if ($u > 0 && $now >= $u) {
return array('count' => 0, 'until' => 0, 'locked' => false, 'left' => 0);
}
return array('count' => $c, 'until' => 0, 'locked' => false, 'left' => 0);
}

function qx_fail_record() {
qx_store_mutate('fail', function (&$d) {
if (!is_array($d)) $d = array();
$ip = qx_ip_key(qx_ip());
$now = time();
$meta = $d[$ip] ?? array('c' => 0, 'u' => 0);
$c = (int)($meta['c'] ?? 0);
$u = (int)($meta['u'] ?? 0);
if ($u > 0 && $now >= $u) { $c = 0; $u = 0; }
$c++;
if ($c >= QX_FAIL_MAX) { $c = QX_FAIL_MAX; $u = $now + QX_FAIL_LOCK; }
$d[$ip] = array('c' => $c, 'u' => $u);
foreach ($d as $k => $v) {
$vu = (int)($v['u'] ?? 0);
if ($vu > 0 && $now - $vu > 86400) unset($d[$k]);
}
}, array());
}

function qx_fail_clear() {
qx_store_mutate('fail', function (&$d) {
if (is_array($d)) unset($d[qx_ip_key(qx_ip())]);
}, array());
}

/* 写回配置 */
// 按 define 替换
function qx_write_config(array $replaces) {
$p = QX_ROOT . '/config.php';
$s = @file_get_contents($p);
if ($s === false) return false;
foreach ($replaces as $name => $val) {
$needle = "define('" . $name . "', '";
$pos = strpos($s, $needle);
if ($pos === false) return false;
$valStart = $pos + strlen($needle);
$valEnd = strpos($s, "'", $valStart);
if ($valEnd === false) return false;
$esc = str_replace(array('\\', "'"), array('\\\\', "\\'"), (string)$val);
$s = substr($s, 0, $valStart) . $esc . substr($s, $valEnd);
}
$tmp = $p . '.' . getmypid() . '.tmp.php';
if (@file_put_contents($tmp, $s, LOCK_EX) === false) return false;
if (!@rename($tmp, $p)) {
@unlink($tmp);
return false;
}
// 含密钥，收紧为仅属主可读写
@chmod($p, 0600);
if (function_exists('opcache_invalidate')) @opcache_invalidate($p, true);
return true;
}

/* 图标 */
// 内联 SVG 图标
function qx_icon($name, $size = 14) {
static $p = array(
'menu' => '<line x1="4" x2="20" y1="12" y2="12" /><line x1="4" x2="20" y1="6" y2="6" /><line x1="4" x2="20" y1="18" y2="18" />',
'left' => '<path d="m12 19-7-7 7-7" /><path d="M19 12H5" />',
'up' => '<path d="m5 12 7-7 7 7" /><path d="M12 19V5" />',
'down' => '<path d="M12 5v14" /><path d="m19 12-7 7-7-7" />',
'star' => '<path d="M11.525 2.295a.53.53 0 0 1 .95 0l2.31 4.679a2.123 2.123 0 0 0 1.595 1.16l5.166.756a.53.53 0 0 1 .294.904l-3.736 3.638a2.123 2.123 0 0 0-.611 1.878l.882 5.14a.53.53 0 0 1-.771.56l-4.618-2.428a2.122 2.122 0 0 0-1.973 0L6.396 21.01a.53.53 0 0 1-.77-.56l.881-5.139a2.122 2.122 0 0 0-.611-1.879L2.16 9.795a.53.53 0 0 1 .294-.906l5.165-.755a2.122 2.122 0 0 0 1.597-1.16z" />',
'grid' => '<rect width="7" height="7" x="3" y="3" rx="1" /><rect width="7" height="7" x="14" y="3" rx="1" /><rect width="7" height="7" x="14" y="14" rx="1" /><rect width="7" height="7" x="3" y="14" rx="1" />',
'tag' => '<path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z" /><circle cx="7.5" cy="7.5" r=".5" fill="currentColor" />',
'news' => '<path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2" /><path d="M18 14h-8" /><path d="M15 18h-5" /><path d="M10 6h8v4h-8V6Z" />',
'file' => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z" /><path d="M14 2v4a2 2 0 0 0 2 2h4" /><path d="M10 9H8" /><path d="M16 13H8" /><path d="M16 17H8" />',
'inbox' => '<polyline points="22 12 16 12 14 15 10 15 8 12 2 12" /><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z" />',
'msg' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />',
'settings' => '<path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z" /><circle cx="12" cy="12" r="3" />',
'plus' => '<path d="M5 12h14" /><path d="M12 5v14" />',
'external' => '<path d="M15 3h6v6" /><path d="M10 14 21 3" /><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6" />',
'pencil' => '<path d="M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z" /><path d="m15 5 4 4" />',
'eye' => '<path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0" /><circle cx="12" cy="12" r="3" />',
'trash' => '<path d="M3 6h18" /><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6" /><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2" /><line x1="10" x2="10" y1="11" y2="17" /><line x1="14" x2="14" y1="11" y2="17" />',
'check' => '<path d="M20 6 9 17l-5-5" />',
'check-circle' => '<circle cx="12" cy="12" r="10" /><path d="m9 12 2 2 4-4" />',
'alert' => '<circle cx="12" cy="12" r="10" /><line x1="12" x2="12" y1="8" y2="12" /><line x1="12" x2="12.01" y1="16" y2="16" />',
'info' => '<circle cx="12" cy="12" r="10" /><path d="M12 16v-4" /><path d="M12 8h.01" />',
'clock' => '<circle cx="12" cy="12" r="10" /><polyline points="12 6 12 12 16 14" />',
'calendar' => '<path d="M8 2v4" /><path d="M16 2v4" /><rect width="18" height="18" x="3" y="4" rx="2" /><path d="M3 10h18" />',
'archive' => '<rect width="20" height="5" x="2" y="3" rx="1" /><path d="M4 8v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8" /><path d="M10 12h4" />',
'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" /><polyline points="16 17 21 12 16 7" /><line x1="21" x2="9" y1="12" y2="12" />',
'user' => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" /><circle cx="12" cy="7" r="4" />',
'chevron-down' => '<path d="m6 9 6 6 6-6" />',
'chevron-left' => '<path d="m15 18-6-6 6-6" />',
'chevron-right' => '<path d="m9 18 6-6-6-6" />',
'asterisk' => '<path d="M12 6v12" /><path d="M17.196 9 6.804 15" /><path d="m6.804 9 10.392 6" />',
'save' => '<path d="M15.2 3a2 2 0 0 1 1.4.6l3.8 3.8a2 2 0 0 1 .6 1.4V19a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z" /><path d="M17 21v-7a1 1 0 0 0-1-1H8a1 1 0 0 0-1 1v7" /><path d="M7 3v4a1 1 0 0 1 1 1h7" />',
'home' => '<path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8" /><path d="M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />',
'search' => '<circle cx="11" cy="11" r="8" /><path d="m21 21-4.3-4.3" />',
'image' => '<rect width="18" height="18" x="3" y="3" rx="2" ry="2" /><circle cx="9" cy="9" r="2" /><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21" />',
'link' => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71" /><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71" />',
'music' => '<path d="M9 18V5l12-2v13" /><circle cx="6" cy="18" r="3" /><circle cx="18" cy="16" r="3" />',
'video' => '<path d="m16 13 5.223 3.482a.5.5 0 0 0 .777-.416V7.87a.5.5 0 0 0-.752-.432L16 10.5" /><rect x="2" y="6" width="14" height="12" rx="2" />',
'heart' => '<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z" />',
'bookmark' => '<path d="m19 21-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16z" />',
'mail' => '<rect width="20" height="16" x="2" y="4" rx="2" /><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7" />',
'moon' => '<path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z" />',
'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" /><path d="m7 10 5 5 5-5" /><path d="M12 15V3" />',
'upload' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" /><path d="m17 8-5-5-5 5" /><path d="M12 3v12" />',
'camera' => '<path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z" /><circle cx="12" cy="13" r="3" />',
);
if (!isset($p[$name])) return '';
return '<svg class="icon" width="' . (int)$size . '" height="' . (int)$size . '" viewBox="0 0 24 24" aria-hidden="true">' . $p[$name] . '</svg>';
}
