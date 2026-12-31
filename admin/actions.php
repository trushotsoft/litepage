<?php
// 轻页 LitePage
defined('QX') or exit;

/* 公共 */

// 同步站点地图
function qx_map_sync($conf = null) {
@qx_sitemap_write($conf);
}

/* 回收站 */
// 回收站始终开启
function qx_trash_on() {
return true;
}

// 列表
function qx_trash_items() {
$items = qx_items('trash');
return is_array($items) ? $items : array();
}

// 收进回收站
function qx_trash_push($type, array $item, $body) {
$type = $type === 'page' ? 'page' : 'post';
$slug = (string)($item['slug'] ?? '');
$items = array_values(array_filter(qx_trash_items(), function ($it) use ($type, $slug) {
return !(($it['type'] ?? '') === $type && ($it['slug'] ?? '') === $slug);
}));
$items[] = array(
'type' => $type,
'slug' => $slug,
'title' => (string)($item['title'] ?? ''),
'data' => $item,
'body' => (string)$body,
'time' => time(),
);
// 超出上限丢弃最早的
if (count($items) > QX_TRASH_MAX) $items = array_slice($items, -QX_TRASH_MAX);
return qx_items_save('trash', $items);
}

// 删除正文（别名已被占用则保留），返回正文是否已不存在
function qx_trash_unlink($type, $slug) {
$slug = basename((string)$slug);
if ($slug === '') return true;
$rows = $type === 'page' ? qx_pages() : qx_posts_all();
foreach ($rows as $it) {
if (($it['slug'] ?? '') === $slug) return true;
}
$sub = $type === 'page' ? 'page' : 'post';
$file = QX_DATA . '/' . $sub . '/' . $slug . '.php';
if (!is_file($file)) return true;
return (bool)@unlink($file);
}

// 恢复
function qx_trash_restore($type, $slug) {
$type = $type === 'page' ? 'page' : 'post';
$items = qx_trash_items();
$hit = null;
$rest = array();
foreach ($items as $it) {
if (($it['type'] ?? '') === $type && ($it['slug'] ?? '') === $slug) { $hit = $it; continue; }
$rest[] = $it;
}
if ($hit === null) {
qx_flash_set('error', '回收站中未找到该内容');
qx_go('index.php?m=trash');
}
$data = is_array($hit['data'] ?? null) ? $hit['data'] : array();
$slugNew = (string)($data['slug'] ?? $slug);
// 别名冲突改用新别名
$taken = qx_slug_taken('');
if (isset($taken[$slugNew])) {
$base = $slugNew . '-restored';
$slugNew = $base;
$i = 2;
while (isset($taken[$slugNew])) { $slugNew = $base . '-' . $i; $i++; }
}
$data['slug'] = $slugNew;

if ($type === 'post') {
$all = qx_posts_all();
$cids = array();
$max = 0;
foreach ($all as $p) { $cids[(int)($p['cid'] ?? 0)] = true; $max = max($max, (int)($p['cid'] ?? 0)); }
// cid 冲突重新分配
if (isset($cids[(int)($data['cid'] ?? 0)])) $data['cid'] = $max + 1;
$all[] = $data;
$ok = qx_items_save('post', $all);
} else {
$all = qx_pages();
$all[] = $data;
$ok = qx_items_save('page', $all);
}
if (!$ok || !qx_save_body($slugNew, (string)($hit['body'] ?? ''), $type)) {
qx_flash_set('error', '恢复失败，请检查 data 目录权限');
qx_go('index.php?m=trash');
}
qx_items_save('trash', $rest);
qx_map_sync();
$msg = '已恢复「' . (string)($data['title'] ?? $slugNew) . '」';
if ($slugNew !== $slug) $msg .= '，别名改为 ' . $slugNew;
qx_flash_set('success', $msg);
qx_go('index.php?m=trash');
}

// 彻底删除
function qx_trash_purge($type, $slug) {
$type = $type === 'page' ? 'page' : 'post';
$items = qx_trash_items();
$out = array();
$hit = null;
foreach ($items as $it) {
if (($it['type'] ?? '') === $type && ($it['slug'] ?? '') === $slug) { $hit = $it; continue; }
$out[] = $it;
}
if ($hit === null) {
qx_flash_set('error', '回收站中未找到该内容');
qx_go('index.php?m=trash');
}
// 先删正文，成功才移出列表，避免留孤儿文件
if (!qx_trash_unlink($type, $slug)) {
qx_flash_set('error', '正文删除失败，已保留回收站记录');
qx_go('index.php?m=trash');
}
if (!qx_items_save('trash', $out)) {
qx_flash_set('error', '保存失败，请检查 data 目录权限');
qx_go('index.php?m=trash');
}
qx_flash_set('info', '已彻底删除「' . (string)($hit['title'] ?? $slug) . '」');
qx_go('index.php?m=trash');
}

// 逐条删正文，失败的保留在列表
function qx_trash_empty() {
$items = qx_trash_items();
$rest = array();
foreach ($items as $it) {
if (!qx_trash_unlink((string)($it['type'] ?? 'post'), (string)($it['slug'] ?? ''))) $rest[] = $it;
}
if (!qx_items_save('trash', $rest)) {
qx_flash_set('error', '保存失败，请检查 data 目录权限');
qx_go('index.php?m=trash');
}
$msg = $rest === array() ? '回收站已清空' : '已清空 ' . (count($items) - count($rest)) . ' 条，' . count($rest) . ' 条因删除失败保留';
qx_flash_set('info', $msg);
qx_go('index.php?m=trash');
}

/* 图片目录 */
function qx_img_dirs() {
$base = QX_ROOT . '/img';
$out = array();
if (!is_dir($base)) return $out;
$it = new RecursiveIteratorIterator(
new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS),
RecursiveIteratorIterator::SELF_FIRST
);
foreach ($it as $f) {
if (!$f->isDir()) continue;
$out[] = trim(str_replace('\\', '/', substr($f->getPathname(), strlen($base))), '/');
}
sort($out);
return $out;
}

/* 分类 */
// 统计引用数
// 分类下篇数，默认只数已发布，与前台一致
function qx_count_in($slug, $all = false) {
$n = 0;
foreach (qx_posts_all() as $it) {
if (($it['category'] ?? '') !== $slug) continue;
if (!$all && ($it['status'] ?? 'publish') !== 'publish') continue;
$n++;
}
return $n;
}

// 保存并同步别名
function qx_category_save() {
$names = qx_field_list('cat_name');
$slugs = qx_field_list('cat_slug');
$orders = qx_field_list('cat_order');
$olds = qx_field_list('cat_old');
$old = qx_blog_categories();
$bySlug = array();
foreach ($old as $c) $bySlug[$c['slug']] = $c;

$rows = array();
$oldSlugs = array();
$seen = array();
foreach ($names as $i => $raw) {
$name = trim((string)$raw);
if ($name === '') continue;
$slug = qx_slug($slugs[$i] ?? '');
if ($slug === '') $slug = qx_slug($name);
if ($slug === '') $slug = 'cat-' . ($i + 1);
if (isset($seen[$slug])) {
qx_flash_set('error', '别名「' . $slug . '」已被占用');
qx_go(qx_back());
}
$seen[$slug] = true;
$rows[] = array(
'name' => $name,
'slug' => $slug,
'order' => qx_int($orders[$i] ?? 0, $i),
);
$oldSlugs[] = trim((string)($olds[$i] ?? ''));
}
if (!$rows) {
qx_flash_set('error', '至少要保留一个分类');
qx_go(qx_back());
}

// 同步改别名
$renamed = array();
foreach ($rows as $ri => $r) {
$o = $oldSlugs[$ri];
if ($o !== '' && $o !== $r['slug'] && isset($bySlug[$o])) {
$renamed[$o] = $r['slug'];
}
}
if ($renamed) {
$items = qx_posts_all();
foreach ($items as $k => $it) {
if (isset($renamed[$it['category'] ?? ''])) {
$items[$k]['category'] = $renamed[$it['category']];
}
}
qx_items_save('post', $items);
}
if (!qx_data_save('category', array('items' => $rows))) {
qx_flash_set('error', '保存失败，请检查 data 目录权限');
qx_go(qx_back());
}
$msg = '文章分类已保存';
if ($renamed) $msg .= '，已同步 ' . count($renamed) . ' 个分类引用';
qx_flash_set('success', $msg);
qx_go(qx_back());
}

