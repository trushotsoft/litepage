<?php
defined('QX') or exit;
$tplName = qx_tpl_names();
$homeSlug = (string)qx_site('homeSlug', '');
$pg = qx_slice(qx_pages(), 20);
$rows = $pg['rows'];
qx_open('page-list', '页面管理', '共 ' . $pg['total'] . ' 个页面');
?>
<?php qx_alert(); ?>
<div class="page-actions">
<a class="btn btn-primary" href="index.php?m=page-edit&new=1"><?php echo qx_icon('plus', 16); ?> 新建页面</a>
</div>
<div class="card">
<div class="card-head">
<div class="card-title">页面列表</div>
</div>
<div class="card-body card-body-flush">
<div class="table-wrap">
<table class="tbl tbl-fixed">
<thead>
<tr>
<th>标题</th>
<th class="col-slug">别名</th>
<th>类型</th>
<th>状态</th>
<th>排序</th>
<th class="col-actions">操作</th>
</tr>
</thead>
<tbody>
<?php if (!$rows): ?>
<tr><td colspan="6" class="empty"><?php echo qx_icon('inbox', 28); ?> 还没有页面<div class="empty-action"><a class="btn btn-sm" href="index.php?m=page-edit&new=1">新建页面</a></div></td></tr>
<?php else: foreach ($rows as $p): ?>
<tr>
<td class="row-main"><a href="index.php?m=page-edit&slug=<?php echo qx_attr($p['slug']); ?>" title="<?php echo qx_attr($p['title']); ?>"><?php echo h($p['title']); ?></a></td>
<td class="cell-sub col-slug"><?php echo '/' . h($p['slug']) . '/'; ?></td>
<td><span class="badge badge-blue"><?php echo h($tplName[$p['template']] ?? $p['template']); ?></span></td>
<td><?php echo qx_status_badges($p); ?></td>
<td class="cell-sub"><?php echo (int)($p['order'] ?? 0); ?></td>
<td class="col-actions">
<div class="actions-bar">
<a class="btn btn-sm btn-icon btn-ghost" href="index.php?m=page-edit&slug=<?php echo qx_attr($p['slug']); ?>" title="编辑页面"><?php echo qx_icon('pencil'); ?></a>
<a class="btn btn-sm btn-icon" href="<?php echo qx_attr(qx_page_url($p['slug'])); ?>" target="_blank" rel="noopener" title="前台查看"><?php echo qx_icon('eye'); ?></a>
<?php if ($p['slug'] === $homeSlug): ?>
<span class="btn btn-sm btn-icon" title="首页页面不可删除" style="cursor:not-allowed;opacity:.4;"><?php echo qx_icon('trash'); ?></span>
<?php else: ?>
<form method="post" class="inline-form" data-confirm="移入回收站" data-confirm-text="该页面将移入回收站，可在回收站恢复。" data-confirm-ok="移入回收站">
<?php echo qx_csrf_field(); ?>
<input type="hidden" name="action" value="page_delete">
<input type="hidden" name="slug" value="<?php echo h($p['slug']); ?>">
<button class="btn btn-sm btn-icon btn-danger" title="移入回收站"><?php echo qx_icon('trash'); ?></button>
</form>
<?php endif; ?>
</div>
</td>
</tr>
<?php endforeach; endif; ?>
</tbody>
</table>
</div>
</div>
<?php qx_pager($pg['page'], $pg['pages'], 'm=page-list'); ?>
</div>

<?php qx_close(); ?>
