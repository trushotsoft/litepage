<?php
defined('QX') or exit;
$slug = $_GET['slug'] ?? '';
$editing = $slug !== '';
$post = $editing ? qx_post($slug) : null;
if ($editing && !$post) { qx_flash_set('error', '文章不存在'); qx_go('index.php?m=post-list'); }
qx_open('post-edit', $editing ? '编辑文章' : '新建文章');
qx_alert();
$title = $post['title'] ?? '';
$body = $post ? qx_body_edit($post['slug'], 'post') : '';
$status = $post['status'] ?? 'publish';
$cat = $post['category'] ?? '';
$pwd = $post['password'] ?? '';
$autoPwd = $post && qx_post_auto_locked($post) ? qx_post_auto_pwd($post) : '';
$created = $post['created'] ?? time();
$sticky = !empty($post['sticky']);
$pubdate = (int)($post['pubdate'] ?? 0);
$cats = qx_blog_categories();
// 文章引用的分类不在列表中时保留原值，避免保存时被静默清空
$catFound = false;
foreach ($cats as $c) {
if ($cat === $c['slug']) { $catFound = true; break; }
}
?>
<form method="post" action="index.php" data-draft="post:<?php echo $editing ? h($slug) : 'new'; ?>">
<?php echo qx_csrf_field(); ?>
<input type="hidden" name="action" value="post_save">
<input type="hidden" name="slug_orig" value="<?php echo h($slug); ?>">
<div class="page-actions">
<?php if ($editing): ?><?php echo qx_status_badges($post); ?><?php endif; ?>
<button type="submit" class="btn btn-primary"><?php echo qx_icon('save'); ?> 保存文章</button>
<a class="btn" href="?m=post-list"><?php echo qx_icon('left'); ?> 返回列表</a>
<?php if ($editing): ?>
<button type="submit" name="action" value="post_delete" class="btn btn-danger" data-confirm="移入回收站" data-confirm-text="该文章将移入回收站，可在回收站恢复。" data-confirm-ok="移入回收站"><?php echo qx_icon('trash'); ?> 移入回收站</button>
<?php endif; ?>
</div>
<div class="card">
<div class="card-body">
<div class="form-item">
<label>标题 <span class="req"><?php echo qx_icon('asterisk', 12); ?></span></label>
<input class="input" name="title" value="<?php echo h($title); ?>" required>
</div>
<div class="form-row">
<div class="form-item">
<label>别名<?php echo qx_tip($editing ? '留空时沿用原别名' : '留空时自动生成别名'); ?></label>
<input class="input" name="slug" value="<?php echo $editing ? qx_attr($slug) : ''; ?>" placeholder="如 my-first-post">
<?php if ($editing): ?><div class="form-note"><button type="button" class="link-btn" data-slug-regen>重新生成别名</button></div><?php endif; ?>
</div>
<div class="form-item">
<label>分类</label>
<select class="select" name="category">
<option value="">未分类</option>
<?php foreach ($cats as $c): ?><option value="<?php echo h($c['slug']); ?>"<?php echo $cat === $c['slug'] ? ' selected' : ''; ?>><?php echo h($c['name']); ?></option><?php endforeach; ?>
<?php if ($cat !== '' && !$catFound): ?><option value="<?php echo h($cat); ?>" selected><?php echo h($cat); ?>（已删除的分类）</option><?php endif; ?>
</select>
</div>
<div class="form-item">
<label>状态</label>
<select class="select" name="status">
<option value="publish"<?php echo $status === 'publish' ? ' selected' : ''; ?>>已发布</option>
<option value="timed"<?php echo $status === 'timed' ? ' selected' : ''; ?>>定时</option>
<option value="private"<?php echo $status === 'private' ? ' selected' : ''; ?>>私密</option>
<option value="hidden"<?php echo $status === 'hidden' ? ' selected' : ''; ?>>隐藏</option>
</select>
</div>
</div>
<div class="form-row">
<div class="form-item">
<label>发布时间</label>
<input class="input" type="datetime-local" name="created" value="<?php echo date('Y-m-d\TH:i', (int)$created); ?>">
</div>
<div class="form-item">
<label>阅读密码</label>
<input class="input" type="text" name="password" value="<?php echo h($pwd); ?>" placeholder="留空则不单独设置">
<?php if ($autoPwd !== ''): ?><div class="form-note">已自动加密，阅读密码 <code><?php echo h($autoPwd); ?></code></div><?php endif; ?>
</div>
</div>
<div class="form-row">
<div class="form-item" id="sticky-field">
<label class="toggle" title="仅已发布的文章可置顶"><input type="checkbox" name="sticky" value="1"<?php echo $sticky ? ' checked' : ''; ?><?php echo $status !== 'publish' ? ' disabled' : ''; ?>><span class="toggle-track"></span><span class="toggle-text">置顶</span></label>
</div>
<div class="form-item" id="pubdate-field"<?php echo $status === 'timed' ? '' : ' style="display:none"'; ?>>
<label>定时发布</label>
<input class="input" type="datetime-local" name="pubdate" value="<?php echo date('Y-m-d\TH:i', $pubdate ?: time() + 3600); ?>">
</div>
</div>
</div>
</div>
<div class="card">
<div class="card-head"><div class="card-title">正文<?php echo qx_tip('支持 HTML，空行分段'); ?></div></div>
<div class="card-body">
<div class="editor-tools">
<button type="button" class="btn btn-sm" id="qx-img-btn"><?php echo qx_icon('image', 14); ?> 插入图片</button>
<span class="muted small" id="qx-img-status"></span>
</div>
<textarea class="textarea" name="body" rows="22"><?php echo h($body); ?></textarea>
</div>
</div>
</form>
<?php qx_close(); ?>