// 删除分类
function qx_category_delete($slug) {
$slug = (string)$slug;
$cats = qx_blog_categories();
$target = null;
$rest = array();
// 归入未分类（存空值，与编辑表单的 value="" 一致）
$fallback = '';
foreach ($cats as $c) {
if ($c['slug'] === $slug) { $target = $c; continue; }
$rest[] = $c;
}
if ($target === null) {
qx_flash_set('error', '分类不存在');
qx_go(qx_back());
}
$items = qx_posts_all();
$n = 0;
foreach ($items as $k => $it) {
if (($it['category'] ?? '') === $target['slug']) {
$items[$k]['category'] = $fallback;
$n++;
}
}
if (!qx_data_save('category', array('items' => $rest)) || !qx_items_save('post', $items)) {
qx_flash_set('error', '保存失败，请检查 data 目录权限');
qx_go(qx_back());
}
qx_flash_set('info', '已删除「' . $target['name'] . '」' . ($n ? '，' . $n . ' 篇归入「未分类」' : ''));
qx_go(qx_back());
}

/* 文章 */
// 文章写操作

function qx_post_all() {
$rows = qx_posts_all();
usort($rows, function ($a, $b) {
return (int)($b['created'] ?? 0) - (int)($a['created'] ?? 0);
});
return $rows;
}

// 按分类与状态筛选
function qx_post_filter($cat = '', $st = '') {
$rows = qx_post_all();
if ($cat !== '' && $cat !== 'all') {
$rows = array_values(array_filter($rows, function ($p) use ($cat) {
return ($p['category'] ?? '') === $cat;
}));
}
if ($st !== '' && $st !== 'all') {
$rows = array_values(array_filter($rows, function ($p) use ($st) {
if ($st === 'locked') return qx_post_locked($p);
if ($st === 'sticky') return !empty($p['sticky']);
return ($p['status'] ?? 'publish') === $st;
}));
}
return $rows;
}

function qx_post_save() {
$edit = (string)($_POST['slug_orig'] ?? '');
$all = qx_posts_all();
$title = qx_field('title');
$slug = qx_slug(qx_field('slug'));
// 留空沿用原别名
if ($slug === '' && $edit !== '') $slug = $edit;
// 仍未定则按规则生成
if ($slug === '') $slug = qx_slug_for('post', $title, $edit);
if ($slug === '') $slug = 'post-' . date('ymdHis');

// 查重（文章与页面同一命名空间）
$taken = qx_slug_taken($edit);
if (isset($taken[$slug])) {
qx_flash_set('error', '别名「' . $slug . '」已被占用');
qx_go(qx_back());
}

$oldBody = null;
foreach ($all as $p) {
if ($p['slug'] === $edit) { $oldBody = qx_post_body($p['slug']); break; }
}

$created = strtotime(str_replace('T', ' ', qx_field('created')));
if (!$created) $created = time();

$status = qx_field('status');
if (!in_array($status, array('publish', 'private', 'hidden', 'timed'), true)) $status = 'publish';

// 定时无效即发布
$pubdate = 0;
if ($status === 'timed') {
$pubdate = strtotime(str_replace('T', ' ', qx_field('pubdate')));
if (!$pubdate || $pubdate <= time()) $status = 'publish';
elseif ($pubdate) $pubdate = (int)$pubdate;
}

$post = array(
'slug' => $slug,
'title' => $title,
'category' => qx_field('category'),
'status' => $status,
'password' => qx_field('password'),
'created' => $created,
'modified' => time(),
'template' => '',
'tags' => array(),
'excerpt' => '',
'sticky' => $status === 'publish' && !empty($_POST['sticky']) ? 1 : 0,
'pubdate' => $pubdate,
);

// 保留 cid
$done = false;
foreach ($all as $k => $p) {
if ($p['slug'] === $edit) {
$post['cid'] = $p['cid'] ?? 0;
$all[$k] = $post;
$done = true;
break;
}
}
if (!$done) {
$maxCid = 0;
foreach ($all as $p) $maxCid = max($maxCid, (int)($p['cid'] ?? 0));
$post['cid'] = $maxCid + 1;
$all[] = $post;
}

// 正文
$body = isset($_POST['body']) ? (string)$_POST['body'] : $oldBody;
$renamed = $edit !== '' && $edit !== $slug;
if ($renamed && $body === null && $oldBody !== null) $body = $oldBody;
if ($body !== null && !qx_save_body($slug, $body, 'post')) {
qx_flash_set('error', '正文含有系统保留行，请在该行前加一个空格');
qx_go(qx_back());
}
if (!qx_items_save('post', $all)) {
qx_flash_set('error', '保存失败，请检查 data 目录权限');
qx_go(qx_back());
}
if ($renamed) {
$oldFile = QX_DATA . '/post/' . basename($edit) . '.php';
if (is_file($oldFile)) @unlink($oldFile);
}
qx_map_sync();

qx_flash_set('success', $done ? '文章「' . $title . '」已保存' : '文章「' . $title . '」已创建');
qx_go('index.php?m=post-edit&slug=' . urlencode($slug));
}

function qx_post_delete() {
$slug = (string)($_POST['slug'] ?? '');
$all = qx_posts_all();
$out = array();
$hit = null;
foreach ($all as $p) {
if ($p['slug'] === $slug) { $hit = $p; continue; }
$out[] = $p;
}
if ($hit === null) {
qx_flash_set('error', '文章不存在');
qx_go('index.php?m=post-list');
}
// 回收站开启则保留正文文件
$moved = qx_trash_on();
if ($moved && !qx_trash_push('post', $hit, qx_post_body($slug))) {
qx_flash_set('error', '保存失败，请检查 data 目录权限');
qx_go(qx_back());
}
if (!qx_items_save('post', $out)) {
qx_flash_set('error', '保存失败，请检查 data 目录权限');
qx_go(qx_back());
}
if (!$moved) {
$file = QX_DATA . '/post/' . basename($slug) . '.php';
if (is_file($file)) @unlink($file);
}
qx_map_sync();
qx_flash_set('info', '文章「' . $hit['title'] . '」' . ($moved ? '已移入回收站' : '已删除'));
qx_go('index.php?m=post-list');
}

/* 页面 */

// 解析页面状态
function qx_page_status() {
$status = (string)($_POST['status'] ?? 'publish');
if (!in_array($status, array('publish', 'hidden', 'timed'), true)) $status = 'publish';
if ($status !== 'timed') return array($status, 0);
$pubdate = strtotime(str_replace('T', ' ', (string)($_POST['pubdate'] ?? '')));
if (!$pubdate || $pubdate <= time()) return array('publish', 0);
return array('timed', (int)$pubdate);
}

