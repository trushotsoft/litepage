<?php
defined('QX') or exit;
// 搜索结果
$keywords = $QX['keywords'] ?? '';
$QX['title'] = '搜索';
include 'header.php';
$hits = qx_search_posts($keywords);
?>
<h1>搜索结果：<?php echo h($keywords); ?></h1>
<?php if ($hits): ?>
<ul class="post-list">
<?php foreach ($hits as $p): ?>
<li><a href="<?php echo qx_post_url($p['slug']); ?>"><?php echo qx_render_title($p['title']); ?></a><?php
echo !empty($p['sticky']) ? '<span class="sticky-tag">置顶</span>' : ''; ?></li>
<?php endforeach; ?>
</ul>
<?php else: ?>
<p>没有找到与“<?php echo h($keywords); ?>”相关的内容。</p>
<?php endif; ?>
<?php include 'footer.php'; ?>
