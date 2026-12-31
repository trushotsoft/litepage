<?php
defined('QX') or exit;
// 文章详情
$post = $QX['post'];
$QX['title'] = $post['title'];
$prot = qx_post_protected($post);
include 'header.php';
$locked = $prot && !qx_post_unlocked($post);
?>
<h1><?php echo qx_render_title($post['title']); ?></h1>
<?php if ($locked): ?>
<?php include 'password-form.php'; ?>
<?php else: ?>
<div>
<?php echo qx_render_content(qx_post_body($post['slug'])); ?>
</div>
<div class="post-meta">
<time datetime="<?php echo date('Y-m-d', (int)$post['created']); ?>"><?php echo date('Y-m-d', (int)$post['created']); ?></time>
<?php $pcat = qx_category((string)($post['category'] ?? '')); ?>
<?php if ($pcat): ?> · <a href="<?php echo qx_category_url((string)$pcat['slug']); ?>"><?php echo h($pcat['name']); ?></a><?php endif; ?>
</div>
<?php endif; ?>
<?php include 'footer.php'; ?>