function qx_page_save() {
$orig = (string)($_POST['slug_orig'] ?? '');
$all = qx_pages();

// 新建页面
if ($orig === '') {
$slug = qx_slug(qx_field('slug'));
$title = qx_field('title');
// 留空按规则生成
if ($slug === '') $slug = qx_slug_for('page', $title);
if ($slug === '') {
qx_flash_set('error', '别名不能为空，仅限字母、数字、短横线与下划线');
qx_go('index.php?m=page-edit&new=1');
}
// 查重（文章与页面同一命名空间）
$taken = qx_slug_taken('');
if (in_array($slug, qx_page_reserved(), true)) {
qx_flash_set('error', '别名「' . $slug . '」与站点内置路径冲突，请换一个');
qx_go('index.php?m=page-edit&new=1');
}
if (isset($taken[$slug])) {
qx_flash_set('error', '别名「' . $slug . '」已被占用');
qx_go('index.php?m=page-edit&new=1');
}
$tpl = qx_field('template');
if (!in_array($tpl, array('home', 'page'), true)) $tpl = 'page';
list($status, $pubdate) = qx_page_status();
$bg = trim((string)($_POST['bg'] ?? ''));
if ($bg !== '' && !preg_match('~^(/[a-zA-Z0-9_\-./]+|https?://\S+)$~', $bg)) $bg = '';
$p = array(
'slug' => $slug,
'title' => $title,
'template' => $tpl,
'status' => $status,
'order' => qx_int(qx_field('order'), 0),
'bg' => $bg,
'pubdate' => $pubdate,
);
$all[] = $p;
if (!qx_items_save('page', $all)) {
qx_flash_set('error', '保存失败，请检查 data 目录权限');
qx_go('index.php?m=page-edit&new=1');
}
$body = isset($_POST['body']) ? (string)$_POST['body'] : '';
if (!qx_save_body($slug, $body, 'page')) {
qx_flash_set('error', '正文含有系统保留行，请在该行前加一个空格');
qx_go('index.php?m=page-edit&new=1');
}
qx_map_sync();
qx_flash_set('success', '页面「' . $title . '」已创建');
qx_go('index.php?m=page-edit&slug=' . urlencode($slug));
}

// 编辑页面
$hit = null;
$idx = -1;
foreach ($all as $k => $p) {
if ($p['slug'] !== $orig) continue;
$hit = $p;
$idx = $k;
break;
}
if ($hit === null) {
qx_flash_set('error', '页面不存在');
qx_go('index.php?m=page-list');
}
$all[$idx]['title'] = qx_field('title', $hit['title']);
$all[$idx]['template'] = qx_field('template', $hit['template']);
list($status, $pubdate) = qx_page_status();
// 首页页面始终公开
if ($orig === (string)qx_site('homeSlug', '')) {
$status = 'publish';
$pubdate = 0;
}
$all[$idx]['status'] = $status;
$all[$idx]['pubdate'] = $pubdate;
$all[$idx]['order'] = qx_int(qx_field('order'), (int)($hit['order'] ?? 0));
// 页面背景
$bg = trim((string)($_POST['bg'] ?? $hit['bg'] ?? ''));
if ($bg !== '' && !preg_match('~^(/[a-zA-Z0-9_\-./]+|https?://\S+)$~', $bg)) $bg = (string)($hit['bg'] ?? '');
$all[$idx]['bg'] = $bg;
if (!qx_items_save('page', $all)) {
qx_flash_set('error', '保存失败，请检查 data 目录权限');
qx_go(qx_back());
}

if (isset($_POST['body']) && !qx_save_body($orig, (string)$_POST['body'], 'page')) {
qx_flash_set('error', '正文含有系统保留行，请在该行前加一个空格');
qx_go(qx_back());
}
qx_map_sync();
qx_flash_set('success', '页面「' . $all[$idx]['title'] . '」已保存');
qx_go(qx_back());
}

function qx_page_delete() {
$slug = basename((string)($_POST['slug'] ?? ''));
if ($slug === '') {
qx_flash_set('error', '参数缺失，请重新提交');
qx_go('index.php?m=page-list');
}
// 首页不可删
if ($slug === (string)qx_site('homeSlug', '')) {
qx_flash_set('error', '「' . $slug . '」是当前首页，请先更换首页页面');
qx_go('index.php?m=page-list');
}
$all = qx_pages();
$out = array();
$hit = null;
foreach ($all as $p) {
if (($p['slug'] ?? '') === $slug) { $hit = $p; continue; }
$out[] = $p;
}
if ($hit === null) {
qx_flash_set('error', '页面不存在');
qx_go('index.php?m=page-list');
}
// 回收站开启则保留正文文件
$moved = qx_trash_on();
if ($moved && !qx_trash_push('page', $hit, qx_page_body($slug))) {
qx_flash_set('error', '保存失败，请检查 data 目录权限');
qx_go('index.php?m=page-list');
}
if (!qx_items_save('page', $out)) {
qx_flash_set('error', '保存失败，请检查 data 目录权限');
qx_go('index.php?m=page-list');
}
if (!$moved) {
$file = QX_DATA . '/page/' . $slug . '.php';
if (is_file($file)) @unlink($file);
}
qx_map_sync();
qx_flash_set('info', '页面「' . ($hit['title'] ?? $slug) . '」' . ($moved ? '已移入回收站' : '已删除'));
qx_go('index.php?m=page-list');
}

/* 站点设置 */

// 解析自动别名配置
function qx_slug_conf_post(array $plugin) {
$modes = array('date', 'datetime', 'timestamp', 'pinyin', 'initial');
$slug = isset($plugin['slug']) && is_array($plugin['slug']) ? $plugin['slug'] : array();
$slug['auto'] = !empty($_POST['slug_auto']) ? 1 : 0;
$m = (string)($_POST['slug_mode'] ?? '');
if (!in_array($m, $modes, true)) $m = 'date';
// 拼音规则依赖 intl
if (($m === 'pinyin' || $m === 'initial') && !class_exists('Transliterator')) $m = 'date';
$slug['mode'] = $m;
$slug['scope'] = array(
'post' => !empty($_POST['slug_scope_post']) ? 1 : 0,
'page' => !empty($_POST['slug_scope_page']) ? 1 : 0,
);
return $slug;
}

// 解析站点地图配置
function qx_sitemap_conf_post(array $plugin) {
$c = isset($plugin['sitemap']) && is_array($plugin['sitemap']) ? $plugin['sitemap'] : array();
$c['on'] = !empty($_POST['sitemap_on']) ? 1 : 0;
$c['xml'] = !empty($_POST['sitemap_xml']) ? 1 : 0;
$c['html'] = !empty($_POST['sitemap_html']) ? 1 : 0;
// 至少保留一种格式
if ($c['on'] && !$c['xml'] && !$c['html']) $c['xml'] = 1;
return $c;
}

// 解析 robots 配置
function qx_robots_conf_post(array $plugin) {
$c = isset($plugin['robots']) && is_array($plugin['robots']) ? $plugin['robots'] : array();
$c['on'] = !empty($_POST['robots_on']) ? 1 : 0;
$c['block'] = !empty($_POST['robots_block']) ? 1 : 0;
$c['sitemap'] = !empty($_POST['robots_sitemap']) ? 1 : 0;
$c['paths'] = str_replace("\r\n", "\n", (string)($_POST['robots_paths'] ?? (string)($c['paths'] ?? '')));
return $c;
}

