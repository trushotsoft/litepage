<?php
defined('QX') or exit;
// 归档
include 'header.php';
$arch = qx_archives();
?>
<h2>归档</h2>
<div>
<?php foreach ($arch as $year => $months): ?>
<h3><?php echo h($year); ?></h3>
<?php foreach ($months as $month => $posts): ?>
<h3><?php echo h($year) . ' - ' . h($month); ?></h3>
<ul class="post-list">
<?php foreach ($posts as $p): ?>
<li><a href="<?php echo qx_post_url($p['slug']); ?>"><?php echo qx_render_title($p['title']); ?></a></li>
<?php endforeach; ?>
</ul>
<?php endforeach; ?>
<?php endforeach; ?>
</div>
<?php include 'footer.php'; ?>
