<?php
defined('QX') or exit;
// 前台公共头部
$isHome = ($QX['tpl'] ?? '') === 'home';
$page = $QX['page'] ?? null;
// 页面背景
$bg = is_array($page) ? qx_asset_base(trim((string)($page['bg'] ?? ''))) : '';
$pageTitle = $QX['title'] ?? '';

// 顶部导航
$navDefault = array(
array('icon' => 'home', 'url' => '/', 'label' => '首页'),
array('icon' => 'file', 'url' => '/blog/', 'label' => '博客'),
array('icon' => 'user', 'url' => '/about/', 'label' => '关于'),
);
$nav = qx_site('nav', array());
if (!is_array($nav) || count(array_filter($nav, 'is_array')) === 0) $nav = $navDefault;

// 链接补全
if (!function_exists('qx_nav_url')) {
function qx_nav_url($u) {
$u = qx_safe_url($u);
if ($u === '') return '';
if (preg_match('~^([a-z]+:)?//~i', $u) || preg_match('~^[a-z]+:~i', $u)) return $u;
return QX_BASE . '/' . ltrim($u, '/');
}
}
?>
<!DOCTYPE html>
<html lang="zh">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title><?php echo qx_doc_title($pageTitle); ?></title>
<?php
$qxDesc = !empty($QX['home']) ? trim((string)qx_site('description', '')) : '';
if ($qxDesc !== ''):
?>
<meta name="description" content="<?php echo h($qxDesc); ?>" />
<?php endif; ?>
<?php $qx_author = trim((string)qx_site('author', '')); if ($qx_author !== ''): ?>
<meta name="author" content="<?php echo h($qx_author); ?>" />
<?php endif; ?>
<?php
// 隐藏内容不列入列表，也不应收录
$cur = is_array($QX['post'] ?? null) ? $QX['post'] : $page;
if (is_array($cur) && ($cur['status'] ?? 'publish') === 'hidden'):
?>
<meta name="robots" content="noindex, nofollow" />
<?php endif; ?>
<link rel="shortcut icon" href="<?php echo h(qx_favicon()); ?>" />
<link rel="stylesheet" href="<?php echo qx_theme_css(); ?>" />
</head>
<body>
<div class="paper">
<header class="site-header">
<a class="site-name" href="<?php echo QX_BASE ?: '/'; ?>"><?php echo h(qx_site('name', '轻页')); ?></a>
<nav class="site-nav">
<?php foreach ($nav as $item):
if (!is_array($item)) continue;
$icon = trim((string)($item['icon'] ?? ''));
// 非法协议的链接在此被丢弃
$url = qx_nav_url((string)($item['url'] ?? ''));
$label = trim((string)($item['label'] ?? ''));
// 跳过空链接与空项
if ($url === '' || ($icon === '' && $label === '')) continue;
if ($icon === ''): ?>
<div class="nav-item nav-item-text"><a href="<?php echo h($url); ?>"><?php echo h($label); ?></a></div>
<?php else: ?>
<div class="nav-item">
<a href="<?php echo h($url); ?>" aria-label="<?php echo h($label); ?>"><?php echo qx_icon($icon, 18); ?></a>
<span class="tooltip"><?php echo h($label); ?></span>
</div>
<?php endif; endforeach; ?>
<div class="nav-item nav-right">
<input type="checkbox" id="search-toggle" hidden>
<form class="search-box" action="<?php echo QX_BASE ?: '/'; ?>" method="get" role="search">
<input type="text" name="s" placeholder="搜索…" />
</form>
<label for="search-toggle" aria-label="搜索"><?php echo qx_icon('search', 18); ?></label>
<span class="tooltip">搜索</span>
</div>
</nav>
</header>
<?php if ($bg !== ''): ?>
<?php if (preg_match('~\.(mp4|webm|ogv)(\?|#|$)~i', $bg)): ?>
<video class="bg-video" autoplay muted loop playsinline src="<?php echo h($bg); ?>" controlslist="nodownload" oncontextmenu="return false" draggable="false"></video>
<?php else: ?>
<img class="bg-video" src="<?php echo h($bg); ?>" alt="" oncontextmenu="return false" draggable="false">
<?php endif; ?>
<?php endif; ?>