// 解析 CDN 兼容配置
function qx_cdn_conf_post(array $plugin) {
$c = isset($plugin['cdn']) && is_array($plugin['cdn']) ? $plugin['cdn'] : array();
$c['on'] = !empty($_POST['cdn_on']) ? 1 : 0;
$m = (string)($_POST['cdn_mode'] ?? '');
if (!in_array($m, array('smart', 'live', 'cache'), true)) $m = 'smart';
$c['mode'] = $m;
if (!isset($c['ttl'])) $c['ttl'] = 60;
return $c;
}

// 解析固定链接配置
function qx_permalink_conf_post(array $plugin) {
$c = isset($plugin['permalink']) && is_array($plugin['permalink']) ? $plugin['permalink'] : array();
$c['post'] = qx_permalink_clean(qx_field('permalink_post'));
$c['cat'] = qx_permalink_clean(qx_field('permalink_cat'));
return $c;
}

// 同步 robots.txt
function qx_robots_sync($conf = null) {
@qx_robots_write($conf);
}

function qx_site_save() {
$old = qx_site();
$tab = (string)($_POST['tab'] ?? '');
// 按页签保存，非法页签直接拒绝
if (!in_array($tab, array('base', 'appearance', 'feature'), true)) {
qx_flash_set('error', '保存参数缺失，请重新提交');
qx_go(qx_back());
}
$site = $old;
$changed = false;

// 基本信息
if ($tab === 'base') {
$site['name'] = qx_field('name', $old['name'] ?? '');
$site['description'] = qx_field('description', $old['description'] ?? '');
$site['author'] = qx_field('author', $old['author'] ?? '');
$site['siteUrl'] = rtrim(qx_safe_url(qx_field('siteUrl', $old['siteUrl'] ?? '')), '/');
$site['adminLogo'] = qx_asset_path(qx_field('adminLogo', $old['adminLogo'] ?? ''));
$site['homeSlug'] = qx_field('homeSlug', $old['homeSlug'] ?? '');
$site['pageSize'] = max(1, qx_int(qx_field('pageSize'), (int)($old['pageSize'] ?? 10)));
$changed = true;
}

// 外观
if ($tab === 'appearance') {
// 导航设置
$nav = array();
$idxs = array();
foreach ($_POST as $k => $v) {
if (preg_match('/^nav_icon_(\d+)$/', (string)$k, $m)) $idxs[] = (int)$m[1];
}
sort($idxs);
$idxs = array_slice($idxs, 0, 10);
foreach ($idxs as $i) {
$icon = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string)($_POST['nav_icon_' . $i] ?? ''));
// 仅保留安全协议的链接
$url = qx_safe_url((string)($_POST['nav_url_' . $i] ?? ''));
$label = trim((string)($_POST['nav_label_' . $i] ?? ''));
// 跳过空项
if ($url === '' || ($icon === '' && $label === '')) continue;
$nav[] = array('icon' => $icon, 'url' => $url, 'label' => $label);
}
// 主题名清洗
$site['theme'] = strtolower(preg_replace('/[^a-zA-Z0-9_\-]/', '', (string)qx_field('theme', $old['theme'] ?? 'default')));
$site['nav'] = $nav;
$site['footerCopy'] = qx_field('footerCopy', $old['footerCopy'] ?? '');
// 备案字段
$site['footerIcpNum'] = qx_field('footerIcpNum', $old['footerIcpNum'] ?? '');
$site['footerIcpUrl'] = qx_field('footerIcpUrl', $old['footerIcpUrl'] ?? '');
$site['footerPsNum'] = qx_field('footerPsNum', $old['footerPsNum'] ?? '');
$site['footerPsUrl'] = qx_field('footerPsUrl', $old['footerPsUrl'] ?? '');
unset($site['footerIcp']);
$changed = true;
}

if ($changed && !qx_data_save('site', $site)) {
qx_flash_set('error', '保存失败，请检查 data 目录权限');
qx_go(qx_back());
}
// 站点信息影响地图内容
if ($changed) qx_map_sync();

// 功能开关
if ($tab === 'feature') {
$plugin = qx_plugin();
if (!is_array($plugin)) $plugin = array();
// 排版优化
$sp = isset($plugin['space']) && is_array($plugin['space']) ? $plugin['space'] : array();
foreach (array('content', 'title', 'excerpt') as $f) {
$sp[$f] = !empty($_POST['space_' . $f]) ? 1 : 0;
}
$plugin['space'] = $sp;
// 文章密码
$prot = isset($plugin['protect']) && is_array($plugin['protect']) ? $plugin['protect'] : array();
$gp = qx_field('protect_global_password');
// 勾了全站密码却没有密码，拒绝保存
if (!empty($_POST['protect_global']) && $gp === '' && trim((string)($prot['global_password'] ?? '')) === '') {
qx_flash_set('error', '请填写访问密码，否则「所有文章均需密码」不会生效');
qx_go(qx_back());
}
$prot['global'] = !empty($_POST['protect_global']) ? 1 : 0;
if ($gp !== '') $prot['global_password'] = $gp;
// 自动加密
$ad = (int)($_POST['protect_auto_days'] ?? 0);
$ao = isset($prot['auto']) && is_array($prot['auto']) ? $prot['auto'] : array();
$prot['auto'] = array(
'on' => !empty($_POST['protect_auto']) ? 1 : 0,
'days' => in_array($ad, array(30, 180, 365, 1095), true) ? $ad : (int)($ao['days'] ?? 365),
);
if (empty($prot['secret'])) $prot['secret'] = bin2hex(random_bytes(8));
if (!isset($prot['exclude'])) $prot['exclude'] = array();
$plugin['protect'] = $prot;
// 自动别名
$plugin['slug'] = qx_slug_conf_post($plugin);
// 站点地图
$plugin['sitemap'] = qx_sitemap_conf_post($plugin);
// robots.txt
$plugin['robots'] = qx_robots_conf_post($plugin);
// 固定链接
$plugin['permalink'] = qx_permalink_conf_post($plugin);
// CDN 兼容
$plugin['cdn'] = qx_cdn_conf_post($plugin);
foreach (array('文章' => $plugin['permalink']['post'], '分类' => $plugin['permalink']['cat']) as $pl => $pv) {
if ($pv !== '' && in_array($pv, qx_permalink_reserved(), true)) {
qx_flash_set('error', $pl . '路径前缀「' . $pv . '」是系统保留路径');
qx_go(qx_back());
}
}
if ($plugin['permalink']['post'] !== '' && $plugin['permalink']['post'] === $plugin['permalink']['cat']) {
qx_flash_set('error', '分类前缀不能与文章前缀相同');
qx_go(qx_back());
}
// 回收站强制开启
$tc = isset($plugin['trash']) && is_array($plugin['trash']) ? $plugin['trash'] : array();
$tc['on'] = 1;
$plugin['trash'] = $tc;
// 合并写回，保留未在表单内的键
if (!qx_data_save('plugin', $plugin)) {
qx_flash_set('error', '保存失败，请检查 data 目录权限');
qx_go(qx_back());
}
qx_map_sync($plugin['sitemap']);
qx_robots_sync($plugin['robots']);
}

qx_flash_set('success', $tab === 'feature' ? '功能模块已保存' : '设置已保存');
qx_go(qx_back());
}

