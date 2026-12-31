<?php
defined('QX') or exit;
// 文章列表
$listPage = max(1, (int)($QX['page'] ?? 1));
$pageSize = max(1, (int)qx_site('pageSize', 10));
$all = qx_posts();
$total = count($all);
$totalPages = max(1, (int)ceil($total / $pageSize));
qx_pager_guard($listPage, $totalPages, QX_BASE . '/blog/');
$listPage = min($listPage, $totalPages);
$slice = array_slice($all, ($listPage - 1) * $pageSize, $pageSize);
$keywords = $QX['keywords'] ?? '';
include 'header.php';
?>
<h1><?php echo $keywords !== '' ? '搜索结果：' . h($keywords) : '博客'; ?></h1>
<?php if ($slice): ?>
<ul class="post-list">
<?php foreach ($slice as $p): ?>
<li><a href="<?php echo qx_post_url($p['slug']); ?>"><?php echo qx_render_title($p['title']); ?></a><?php
echo !empty($p['sticky']) ? '<span class="sticky-tag">置顶</span>' : ''; ?></li>
<?php endforeach; ?>
</ul>
<?php echo qx_pager_html($listPage, $totalPages, QX_BASE . '/blog/'); ?>
<?php else: ?>
<p class="paper-empty">没有找到相关内容。</p>
<?php endif; ?>
<?php include 'footer.php'; ?>
