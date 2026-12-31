<?php
defined('QX') or exit;
// 首页
$page = $QX['page'] ?? null;
$QX['title'] = '';
include 'header.php';
?>
<main>
<?php echo qx_render_content($page ? qx_page_body($page['slug']) : '', false); ?>
</main>
<?php include 'footer.php'; ?>
