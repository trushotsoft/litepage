<?php
defined('QX') or exit;
$kind = qx_get_str('kind');
if (!in_array($kind, array('img', 'vid', 'unused'), true)) $kind = '';
$all = qx_media_files();
$refs = qx_media_refs();
$bytes = 0;
$unused = array();
foreach ($all as $rel => $one) {
$bytes += (int)$one['size'];
if (!isset($refs[strtolower($rel)])) $unused[$rel] = $one;
}
$unusedBytes = 0;
foreach ($unused as $one) $unusedBytes += (int)$one['size'];

$rows = $all;
if ($kind === 'img' || $kind === 'vid') {
$rows = array();
foreach ($all as $rel => $one) if ($one['sub'] === $kind) $rows[$rel] = $one;
} elseif ($kind === 'unused') {
$rows = $unused;
}
$pg = qx_slice($rows, 20);
$list = $pg['rows'];

$sub = '共 ' . count($all) . ' 个文件 · ' . qx_media_size($bytes);
if ($unused) $sub .= ' · 未使用 ' . count($unused) . ' 个（' . qx_media_size($unusedBytes) . '）';
$trashed = qx_media_trashed();
$tSize = 0;
foreach ($trashed as $one) $tSize += (int)$one['size'];

qx_open('media', '媒体管理', $sub);
qx_alert();
?>
<div class="page-actions">
<form method="get" class="inline-form">
<input type="hidden" name="m" value="media">
<select name="kind" class="select select-sm" onchange="this.form.submit()">
<option value="">全部文件</option>
<option value="img"<?php echo $kind === 'img' ? ' selected' : ''; ?>>仅图片</option>
<option value="vid"<?php echo $kind === 'vid' ? ' selected' : ''; ?>>仅视频</option>
<option value="unused"<?php echo $kind === 'unused' ? ' selected' : ''; ?>>未使用</option>
</select>
</form>
<?php if ($unused): ?>
<form method="post" class="inline-form" data-confirm="清理未使用文件" data-confirm-text="<?php echo count($unused); ?> 个未使用的文件将移入回收站，可随时恢复。" data-confirm-ok="清理未使用">
<?php echo qx_csrf_field(); ?>
<input type="hidden" name="action" value="media_sweep">
<button class="btn btn-danger"><?php echo qx_icon('trash', 16); ?> 清理未使用</button><span class="muted small"><?php echo count($unused); ?> 个</span>
</form>
<?php endif; ?>
</div>

