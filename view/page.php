<?php
defined('QX') or exit;
// 独立页面
$page = $QX['page'];
$QX['title'] = $page['title'] ?? '';
include 'header.php';
?>
<main>
<h1><?php echo qx_render_title($page['title'] ?? ''); ?></h1>
<div>
<?php echo qx_render_content(qx_page_body($page['slug']), false); ?>
</div>
</main>
<?php include 'footer.php'; ?>
