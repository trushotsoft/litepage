<?php
defined('QX') or exit;
// 分类文章列表
$cat = $QX['cat'];
$listPage = max(1, (int)($QX['page'] ?? 1));
$pageSize = max(1, (int)qx_site('pageSize', 10));
$all = qx_posts_cat((string)$cat['slug']);
$total = count($all);
$totalPages = max(1, (int)ceil($total / $pageSize));
$catPrefix = qx_category_url((string)$cat['slug']);
qx_pager_guard($listPage, $totalPages, $catPrefix);
$listPage = min($listPage, $totalPages);
$slice = array_slice($all, ($listPage - 1) * $pageSize, $pageSize);
$QX['title'] = '分类：' . (string)($cat['name'] ?? '');
include 'header.php';
?>
<h1><?php echo qx_render_title('分类：' . (string)($cat['name'] ?? '')); ?></h1>
<?php if ($slice): ?>
<ul class="post-list">
<?php foreach ($slice as $p): ?>
<li><a href="<?php echo qx_post_url($p['slug']); ?>"><?php echo qx_render_title($p['title']); ?></a></li>
<?php endforeach; ?>
</ul>
<?php echo qx_pager_html($listPage, $totalPages, $catPrefix); ?>
<?php else: ?>
<p class="paper-empty">该分类下暂无文章。</p>
<?php endif; ?>
<?php include 'footer.php'; ?>