function qx_chpass() {
$old = (string)($_POST['old'] ?? '');
$n1 = (string)($_POST['new1'] ?? '');
$n2 = (string)($_POST['new2'] ?? '');
if (QX_ADMIN_HASH !== '' && !password_verify($old, QX_ADMIN_HASH)) {
qx_flash_set('error', '当前密码不正确');
} elseif (strlen($n1) < 8) {
qx_flash_set('error', '新密码至少 8 位');
} elseif ($n1 !== $n2) {
qx_flash_set('error', '两次输入的新密码不一致');
} else {
if (qx_write_config(array('QX_ADMIN_HASH' => password_hash($n1, PASSWORD_BCRYPT)))) {
qx_flash_set('success', '密码已更新');
} else {
qx_flash_set('error', '无法写回 config.php');
}
}
qx_go(qx_back());
}

/* 图片上传 */

function qx_upload_error($code) {
if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) return '文件超过服务器限制，请缩小后重试';
if ($code === UPLOAD_ERR_PARTIAL) return '文件仅上传了一部分，请重新上传';
if ($code === UPLOAD_ERR_NO_FILE) return '未收到文件，请重新选择';
if ($code === UPLOAD_ERR_NO_TMP_DIR || $code === UPLOAD_ERR_CANT_WRITE) return '服务器无法暂存文件，请联系站点管理员';
return '上传失败，请重试';
}

function qx_image_upload() {
header('Content-Type: application/json; charset=utf-8');
$fail = function ($msg) { echo json_encode(array('ok' => false, 'msg' => $msg), JSON_UNESCAPED_UNICODE); exit; };

if (empty($_FILES['file']) || !is_array($_FILES['file'])) $fail('请选择图片');
$f = $_FILES['file'];
if ((int)($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) $fail(qx_upload_error((int)$f['error']));
if ((int)$f['size'] > 10 * 1024 * 1024) $fail('图片超过 10MB');

$ext = strtolower((string)pathinfo((string)$f['name'], PATHINFO_EXTENSION));
$allow = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'bmp');
if (!in_array($ext, $allow, true)) $fail('仅支持 jpg / png / gif / webp / avif / bmp');

// 校验真实图片
if ($ext === 'avif') {
$head = (string)@file_get_contents((string)$f['tmp_name'], false, null, 0, 16);
$okImg = strlen($head) >= 12 && substr($head, 4, 4) === 'ftyp'
&& in_array(substr($head, 8, 4), array('avif', 'avis', 'mif1', 'msf1'), true);
if (!$okImg) $fail('不是有效图片');
} elseif (@getimagesize((string)$f['tmp_name']) === false) {
$fail('不是有效图片');
}

$dir = QX_ROOT . '/img';
if (!is_dir($dir) && !@mkdir($dir, 0775, true)) $fail('img 目录不可用');

// 生成文件名
$name = date('YmdHis') . '-' . bin2hex((string)random_bytes(4)) . '.' . $ext;
if (!@move_uploaded_file((string)$f['tmp_name'], $dir . '/' . $name)) $fail('保存失败，请检查 img 目录');

echo json_encode(array('ok' => true, 'url' => qx_site_base() . '/img/' . $name), JSON_UNESCAPED_SLASHES);
exit;
}

// 站点根前缀
function qx_site_base() {
$base = QX_BASE;
if (preg_match('#/admin$#', $base)) $base = substr($base, 0, -strlen('/admin'));
return $base;
}

/* 媒体库 */

// 媒体根目录
function qx_media_roots() {
return array('img', 'vid');
}

// 回收目录
function qx_media_trash_dir() {
return QX_DATA . '/.trash-media';
}

// 体积可读
function qx_media_size($n) {
$n = (int)$n;
if ($n >= 1048576) return number_format($n / 1048576, 1) . ' MB';
if ($n >= 1024) return number_format($n / 1024, 0) . ' KB';
return $n . ' B';
}

// 相对路径白名单
function qx_media_safe($rel) {
$rel = trim(str_replace('\\', '/', (string)$rel));
if ($rel === '' || strpos($rel, '..') !== false) return '';
if (substr($rel, -1) === '/') return '';
if (!preg_match('#^(?:img|vid)/[A-Za-z0-9_\-./]+$#', $rel)) return '';
return $rel;
}

// 递归列举目录
function qx_media_walk($base, $prefix) {
$out = array();
if (!is_dir($base)) return $out;
$it = new RecursiveIteratorIterator(
new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS),
RecursiveIteratorIterator::SELF_FIRST
);
foreach ($it as $f) {
if (!$f->isFile()) continue;
$sub = trim(str_replace('\\', '/', substr($f->getPathname(), strlen($base))), '/');
$rel = $prefix . '/' . $sub;
$out[$rel] = array(
'rel' => $rel,
'name' => $f->getFilename(),
'ext' => strtolower((string)$f->getExtension()),
'size' => (int)$f->getSize(),
'time' => (int)$f->getMTime(),
);
}
return $out;
}

// 全部媒体文件
function qx_media_files() {
$out = array();
foreach (qx_media_roots() as $sub) {
foreach (qx_media_walk(QX_ROOT . '/' . $sub, $sub) as $rel => $one) {
$one['sub'] = $sub;
$out[$rel] = $one;
}
}
ksort($out);
return $out;
}

// 已移入回收目录的文件
function qx_media_trashed() {
$out = array();
foreach (qx_media_roots() as $sub) {
foreach (qx_media_walk(qx_media_trash_dir() . '/' . $sub, $sub) as $rel => $one) $out[$rel] = $one;
}
ksort($out);
return $out;
}

// 引用关系：小写相对路径 => 来源名称
function qx_media_refs() {
$map = array();
$add = function ($text, $label) use (&$map) {
if (!is_string($text) || $text === '') return;
if (!preg_match_all('~(?<![\w\-])(img|vid)/([^\s"\'<>()\[\]?#]+)~i', $text, $m, PREG_SET_ORDER)) return;
foreach ($m as $one) {
$key = strtolower($one[1] . '/' . $one[2]);
if (!isset($map[$key])) $map[$key] = array();
if (!in_array($label, $map[$key], true)) $map[$key][] = $label;
}
};
foreach (qx_posts_all() as $p) {
$title = trim((string)($p['title'] ?? ''));
if ($title === '') $title = (string)($p['slug'] ?? '');
$add(qx_read_body('post', (string)($p['slug'] ?? '')), $title);
}
foreach (qx_pages() as $p) {
$title = trim((string)($p['title'] ?? ''));
if ($title === '') $title = (string)($p['slug'] ?? '');
$add(qx_read_body('page', (string)($p['slug'] ?? '')), $title);
}
// 配置与元数据里的引用（如首页背景、站点 Logo、回收站里的正文）
$sources = array(
'site.php' => '系统',
'plugin.php' => '系统',
'post.php' => '系统',
'page.php' => '系统',
'category.php' => '系统',
'trash.php' => '回收站',
);
foreach ($sources as $f => $label) {
$path = QX_DATA . '/' . $f;
if (is_file($path)) $add((string)@file_get_contents($path), $label);
}
// 程序与样式里的兜底引用，如 Logo、备案图标、主题背景
foreach (array_merge(
(array)glob(QX_ROOT . '/core.php'),
(array)glob(QX_ROOT . '/view/*.php'),
(array)glob(QX_ROOT . '/themes/*/style.css'),
(array)glob(QX_ROOT . '/admin/style.css')
) as $f) {
if (is_file($f)) $add((string)@file_get_contents($f), '系统');
}
return $map;
}

