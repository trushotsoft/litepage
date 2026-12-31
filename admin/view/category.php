<?php
defined('QX') or exit;
// 文章分类
$cats = qx_blog_categories();
$total = count(qx_posts_all());
qx_open('category', '文章分类');
?>
<?php qx_alert(); ?>

<form method="post" action="index.php">
<?php echo qx_csrf_field(); ?>
<input type="hidden" name="action" value="category_save">
<input type="hidden" name="back" value="<?php echo qx_attr(qx_self()); ?>">

<div class="card">
<div class="card-head">
<div class="card-title">文章分类</div>
<div class="muted small"><?php echo count($cats); ?> 个分类 · <?php echo (int)$total; ?> 篇文章</div>
</div>
<div class="card-body card-body-flush">
<div class="table-wrap">
<table class="tbl tbl-fixed">
<thead>
<tr>
<th>名称</th>
<th class="col-slug">别名</th>
<th>排序</th>
<th>篇数</th>
<th class="col-actions">操作</th>
</tr>
</thead>
<tbody id="cat-rows">
<?php foreach ($cats as $c): ?>
<?php
$n = qx_count_in($c['slug']);
$rest = qx_count_in($c['slug'], true) - $n;
$delEffect = $n + $rest > 0 ? '删除后 ' . ($n + $rest) . ' 篇文章将归入「未分类」。' : '该分类将被删除。';
?>
<tr>
<td><input type="hidden" name="cat_old[]" value="<?php echo qx_attr($c['slug']); ?>"><input type="text" name="cat_name[]" class="input input-sm" value="<?php echo qx_attr($c['name']); ?>" required></td>
<td class="col-slug"><input type="text" name="cat_slug[]" class="input input-sm" value="<?php echo qx_attr($c['slug']); ?>" placeholder="留空自动生成"></td>
<td><input type="text" name="cat_order[]" class="input input-sm input-num" value="<?php echo (int)($c['order'] ?? 0); ?>"></td>
<td class="cell-sub"<?php echo $rest ? ' title="另有 ' . (int)$rest . ' 篇未公开"' : ''; ?>><?php echo (int)$n; ?> 篇</td>
<td class="col-actions">
<a class="btn btn-sm btn-icon" href="<?php echo qx_attr(qx_category_url($c['slug'])); ?>" target="_blank" rel="noopener" title="前台查看"><?php echo qx_icon('eye'); ?></a>
<button type="submit" class="btn btn-sm btn-icon btn-danger" formaction="index.php?m=category&do=del&cat=<?php echo qx_attr($c['slug']); ?>" formnovalidate title="删除分类" data-confirm="删除分类" data-confirm-text="<?php echo qx_attr($delEffect); ?>" data-confirm-ok="删除分类" ><?php echo qx_icon('trash'); ?></button>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</div>
</div>

<div class="page-actions">
<button type="button" class="btn" data-add-tr data-target="cat-rows" data-tpl="tpl-cat"><?php echo qx_icon('plus'); ?> 新建分类</button>
<button type="submit" class="btn btn-primary"><?php echo qx_icon('save'); ?> 保存分类</button>
</div>
</form>

<template id="tpl-cat">
<tr>
<td><input type="hidden" name="cat_old[]" value=""><input type="text" name="cat_name[]" class="input input-sm" value="" placeholder="如：生活"></td>
<td><input type="text" name="cat_slug[]" class="input input-sm" value="" placeholder="留空自动生成"></td>
<td><input type="text" name="cat_order[]" class="input input-sm input-num" value="9"></td>
<td class="cell-sub">0 篇</td>
<td class="col-actions"></td>
</tr>
</template>

<?php qx_close(); ?>