<div class="card">
<div class="card-body-flush">
<div class="table-wrap">
<table class="tbl tbl-fixed media-tbl">
<thead>
<tr>
<th>文件</th>
<th>大小</th>
<th>引用</th>
<th class="col-time">时间</th>
<th class="col-act">操作</th>
</tr>
</thead>
<tbody>
<?php if (!$list): ?>
<tr><td colspan="5" class="empty"><?php echo qx_icon('image', 28); ?> 没有符合条件的文件<div class="empty-action"><a class="btn btn-sm" href="index.php?m=media">清除筛选</a></div></td></tr>
<?php else: foreach ($list as $rel => $one):
$key = strtolower($rel);
$srcAll = isset($refs[$key]) ? $refs[$key] : array();
$titles = array_values(array_diff($srcAll, array('系统', '回收站')));
$isTrash = in_array('回收站', $srcAll, true);
$isSys = in_array('系统', $srcAll, true);
$isImg = in_array($one['ext'], array('jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'bmp', 'svg', 'ico'), true);
$tip = $titles ? implode('、', array_slice($titles, 0, 4)) . (count($titles) > 4 ? ' 等 ' . count($titles) . ' 篇' : '') : '';
?>
<tr>
<td>
<div class="media-cell">
<?php if ($isImg): ?>
<img class="media-thumb" src="<?php echo h(qx_site_base() . '/' . $rel); ?>" alt="" loading="lazy">
<?php else: ?>
<span class="media-thumb media-thumb-icon"><?php echo qx_icon($one['sub'] === 'vid' ? 'video' : 'file', 18); ?></span>
<?php endif; ?>
<span class="media-meta">
<span class="media-name" title="<?php echo qx_attr($one['name']); ?>"><?php echo h($one['name']); ?></span>
<span class="media-path" title="<?php echo qx_attr($rel); ?>"><?php echo h($rel); ?></span>
</span>
</div>
</td>
<td class="cell-sub"><?php echo qx_media_size($one['size']); ?></td>
<td>
<?php if ($titles): ?>
<span class="badge badge-green" title="<?php echo qx_attr($tip); ?>"><?php echo count($titles); ?> 篇</span>
<?php elseif ($isTrash): ?>
<span class="badge badge-blue" title="正文在回收站里">回收站</span>
<?php elseif ($isSys): ?>
<span class="badge badge-blue" title="被程序、配置或样式引用">系统</span>
<?php else: ?>
<span class="badge badge-gray">未使用</span>
<?php endif; ?>
</td>
<td class="cell-sub" title="<?php echo date('Y-m-d H:i', (int)$one['time']); ?>"><?php echo date('Y-m-d', (int)$one['time']); ?></td>
<td class="col-act">
<form method="post" class="inline-form" data-confirm="移入回收站" data-confirm-text="该文件将移入回收站，可随时恢复。" data-confirm-ok="移入回收站">
<?php echo qx_csrf_field(); ?>
<input type="hidden" name="action" value="media_delete">
<input type="hidden" name="f" value="<?php echo h($rel); ?>">
<button class="btn btn-sm btn-danger"><?php echo qx_icon('trash', 14); ?> 移入回收站</button>
</form>
</td>
</tr>
<?php endforeach; endif; ?>
</tbody>
</table>
</div>
</div>
<?php qx_pager($pg['page'], $pg['pages'], 'm=media' . ($kind !== '' ? '&kind=' . $kind : '')); ?>
</div>

<div class="card">
<div class="card-head">
<div class="card-title">回收站<?php echo $trashed ? '（' . count($trashed) . ' 个 · ' . qx_media_size($tSize) . '）' : ''; ?><?php echo qx_tip('删除的文件先移入回收站，可随时恢复'); ?></div>
<?php if ($trashed): ?>
<form method="post" class="inline-form" data-confirm="清空回收站" data-confirm-text="回收站内的文件将被彻底删除，无法恢复。" data-confirm-ok="清空回收站">
<?php echo qx_csrf_field(); ?>
<input type="hidden" name="action" value="media_empty">
<button class="btn btn-sm btn-danger"><?php echo qx_icon('trash', 14); ?> 清空回收站</button>
</form>
<?php endif; ?>
</div>
<div class="card-body-flush">
<div class="table-wrap">
<table class="tbl tbl-fixed media-tbl">
<thead>
<tr>
<th>文件</th>
<th>大小</th>
<th class="col-time">删除时间</th>
<th class="col-actions">操作</th>
</tr>
</thead>
<tbody>
<?php if (!$trashed): ?>
<tr><td colspan="4" class="empty"><?php echo qx_icon('inbox', 28); ?> 还没有删除的文件</td></tr>
<?php else: foreach ($trashed as $rel => $one): ?>
<tr>
<td>
<div class="media-cell">
<span class="media-thumb media-thumb-icon"><?php echo qx_icon('file', 18); ?></span>
<span class="media-meta">
<span class="media-name" title="<?php echo qx_attr($one['name']); ?>"><?php echo h($one['name']); ?></span>
<span class="media-path"><?php echo h($rel); ?></span>
</span>
</div>
</td>
<td class="cell-sub"><?php echo qx_media_size($one['size']); ?></td>
<td class="cell-sub" title="<?php echo date('Y-m-d H:i', (int)$one['time']); ?>"><?php echo date('Y-m-d', (int)$one['time']); ?></td>
<td class="col-actions">
<div class="actions-bar">
<form method="post" class="inline-form">
<?php echo qx_csrf_field(); ?>
<input type="hidden" name="action" value="media_restore">
<input type="hidden" name="f" value="<?php echo h($rel); ?>">
<button class="btn btn-sm"><?php echo qx_icon('check', 14); ?> 恢复文件</button>
</form>
<form method="post" class="inline-form" data-confirm="彻底删除" data-confirm-text="该文件将被彻底删除，无法恢复。" data-confirm-ok="彻底删除">
<?php echo qx_csrf_field(); ?>
<input type="hidden" name="action" value="media_purge">
<input type="hidden" name="f" value="<?php echo h($rel); ?>">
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
</div>
<?php qx_close(); ?>