// 移入回收目录，返回原路径
function qx_media_drop($rel) {
$rel = qx_media_safe($rel);
if ($rel === '') return '';
$src = QX_ROOT . '/' . $rel;
if (!is_file($src)) return '';
$dst = qx_media_trash_dir() . '/' . $rel;
$dir = dirname($dst);
if (!is_dir($dir) && !@mkdir($dir, 0775, true)) return '';
if (is_file($dst)) $dst = $dir . '/' . date('YmdHis') . '-' . basename($rel);
return @rename($src, $dst) ? $rel : '';
}

// 从回收目录恢复
function qx_media_back($rel) {
$rel = qx_media_safe($rel);
if ($rel === '') return '';
$src = qx_media_trash_dir() . '/' . $rel;
if (!is_file($src)) return '';
$dst = QX_ROOT . '/' . $rel;
if (is_file($dst)) return '';
$dir = dirname($dst);
if (!is_dir($dir) && !@mkdir($dir, 0775, true)) return '';
return @rename($src, $dst) ? $rel : '';
}

// 彻底删除
function qx_media_purge_file($rel) {
$rel = qx_media_safe($rel);
if ($rel === '') return false;
$src = qx_media_trash_dir() . '/' . $rel;
return is_file($src) ? (bool)@unlink($src) : false;
}

// 删除所选
function qx_media_delete() {
$files = $_POST['f'] ?? array();
if (!is_array($files)) $files = array($files);
$n = 0;
foreach ($files as $rel) {
if (qx_media_drop((string)$rel) !== '') $n++;
}
qx_flash_set($n > 0 ? 'success' : 'error', $n > 0 ? '已移入回收站 ' . $n . ' 个文件' : '没有可删除的文件');
qx_go(qx_back('index.php?m=media'));
}

// 一键清理未使用的文件
function qx_media_sweep() {
$refs = qx_media_refs();
$n = 0;
$size = 0;
foreach (qx_media_files() as $rel => $one) {
if (isset($refs[strtolower($rel)])) continue;
if (qx_media_drop($rel) !== '') {
$n++;
$size += (int)$one['size'];
}
}
qx_flash_set($n > 0 ? 'success' : 'info', $n > 0
? '已移入回收站 ' . $n . ' 个文件，共 ' . qx_media_size($size)
: '没有未使用的文件');
qx_go(qx_back('index.php?m=media'));
}

// 恢复单个
function qx_media_restore() {
$ok = qx_media_back((string)($_POST['f'] ?? ''));
qx_flash_set($ok !== '' ? 'success' : 'error', $ok !== '' ? '已恢复到 ' . $ok : '恢复失败，目标位置可能已有同名文件');
qx_go(qx_back('index.php?m=media'));
}

// 彻底删除单个
function qx_media_purge() {
$ok = qx_media_purge_file((string)($_POST['f'] ?? ''));
qx_flash_set($ok ? 'success' : 'error', $ok ? '已彻底删除' : '删除失败，文件可能已被移走');
qx_go(qx_back('index.php?m=media'));
}

// 清空回收目录
function qx_media_empty() {
$n = 0;
foreach (qx_media_trashed() as $rel => $one) {
if (qx_media_purge_file($rel)) $n++;
}
foreach (qx_media_roots() as $sub) {
$dir = qx_media_trash_dir() . '/' . $sub;
if (is_dir($dir)) @rmdir($dir);
}
qx_flash_set('success', '已彻底删除 ' . $n . ' 个文件');
qx_go(qx_back('index.php?m=media'));
}

/* 数据导入导出 */

// 提取正文
function qx_read_body($sub, $slug) {
$path = QX_DATA . '/' . basename($sub) . '/' . basename($slug) . '.php';
if (!is_file($path)) return '';
$src = (string)@file_get_contents($path);
if (preg_match("~<<<'QXDATA'\r?\n(.*)\r?\nQXDATA;~s", $src, $m)) return $m[1];
return '';
}

function qx_data_export() {
$posts = qx_posts_all();
$pages = qx_pages();
$bodiesP = array();
foreach ($posts as $p) $bodiesP[$p['slug']] = qx_read_body('post', $p['slug']);
$bodiesPg = array();
foreach ($pages as $pg) $bodiesPg[$pg['slug']] = qx_read_body('page', $pg['slug']);

$payload = array(
'app' => 'LitePage',
'version' => 1,
'exported' => date('c'),
'site' => qx_site(),
'plugin' => qx_plugin(),
'category' => qx_data('category'),
'post' => array('items' => $posts, 'bodies' => $bodiesP),
'page' => array('items' => $pages, 'bodies' => $bodiesPg),
);
$json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
if ($json === false) {
qx_flash_set('error', '数据编码失败');
qx_go('index.php?m=data');
}
$name = 'litepage-export-' . date('Ymd-His') . '.json';
header('Content-Type: application/json; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $name . '"');
header('Content-Length: ' . strlen($json));
header('Cache-Control: no-store');
echo $json;
exit;
}

/* 导入 */

// 备份数据
function qx_data_backup() {
$dir = QX_DATA . '/.backup/' . date('Ymd-His');
if (!is_dir($dir) && !@mkdir($dir, 0775, true)) return false;
$files = array('site.php', 'plugin.php', 'category.php', 'post.php', 'page.php');
foreach ($files as $f) {
if (is_file(QX_DATA . '/' . $f) && !@copy(QX_DATA . '/' . $f, $dir . '/' . $f)) return false;
}
foreach (array('post', 'page') as $sub) {
if (!is_dir(QX_DATA . '/' . $sub)) continue;
if (!qx_rcopy(QX_DATA . '/' . $sub, $dir . '/' . $sub)) return false;
}
// 只留最近 10 份
$bks = glob(QX_DATA . '/.backup/*', GLOB_ONLYDIR);
if (is_array($bks) && count($bks) > 10) {
sort($bks);
foreach (array_slice($bks, 0, count($bks) - 10) as $old) qx_rrmdir($old);
}
return $dir;
}

function qx_rcopy($src, $dst) {
$src = rtrim(str_replace('\\', '/', (string)$src), '/');
$dst = rtrim(str_replace('\\', '/', (string)$dst), '/');
if (!is_dir($dst) && !@mkdir($dst, 0775, true)) return false;
$it = new RecursiveIteratorIterator(
new RecursiveDirectoryIterator($src, FilesystemIterator::SKIP_DOTS),
RecursiveIteratorIterator::SELF_FIRST
);
foreach ($it as $f) {
$rel = str_replace('\\', '/', substr(str_replace('\\', '/', $f->getPathname()), strlen($src) + 1));
if (strpos($rel, '/') === false && substr($rel, -4) !== '.php') continue; // 只带数据文件
$target = $dst . '/' . $rel;
if ($f->isDir()) {
if (!is_dir($target) && !@mkdir($target, 0775, true)) return false;
} elseif (!@copy($f->getPathname(), $target)) return false;
}
return true;
}

function qx_rrmdir($dir) {
if (!is_dir($dir)) return;
$it = new RecursiveIteratorIterator(
new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
RecursiveIteratorIterator::CHILD_FIRST
);
foreach ($it as $f) $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
@rmdir($dir);
}

// 解析并暂存
function qx_data_import() {
if (empty($_FILES['pkg']) || !is_array($_FILES['pkg'])) {
qx_flash_set('error', '请选择数据包文件');
qx_go('index.php?m=data');
}
$f = $_FILES['pkg'];
if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
qx_flash_set('error', qx_upload_error((int)$f['error']));
qx_go('index.php?m=data');
}
if ((int)$f['size'] > 32 * 1024 * 1024) {
qx_flash_set('error', '数据包超过 32MB');
qx_go('index.php?m=data');
}
$raw = (string)@file_get_contents($f['tmp_name']);
if ($raw === '') {
qx_flash_set('error', '文件内容为空或不可读');
qx_go('index.php?m=data');
}
$data = json_decode($raw, true);
if (!is_array($data) || ($data['app'] ?? '') !== 'LitePage') {
qx_flash_set('error', '不是有效的轻页数据包');
qx_go('index.php?m=data');
}
qx_import_stash($data, (string)$f['name']);
}

