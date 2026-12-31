<?php
defined('QX') or exit;
$cat = qx_get_str('cat');
$st = qx_get_str('st');
$cats = qx_blog_categories();
$pg = qx_slice(qx_post_filter($cat, $st), 20);
$rows = $pg['rows'];
$prot = qx_protect_conf();
$globalPwd = !empty($prot['global']) && ($prot['global_password'] ?? '') !== '';
$filtering = ($cat !== '' && $cat !== 'all') || ($st !== '' && $st !== 'all');
$stOpt = array(
'publish' => '已发布',
'timed' => '定时',
'private' => '私密',
'hidden' => '隐藏',
'locked' => '加密',
'sticky' => '置顶',
);
$stat = qx_post_stats();
$sub = '共 ' . $stat['total'] . ' 篇';
if ($filtering) {
$sub = '筛选出 ' . $pg['total'] . ' 篇 · 共 ' . $stat['total'] . ' 篇';
} else {
foreach ($stOpt as $k => $t) {
if ($k === 'publish' || empty($stat[$k])) continue;
$sub .= ' · ' . $t . ' ' . (int)$stat[$k];
}
}
$qs = 'm=post-list';
if ($cat !== '' && $cat !== 'all') $qs .= '&cat=' . urlencode($cat);
if ($st !== '' && $st !== 'all') $qs .= '&st=' . urlencode($st);
qx_open('post-list', '文章管理', $sub);
qx_alert();
?>
<?php if ($globalPwd): ?>
<div class="alert alert-info"><?php echo qx_icon('info', 16); ?><span>访问密码已开启，文章均需密码</span></div>
<?php endif; ?>
<div class="page-actions">
<a class="btn btn-primary" href="?m=post-edit"><?php echo qx_icon('plus', 16); ?> 新建文章</a>
<form method="get" class="inline-form">
<input type="hidden" name="m" value="post-list">
<select name="cat" class="select select-sm" onchange="this.form.submit()">
<option value="all">全部分类</option>
<?php foreach ($cats as $c): ?>
<option value="<?php echo h($c['slug']); ?>"<?php echo $cat === $c['slug'] ? ' selected' : ''; ?>><?php echo h($c['name']); ?></option>
<?php endforeach; ?>
</select>
<select name="st" class="select select-sm" onchange="this.form.submit()">
<option value="all">全部</option>
<?php foreach ($stOpt as $k => $t): ?>
<option value="<?php echo h($k); ?>"<?php echo $st === $k ? ' selected' : ''; ?>><?php echo h($t); ?></option>
<?php endforeach; ?>
</select>
</form>
</div>
<div class="card">
<div class="card-body-flush">
<div class="table-wrap">
<table class="tbl tbl-fixed">
<thead><tr><th>标题</th><th>分类</th><th>状态</th><th>日期</th><th class="col-actions">操作</th></tr></thead>
<tbody>
<?php if (!$rows): ?>
<tr><td colspan="5" class="empty"><?php echo qx_icon('inbox', 28); ?> <?php echo $filtering ? '没有符合条件的文章' : '还没有文章'; ?><div class="empty-action"><?php if ($filtering): ?><a class="btn btn-sm" href="?m=post-list">清除筛选</a><?php else: ?><a class="btn btn-sm" href="?m=post-edit">新建文章</a><?php endif; ?></div></td></tr>
<?php else: foreach ($rows as $p):
$cname = '';
foreach ($cats as $c) if ($c['slug'] === ($p['category'] ?? '')) { $cname = $c['name']; break; }
?>
<tr>
<td class="row-main"><a href="?m=post-edit&slug=<?php echo urlencode($p['slug']); ?>" title="<?php echo qx_attr($p['title']); ?>"><?php echo h($p['title']); ?></a></td>
<td><?php echo h($cname ?: '未分类'); ?></td>
<td><?php echo qx_status_badges($p); ?></td>
<td class="cell-sub"><?php echo date('Y-m-d', (int)($p['created'] ?? 0)); ?>
<?php
$mod = (int)($p['modified'] ?? 0);
if ($mod && date('Y-m-d', $mod) !== date('Y-m-d', (int)($p['created'] ?? 0))):
?><span class="cell-mod">修改 <?php echo date('Y-m-d', $mod); ?></span>
<?php endif; ?></td>
<td class="col-actions">
<div class="actions-bar">
<a class="btn btn-sm btn-icon btn-ghost" href="?m=post-edit&slug=<?php echo urlencode($p['slug']); ?>" title="编辑文章"><?php echo qx_icon('pencil'); ?></a>
<a class="btn btn-sm btn-icon" href="<?php echo qx_attr(qx_post_url($p['slug'])); ?>" target="_blank" rel="noopener" title="前台查看"><?php echo qx_icon('eye'); ?></a>
<form method="post" class="inline-form" data-confirm="移入回收站" data-confirm-text="该文章将移入回收站，可在回收站恢复。" data-confirm-ok="移入回收站">
<?php echo qx_csrf_field(); ?>
<input type="hidden" name="action" value="post_delete">
<input type="hidden" name="slug" value="<?php echo h($p['slug']); ?>">
<button class="btn btn-sm btn-icon btn-danger" title="移入回收站"><?php echo qx_icon('trash'); ?></button>
</form>
</div>
</td>
</tr>
<?php endforeach; endif; ?>
</tbody>
</table>
</div>
</div>
<?php qx_pager($pg['page'], $pg['pages'], $qs); ?>
</div>
<?php qx_close(); ?>
