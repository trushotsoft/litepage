<?php
defined('QX') or exit;
$type = qx_get_str('type');
if (!in_array($type, array('post', 'page'), true)) $type = '';
$all = qx_trash_items();
$total = count($all);
if ($type !== '') {
$all = array_values(array_filter($all, function ($it) use ($type) {
return ($it['type'] ?? '') === $type;
}));
}
// 最近删除在前
$all = array_reverse($all);
$pg = qx_slice($all, 20);
$rows = $pg['rows'];
qx_open('trash', '回收站', $total ? '共 ' . $total . ' 条' : '');
qx_alert();
?>
<div class="page-actions">
<form method="get" class="inline-form">
<input type="hidden" name="m" value="trash">
<select name="type" class="select select-sm" onchange="this.form.submit()">
<option value="">全部类型</option>
<option value="post"<?php echo $type === 'post' ? ' selected' : ''; ?>>文章</option>
<option value="page"<?php echo $type === 'page' ? ' selected' : ''; ?>>页面</option>
</select>
</form>
<?php if ($total): ?>
<form method="post" class="inline-form" data-confirm="清空回收站" data-confirm-text="回收站内的内容将被彻底删除，无法恢复。" data-confirm-ok="清空回收站">
<?php echo qx_csrf_field(); ?>
<input type="hidden" name="action" value="trash_empty">
<button class="btn btn-danger"><?php echo qx_icon('trash', 16); ?> 清空回收站</button>
</form>
<?php endif; ?>
</div>
<div class="card">
<div class="card-body-flush">
<div class="table-wrap">
<table class="tbl tbl-fixed">
<thead>
<tr>
<th>标题</th>
<th>类型</th>
<th class="col-slug">别名</th>
<th>状态</th>
<th>删除时间</th>
<th class="col-actions">操作</th>
</tr>
</thead>
<tbody>
<?php if (!$rows): ?>
<tr><td colspan="6" class="empty"><?php echo qx_icon('inbox', 28); ?> 还没有删除的内容</td></tr>
<?php else: foreach ($rows as $it):
$t = ($it['type'] ?? '') === 'page' ? 'page' : 'post';
$d = is_array($it['data'] ?? null) ? $it['data'] : array();
?>
<tr>
<td class="row-main" title="<?php echo qx_attr((string)($it['title'] ?? '')); ?>"><?php echo h((string)($it['title'] ?? '')); ?></td>
<td><span class="badge <?php echo $t === 'page' ? 'badge-blue' : 'badge-gray'; ?>"><?php echo $t === 'page' ? '页面' : '文章'; ?></span></td>
<td class="cell-sub col-slug" title="<?php echo h((string)($it['slug'] ?? '')); ?>"><?php echo h((string)($it['slug'] ?? '')); ?></td>
<td><?php echo qx_status_badges($d); ?></td>
<td class="cell-sub" title="<?php echo date('Y-m-d H:i', (int)($it['time'] ?? 0)); ?>"><?php echo date('Y-m-d', (int)($it['time'] ?? 0)); ?></td>
<td class="col-actions">
<div class="actions-bar">
<form method="post" class="inline-form">
<?php echo qx_csrf_field(); ?>
<input type="hidden" name="action" value="trash_restore">
<input type="hidden" name="type" value="<?php echo h($t); ?>">
<input type="hidden" name="slug" value="<?php echo h((string)($it['slug'] ?? '')); ?>">
<button class="btn btn-sm"><?php echo qx_icon('check', 14); ?> 恢复内容</button>
</form>
<form method="post" class="inline-form" data-confirm="彻底删除" data-confirm-text="该内容将被彻底删除，无法恢复。" data-confirm-ok="彻底删除">
<?php echo qx_csrf_field(); ?>
<input type="hidden" name="action" value="trash_purge">
<input type="hidden" name="type" value="<?php echo h($t); ?>">
<input type="hidden" name="slug" value="<?php echo h((string)($it['slug'] ?? '')); ?>">
<button class="btn btn-sm btn-danger"><?php echo qx_icon('trash', 14); ?> 彻底删除</button>
</form>
</div>
</td>
</tr>
<?php endforeach; endif; ?>
</tbody>
</table>
</div>
</div>
<?php qx_pager($pg['page'], $pg['pages'], 'm=trash' . ($type !== '' ? '&type=' . $type : '')); ?>
</div>
<?php qx_close(); ?>