// 校验并暂存
function qx_import_stash(array $data, $origName) {
if ((int)($data['version'] ?? 0) < 1) {
qx_flash_set('error', '数据包版本号无效');
qx_go('index.php?m=data');
}
$summary = array(
'site' => isset($data['site']) && is_array($data['site']) && $data['site'],
'plugin' => isset($data['plugin']) && is_array($data['plugin']) && $data['plugin'],
);
$summary['cats'] = qx_import_preview_items($data['category'] ?? null, 'category', $summary);
$summary['posts'] = qx_import_preview_items($data['post'] ?? null, 'post', $summary);
$summary['pages'] = qx_import_preview_items($data['page'] ?? null, 'page', $summary);

// 写临时文件
$raw = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if ($raw === false) {
qx_flash_set('error', '数据编码失败');
qx_go('index.php?m=data');
}
$tmp = sys_get_temp_dir() . '/qx_import_' . bin2hex((string)random_bytes(6)) . '.json';
if (@file_put_contents($tmp, $raw, LOCK_EX) === false) {
qx_flash_set('error', '临时目录不可写');
qx_go('index.php?m=data');
}
$_SESSION['qx_import'] = array(
'file' => $tmp,
'name' => (string)$origName,
'size' => strlen($raw),
'time' => time(),
'summary' => $summary,
);
qx_flash_set('info', '解析成功，请核对预览');
qx_go('index.php?m=data');
}

// 预览统计
function qx_import_preview_items($section, $type, &$summary) {
if (!is_array($section)) return 0;
$list = isset($section['items']) && is_array($section['items']) ? $section['items'] : array();
$exist = array();
foreach (qx_items($type) as $it) $exist[(string)($it['slug'] ?? '')] = true;
$newN = 0; $overN = 0; $badN = 0; $overSlugs = array(); $newSlugs = array();
foreach ($list as $it) {
if (!is_array($it)) { $badN++; continue; }
$slug = qx_slug((string)($it['slug'] ?? ''));
if ($slug === '') $slug = qx_slug((string)($it['title'] ?? ''));
if ($slug === '') { $badN++; continue; }
if (isset($exist[$slug])) {
$overN++;
if (count($overSlugs) < 30) $overSlugs[] = $slug;
} else {
$newN++;
if (count($newSlugs) < 30) $newSlugs[] = $slug;
}
}
if ($type === 'category') {
$summary['catNew'] = $newN; $summary['catOver'] = $overN; $summary['catBad'] = $badN;
return count($list);
}
$key = $type === 'post' ? 'post' : 'page';
$summary[$key . 'New'] = $newN;
$summary[$key . 'Over'] = $overN;
$summary[$key . 'Bad'] = $badN;
$summary[$key . 'OverSlugs'] = $overSlugs;
$summary[$key . 'NewSlugs'] = $newSlugs;
return count($list);
}

// 取消导入
function qx_data_import_cancel() {
if (!empty($_SESSION['qx_import']['file'])) @unlink($_SESSION['qx_import']['file']);
unset($_SESSION['qx_import']);
qx_flash_set('info', '已取消本次导入');
qx_go('index.php?m=data');
}

// 执行导入
function qx_data_import_apply() {
$s = $_SESSION['qx_import'] ?? null;
if (!is_array($s) || empty($s['file']) || !is_file($s['file'])) {
qx_flash_set('error', '没有待导入的数据包');
qx_go('index.php?m=data');
}
if (time() - (int)$s['time'] > 1800) {
@unlink($s['file']);
unset($_SESSION['qx_import']);
qx_flash_set('error', '数据包已超时，请重新上传');
qx_go('index.php?m=data');
}
$data = json_decode((string)@file_get_contents($s['file']), true);
if (!is_array($data) || ($data['app'] ?? '') !== 'LitePage') {
@unlink($s['file']);
unset($_SESSION['qx_import']);
qx_flash_set('error', '数据异常，请重新上传');
qx_go('index.php?m=data');
}

$scSite = !empty($_POST['sc_site']);
$scCat = !empty($_POST['sc_category']);
$scPost = !empty($_POST['sc_post']);
$scPage = !empty($_POST['sc_page']);
$replace = ($_POST['ip_mode'] ?? 'merge') === 'replace';
if (!$scSite && !$scCat && !$scPost && !$scPage) {
qx_flash_set('error', '请至少勾选一项');
qx_go('index.php?m=data');
}

// 导入前备份
$bak = qx_data_backup();
if ($bak === false) {
qx_flash_set('error', '自动备份失败，已中止导入');
qx_go('index.php?m=data');
}

$done = array();
if ($scSite) $done[] = qx_import_site_plugin('site', $data['site'] ?? null) ? '站点设置' : null;
if ($scSite && isset($data['plugin'])) $done[] = qx_import_site_plugin('plugin', $data['plugin']) ? '功能模块' : null;
if ($scCat && isset($data['category'])) $done[] = qx_import_category($data['category']) ? '分类' : null;
if ($scPost && isset($data['post'])) $done[] = qx_import_items('post', $data['post'], $replace) ? '文章' : null;
if ($scPage && isset($data['page'])) $done[] = qx_import_items('page', $data['page'], $replace) ? '页面' : null;
$done = array_filter($done);

@unlink($s['file']);
unset($_SESSION['qx_import']);
if ($done) {
qx_flash_set('success', '导入完成：' . implode('、', $done));
} else {
qx_flash_set('error', '没有内容被导入');
}
qx_go('index.php?m=data');
}

// 设置：包优先
function qx_import_site_plugin($name, $pkg) {
if (!is_array($pkg) || !$pkg) return false;
$cur = qx_data($name);
if (!is_array($cur)) $cur = array();
foreach ($cur as $k => $v) {
if (!array_key_exists($k, $pkg)) $pkg[$k] = $v;
}
return qx_data_save($name, qx_import_clean_conf($name, $pkg));
}

