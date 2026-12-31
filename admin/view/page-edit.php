<?php
defined('QX') or exit;
$isNew = isset($_GET['new']);
$tplName = qx_tpl_names();
if ($isNew) {
$p = array('slug' => '', 'title' => '', 'template' => 'page', 'status' => 'publish', 'order' => 0, 'bg' => '');
$body = '';
$headTitle = '新建页面';
$headDesc = '';
} else {
$slug = qx_get_str('slug');
$p = qx_page($slug);
if ($p === null) {
qx_open('page-list', '页面管理');
echo '<div class="alert alert-error">页面不存在</div><p><a class="btn" href="index.php?m=page-list">返回列表</a></p>';
qx_close();
return;
}
$body = qx_body_edit($slug, 'page');
$headTitle = '编辑页面';
$headDesc = '/' . $p['slug'] . '/';
}
$isHome = !$isNew && $p['slug'] === (string)qx_site('homeSlug', '');
$st = (string)($p['status'] ?? 'publish');
qx_open('page-list', $headTitle, $headDesc);
?>
<div class="page-actions page-actions-pin">
<?php if (!$isNew): ?><?php echo qx_status_badges($p); ?><?php endif; ?>
<button type="submit" form="qx-form" class="btn btn-primary"><?php echo qx_icon('save'); ?> 保存页面</button>
<a class="btn" href="index.php?m=page-list"><?php echo qx_icon('left'); ?> 返回列表</a>
<?php if (!$isNew): ?>
<a class="btn" href="<?php echo qx_attr(qx_page_url($p['slug'])); ?>" target="_blank" rel="noopener"><?php echo qx_icon('external'); ?> 前台查看</a>
<?php endif; ?>
</div>
<?php qx_alert(); ?>

<form method="post" action="index.php" id="qx-form" data-draft="page:<?php echo $isNew ? 'new' : qx_attr($p['slug']); ?>">
<?php echo qx_csrf_field(); ?>
<input type="hidden" name="action" value="page_save">
<input type="hidden" name="slug_orig" value="<?php echo qx_attr($p['slug']); ?>">
<input type="hidden" name="back" value="<?php echo qx_attr(qx_self()); ?>">

<div class="card">
<div class="card-head"><div class="card-title">页面属性</div></div>
<div class="card-body">
<div class="form-row">
<div class="form-item">
<label>标题</label>
<input type="text" name="title" class="input" value="<?php echo qx_attr($p['title']); ?>" placeholder="如：关于">
</div>
<div class="form-item">
<label>别名<?php echo qx_tip('已有页面的别名不可修改'); ?></label>
<?php if ($isNew): ?>
<input type="text" name="slug" class="input" value="" placeholder="如 about" required>
<?php else: ?>
<input type="text" class="input" value="<?php echo '/' . qx_attr($p['slug']) . '/'; ?>" readonly>
<?php endif; ?>
</div>
<div class="form-item">
<label>类型</label>
<?php if ($isNew): ?>
<select name="template" class="select">
<option value="page">普通页面</option>
<option value="home">首页模板</option>
</select>
<?php else: ?>
<input type="hidden" name="template" value="<?php echo qx_attr($p['template']); ?>">
<input type="text" class="input" value="<?php echo qx_attr($tplName[$p['template']] ?? $p['template']); ?>" readonly>
<?php endif; ?>
</div>
<div class="form-item">
<label>状态<?php echo qx_tip($isHome ? '首页页面仅支持已发布状态' : '定时与隐藏状态不会出现在列表'); ?></label>
<select name="status" class="select">
<option value="publish"<?php echo $st === 'publish' ? ' selected' : ''; ?>>已发布</option>
<option value="timed"<?php echo $st === 'timed' ? ' selected' : ''; ?><?php echo $isHome ? ' disabled' : ''; ?>>定时</option>
<option value="hidden"<?php echo $st === 'hidden' ? ' selected' : ''; ?><?php echo $isHome ? ' disabled' : ''; ?>>隐藏</option>
</select>
</div>
<div class="form-item">
<label>排序<?php echo qx_tip('数字越小越靠前'); ?></label>
<input type="text" name="order" class="input" value="<?php echo (int)($p['order'] ?? 0); ?>">
</div>
<div class="form-item" id="pubdate-field"<?php echo $st === 'timed' ? '' : ' style="display:none"'; ?>>
<label>定时发布</label>
<input type="datetime-local" name="pubdate" class="input" value="<?php echo date('Y-m-d\TH:i', (int)($p['pubdate'] ?? 0) ?: time() + 3600); ?>">
</div>
</div>
<div class="form-row">
<div class="form-item">
<label>背景视频 / 图片<?php echo qx_tip('显示在页面顶部'); ?></label>
<input type="text" name="bg" class="input" value="<?php echo qx_attr($p['bg'] ?? ''); ?>" placeholder="如 /vid/bg.mp4 或 /img/xx.jpg">
</div>
</div>
</div>
</div>

<div class="card">
<div class="card-head">
<div class="card-title">正文<?php echo qx_tip('支持 HTML，空行分段'); ?></div>
</div>
<div class="card-body">
<div class="form-item mb-0">
<div class="editor-tools">
<button type="button" class="btn btn-sm" id="qx-img-btn"><?php echo qx_icon('image', 14); ?> 插入图片</button>
<span class="muted small" id="qx-img-status"></span>
</div>
<textarea name="body" class="textarea" rows="22" spellcheck="false"><?php echo h($body); ?></textarea>
<?php if ($isHome): ?>
<div class="form-note">正文显示在背景之上</div>
<?php endif; ?>
</div>
</div>
</div>

<div class="card">
<div class="card-foot flex gap-10 flex-wrap">
<button type="submit" class="btn btn-primary"><?php echo qx_icon('save'); ?> 保存页面</button>
<a class="btn" href="index.php?m=page-list"><?php echo qx_icon('left'); ?> 返回列表</a>
</div>
</div>
</form>
<?php qx_close(); ?>
