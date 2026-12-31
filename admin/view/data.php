<?php
defined('QX') or exit;
qx_open('data', '数据备份');
qx_alert();
$imp = $_SESSION['qx_import'] ?? null;
$impSum = is_array($imp) ? ($imp['summary'] ?? array()) : array();
?>
<div class="card">
<div class="card-head"><div class="card-title">导出数据包<?php echo qx_tip('导出的 JSON 含站点设置、分类、文章与页面'); ?></div></div>
<div class="card-body">
<form method="post" action="index.php">
<?php echo qx_csrf_field(); ?>
<input type="hidden" name="action" value="data_export">
<button type="submit" class="btn btn-primary"><?php echo qx_icon('download'); ?> 导出数据包</button>
</form>
</div>
</div>

<div class="card">
<div class="card-head"><div class="card-title">导入数据包<?php echo qx_tip('上传后先预览；导入前自动备份，保留 10 份'); ?></div></div>
<div class="card-body">
<?php if (!is_array($imp)): ?>
<form method="post" action="index.php" enctype="multipart/form-data">
<?php echo qx_csrf_field(); ?>
<input type="hidden" name="action" value="data_import">
<div class="form-item">
<label>数据包文件<?php echo qx_tip('仅支持轻页数据包，最大 32MB'); ?></label>
<input type="file" name="pkg" accept=".json,application/json" class="input input-file" required>
</div>
<button type="submit" class="btn btn-primary"><?php echo qx_icon('upload'); ?> 上传并解析</button>
</form>
<?php else: ?>
<div class="import-meta">
<?php echo qx_icon('file', 16); ?>
<span class="import-name"><?php echo h($imp['name']); ?></span>
<span class="muted small"><?php echo number_format((int)$imp['size'] / 1024, 0); ?> KB · <?php echo date('H:i', (int)$imp['time']); ?> 解析</span>
</div>

<table class="tbl import-tbl">
<thead><tr><th>内容</th><th>数据包</th><th>预览</th></tr></thead>
<tbody>
<?php if (!empty($impSum['site'])): ?>
<tr>
<td>站点设置<?php echo !empty($impSum['plugin']) ? '（含功能模块）' : ''; ?></td>
<td><?php echo !empty($impSum['plugin']) ? '包含' : '包含（无功能模块）'; ?></td>
<td>覆盖本站设置，本站多出的配置项保留</td>
</tr>
<?php endif; ?>
<?php if (!empty($impSum['cats'])): ?>
<tr>
<td>分类</td>
<td><?php echo (int)$impSum['cats']; ?> 个</td>
<td>新增 <?php echo (int)($impSum['catNew'] ?? 0); ?> · 覆盖 <?php echo (int)($impSum['catOver'] ?? 0); ?><?php echo !empty($impSum['catBad']) ? ' · 无法识别 ' . (int)$impSum['catBad'] : ''; ?>，本站多出的分类保留</td>
</tr>
<?php endif; ?>
<?php if (!empty($impSum['posts'])): ?>
<tr>
<td>文章</td>
<td><?php echo (int)$impSum['posts']; ?> 篇</td>
<td>新增 <?php echo (int)($impSum['postNew'] ?? 0); ?> · 覆盖 <?php echo (int)($impSum['postOver'] ?? 0); ?><?php echo !empty($impSum['postBad']) ? ' · 无法识别 ' . (int)$impSum['postBad'] : ''; ?></td>
</tr>
<?php endif; ?>
<?php if (!empty($impSum['pages'])): ?>
<tr>
<td>页面</td>
<td><?php echo (int)$impSum['pages']; ?> 个</td>
<td>新增 <?php echo (int)($impSum['pageNew'] ?? 0); ?> · 覆盖 <?php echo (int)($impSum['pageOver'] ?? 0); ?><?php echo !empty($impSum['pageBad']) ? ' · 无法识别 ' . (int)$impSum['pageBad'] : ''; ?></td>
</tr>
<?php endif; ?>
</tbody>
</table>
<?php if (empty($impSum['site']) && empty($impSum['cats']) && empty($impSum['posts']) && empty($impSum['pages'])): ?>
<div class="empty-action"><p class="form-note">还没有可导入的内容</p><form method="post" action="index.php" class="inline-form"><?php echo qx_csrf_field(); ?><input type="hidden" name="action" value="data_import_cancel"><button type="submit" class="btn btn-sm">重新上传</button></form></div>
<?php endif; ?>