// 导入配置字段清洗
function qx_import_clean_conf($name, array $conf) {
$out = $conf;
if ($name === 'site') {
foreach (array('name', 'description', 'author', 'footerCopy', 'footerIcpNum', 'footerPsNum') as $k) {
$out[$k] = is_string($out[$k] ?? null) ? trim((string)$out[$k]) : '';
}
foreach (array('siteUrl', 'footerIcpUrl', 'footerPsUrl') as $k) {
$out[$k] = rtrim(qx_safe_url(is_string($out[$k] ?? null) ? (string)$out[$k] : ''), '/');
}
$out['adminLogo'] = qx_asset_path(is_string($out['adminLogo'] ?? null) ? (string)$out['adminLogo'] : '');
$out['homeSlug'] = qx_slug((string)($out['homeSlug'] ?? ''));
$out['pageSize'] = max(1, (int)($out['pageSize'] ?? 10));
$theme = strtolower(preg_replace('~[^a-zA-Z0-9_\-]~', '', is_string($out['theme'] ?? null) ? (string)$out['theme'] : ''));
if ($theme === '' || !is_dir(QX_ROOT . '/themes/' . $theme)) $theme = (string)qx_site('theme', 'default');
$out['theme'] = $theme;
$nav = array();
$src = is_array($out['nav'] ?? null) ? $out['nav'] : array();
foreach (array_slice($src, 0, 10) as $it) {
if (!is_array($it)) continue;
$icon = preg_replace('~[^a-zA-Z0-9_\-]~', '', (string)($it['icon'] ?? ''));
$url = qx_safe_url((string)($it['url'] ?? ''));
$label = trim((string)($it['label'] ?? ''));
if ($url === '' || ($icon === '' && $label === '')) continue;
$nav[] = array('icon' => $icon, 'url' => $url, 'label' => $label);
}
$out['nav'] = $nav;
return $out;
}
if ($name === 'plugin') {
$cur = qx_plugin(null, array());
if (!is_array($cur)) $cur = array();
foreach (array('space', 'protect', 'robots', 'permalink', 'slug', 'sitemap', 'trash') as $k) {
if (!isset($conf[$k]) || !is_array($conf[$k])) continue;
$base = is_array($cur[$k] ?? null) ? $cur[$k] : array();
$out[$k] = array_merge($base, $conf[$k]);
}
}
if (isset($out['permalink']) && is_array($out['permalink'])) {
$cur = qx_plugin('permalink', array());
$pre = array();
foreach (array('post', 'cat') as $k) {
$raw = (string)($out['permalink'][$k] ?? '');
$pre[$k] = qx_permalink_clean($raw);
if ($pre[$k] === '' && $raw !== '') $pre[$k] = qx_permalink_clean((string)($cur[$k] ?? ''));
}
$out['permalink'] = $pre;
}
if (isset($out['protect']) && is_array($out['protect'])) {
$p = $out['protect'];
$ex = array();
foreach (is_array($p['exclude'] ?? null) ? $p['exclude'] : array() as $v) {
if (is_string($v) && $v !== '') $ex[] = $v;
}
$p['global'] = empty($p['global']) ? 0 : 1;
$p['global_password'] = is_string($p['global_password'] ?? null) ? (string)$p['global_password'] : '';
$p['exclude'] = $ex;
$secret = is_string($p['secret'] ?? null) ? (string)$p['secret'] : '';
if (strlen($secret) < 24) {
$cur = qx_plugin('protect', array());
$secret = is_string($cur['secret'] ?? null) ? (string)$cur['secret'] : '';
}
$p['secret'] = $secret;
$out['protect'] = $p;
}
return $out;
}

// 分类合并
function qx_import_category($section) {
if (!is_array($section)) return false;
$list = isset($section['items']) && is_array($section['items']) ? $section['items'] : array();
if (!$list) return false;
$bySlug = array();
foreach (qx_items('category') as $c) $bySlug[(string)($c['slug'] ?? '')] = $c;
$used = array();
foreach ($list as $c) {
if (!is_array($c)) continue;
$slug = qx_slug((string)($c['slug'] ?? ''));
if ($slug === '') $slug = qx_slug((string)($c['name'] ?? ''));
if ($slug === '' || isset($used[$slug])) continue;
$used[$slug] = true;
$row = $c;
$row['slug'] = $slug;
$row['name'] = (string)($c['name'] ?? $slug);
$bySlug[$slug] = $row;
}
return qx_items_save('category', array_values($bySlug));
}

// 文章 / 页面
function qx_import_items($type, $section, $replace) {
if (!is_array($section)) return false;
$list = isset($section['items']) && is_array($section['items']) ? $section['items'] : array();
$bodies = isset($section['bodies']) && is_array($section['bodies']) ? $section['bodies'] : array();
if (!$list && !$bodies) return false;

$norm = qx_import_normalize($list, $type);
$items = qx_import_assign_cid($norm['items'], $type);

if ($replace) {
// 替换模式
$keepSlugs = array();
foreach ($items as $it) $keepSlugs[$it['slug']] = true;
$removed = 0;
foreach (qx_items($type) as $old) {
$slug = (string)($old['slug'] ?? '');
if ($slug === '' || isset($keepSlugs[$slug])) continue;
$f = QX_DATA . '/' . $type . '/' . $slug . '.php';
if (is_file($f) && @unlink($f)) $removed++;
}
if (!qx_items_save($type, $items)) return false;
} else {
// 合并模式
$bySlug = array();
foreach (qx_items($type) as $it) $bySlug[(string)($it['slug'] ?? '')] = $it;
foreach ($items as $it) $bySlug[$it['slug']] = $it;
if (!qx_items_save($type, array_values($bySlug))) return false;
}

// 写正文
$written = 0;
foreach ($items as $it) {
$slug = $it['slug'];
$body = null;
if (array_key_exists($slug, $bodies)) $body = (string)$bodies[$slug];
else {
foreach ($bodies as $bs => $b) {
if (qx_slug((string)$bs) === $slug) { $body = (string)$b; break; }
}
}
if ($body === null) continue;
// 定界符冲突
if (preg_match('/^\s*QXDATA;/m', $body)) continue;
if (!qx_save_body($slug, $body, $type)) continue;
$written++;
}
return true;
}

// 条目规范化
function qx_import_normalize(array $list, $type) {
$items = array();
$used = array();
$i = 0;
foreach ($list as $it) {
$i++;
if (!is_array($it)) continue;
$slug = qx_slug((string)($it['slug'] ?? ''));
if ($slug === '') $slug = qx_slug((string)($it['title'] ?? ''));
if ($slug === '') $slug = $type . '-' . $i;
$n = 2; $base = $slug;
while (isset($used[$slug])) $slug = $base . '-' . ($n++);
$used[$slug] = true;
$row = $it;
$row['slug'] = $slug;
$row['title'] = (string)($it['title'] ?? '');
if ($row['title'] === '') $row['title'] = '无标题';
$allow = $type === 'page' ? array('publish', 'timed', 'hidden') : array('publish', 'timed', 'hidden', 'private');
$status = (string)($it['status'] ?? '');
$row['status'] = in_array($status, $allow, true) ? $status : 'publish';
if (isset($it['created'])) $row['created'] = (int)$it['created'];
$items[] = $row;
}
return array('items' => $items);
}

// 编号：沿用包内编号，缺失或与他人冲突时顺延到最大编号之后
function qx_import_assign_cid(array $items, $type) {
$incoming = array();
foreach ($items as $it) $incoming[(string)$it['slug']] = true;
$used = array();
$max = 0;
foreach (qx_items($type) as $old) {
$cid = (int)($old['cid'] ?? 0);
if ($cid > $max) $max = $cid;
// 同别名的旧条目会被覆盖，编号可让出
if ($cid > 0 && !isset($incoming[(string)($old['slug'] ?? '')])) $used[$cid] = true;
}
$out = array();
foreach ($items as $it) {
$cid = (int)($it['cid'] ?? 0);
if ($cid > 0 && !isset($used[$cid]) && $cid > $max) $max = $cid;
if ($cid <= 0 || isset($used[$cid])) $cid = ++$max;
$used[$cid] = true;
$it['cid'] = $cid;
$out[] = $it;
}
return $out;
}