<form method="post" action="index.php">
<?php echo qx_csrf_field(); ?>
<input type="hidden" name="action" value="data_import_apply">
<div class="form-item">
<label>导入范围<?php echo qx_tip('数据包中不存在的内容不可勾选'); ?></label>
<div class="import-scopes">
<label class="toggle<?php echo empty($impSum['site']) ? ' toggle-off' : ''; ?>" title="<?php echo empty($impSum['site']) ? '数据包中没有站点设置' : '导入站点设置'; ?>">
<input type="checkbox" name="sc_site" value="1"<?php echo empty($impSum['site']) ? ' disabled' : ' checked'; ?>>
<span class="toggle-track"></span><span class="toggle-text">站点设置</span>
</label>
<label class="toggle<?php echo empty($impSum['cats']) ? ' toggle-off' : ''; ?>" title="<?php echo empty($impSum['cats']) ? '数据包中没有分类' : '导入分类'; ?>">
<input type="checkbox" name="sc_category" value="1"<?php echo empty($impSum['cats']) ? ' disabled' : ' checked'; ?>>
<span class="toggle-track"></span><span class="toggle-text">分类</span>
</label>
<label class="toggle<?php echo empty($impSum['posts']) ? ' toggle-off' : ''; ?>" title="<?php echo empty($impSum['posts']) ? '数据包中没有文章' : '导入文章'; ?>">
<input type="checkbox" name="sc_post" value="1"<?php echo empty($impSum['posts']) ? ' disabled' : ' checked'; ?>>
<span class="toggle-track"></span><span class="toggle-text">文章</span>
</label>
<label class="toggle<?php echo empty($impSum['pages']) ? ' toggle-off' : ''; ?>" title="<?php echo empty($impSum['pages']) ? '数据包中没有页面' : '导入页面'; ?>">
<input type="checkbox" name="sc_page" value="1"<?php echo empty($impSum['pages']) ? ' disabled' : ' checked'; ?>>
<span class="toggle-track"></span><span class="toggle-text">页面</span>
</label>
</div>
</div>
<div class="form-item">
<label>文章 / 页面冲突处理<?php echo qx_tip('别名相同时选择覆盖或替换'); ?></label>
<div class="import-modes">
<label class="toggle"><input type="radio" name="ip_mode" value="merge" checked><span class="toggle-track"></span><span class="toggle-text">合并：同别名覆盖</span></label>
<label class="toggle"><input type="radio" name="ip_mode" value="replace"><span class="toggle-track"></span><span class="toggle-text">替换：以数据包为准</span></label>
</div>
</div>
<?php if (!empty($impSum['postOverSlugs']) || !empty($impSum['pageOverSlugs'])): ?>
<div class="form-item">
<label>将被覆盖的别名</label>
<div class="import-slugs">
<?php
$overAll = array_merge((array)($impSum['postOverSlugs'] ?? array()), (array)($impSum['pageOverSlugs'] ?? array()));
foreach ($overAll as $os) echo '<code>' . h($os) . '</code> ';
$overTotal = (int)($impSum['postOver'] ?? 0) + (int)($impSum['pageOver'] ?? 0);
if ($overTotal > count($overAll)) echo '<span class="muted">… 等共 ' . $overTotal . ' 项</span>';
?>
</div>
</div>
<?php endif; ?>
<div class="import-actions">
<button type="submit" class="btn btn-primary"><?php echo qx_icon('check', 16); ?> 确认导入</button>
<button type="submit" class="btn btn-ghost" form="qx-cancel">取消导入</button>
</div>
</form>
<form id="qx-cancel" method="post" action="index.php"><?php echo qx_csrf_field(); ?><input type="hidden" name="action" value="data_import_cancel"></form>
<?php endif; ?>
</div>
</div>
<?php qx_close(); ?>
