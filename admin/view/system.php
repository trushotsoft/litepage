<?php
defined('QX') or exit;
qx_open('system', '系统管理');
qx_alert();

// 服务器环境
$sapiMap = array(
'apache2handler' => 'Apache 模块',
'fpm-fcgi' => 'PHP-FPM',
'cgi-fcgi' => 'CGI',
'cli-server' => 'PHP 内置服务器',
'cli' => '命令行',
'litespeed' => 'LiteSpeed',
'phpdbg' => 'phpdbg',
);
$sapiText = isset($sapiMap[PHP_SAPI]) ? $sapiMap[PHP_SAPI] : PHP_SAPI;
$serverSoft = trim((string)($_SERVER['SERVER_SOFTWARE'] ?? ''));
if ($serverSoft === '') $serverSoft = '未知';
?>
<div class="card">
<div class="card-head"><div class="card-title">修改管理密码</div></div>
<div class="card-body">
<form method="post" action="index.php">
<?php echo qx_csrf_field(); ?>
<input type="hidden" name="action" value="chpass">
<input type="hidden" name="back" value="<?php echo qx_attr(qx_self()); ?>">
<div class="form-row">
<div class="form-item">
<label>当前密码</label>
<input type="password" name="old" class="input" required autocomplete="current-password">
</div>
<div class="form-item">
<label>新密码<?php echo qx_tip('至少 8 位'); ?></label>
<input type="password" name="new1" class="input" required minlength="8" autocomplete="new-password">
</div>
<div class="form-item">
<label>确认密码</label>
<input type="password" name="new2" class="input" required minlength="8" autocomplete="new-password">
</div>
</div>
<button class="btn btn-primary" type="submit">更新密码</button>
</form>
</div>
</div>

<div class="card">
<div class="card-head"><div class="card-title">系统信息</div></div>
<div class="card-body">
<div class="info-grid">
<div class="detail-row"><div class="k">文章</div><div class="v"><?php echo count(qx_posts_all()); ?> 篇</div></div>
<div class="detail-row"><div class="k">分类</div><div class="v"><?php echo count(qx_blog_categories()); ?> 个</div></div>
<div class="detail-row"><div class="k">页面</div><div class="v"><?php echo count(qx_pages()); ?> 个</div></div>
<div class="detail-row"><div class="k">回收站</div><div class="v"><?php echo count(qx_trash_items()); ?> 条</div></div>
<div class="detail-row"><div class="k">整站大小</div><div class="v"><?php echo qx_size_text(qx_dir_size(QX_ROOT)); ?></div></div>
<div class="detail-row"><div class="k">数据文件</div><div class="v"><?php echo qx_size_text(qx_dir_size(QX_DATA)); ?></div></div>
<div class="detail-row"><div class="k">图片文件</div><div class="v"><?php echo qx_size_text(qx_dir_size(QX_ROOT . '/img')); ?></div></div>
<div class="detail-row"><div class="k">视频文件</div><div class="v"><?php echo qx_size_text(qx_dir_size(QX_ROOT . '/vid')); ?></div></div>
<div class="detail-row"><div class="k">PHP 版本</div><div class="v"><?php echo h(PHP_VERSION); ?></div></div>
<div class="detail-row"><div class="k">PHP 运行方式</div><div class="v"><?php echo h($sapiText); ?></div></div>
<div class="detail-row"><div class="k">Web 服务器</div><div class="v"><?php echo h($serverSoft); ?></div></div>
<div class="detail-row"><div class="k">内存限制</div><div class="v"><?php echo h(qx_ini_text('memory_limit')); ?></div></div>
<div class="detail-row"><div class="k">上传大小</div><div class="v">单文件 <?php echo h(qx_ini_text('upload_max_filesize')); ?> · 表单 <?php echo h(qx_ini_text('post_max_size')); ?></div></div>
<div class="detail-row"><div class="k">服务器时间</div><div class="v" title="<?php echo qx_attr(date_default_timezone_get()); ?>"><?php echo h(date('Y-m-d H:i')); ?></div></div>
</div>
</div>
</div>

<div class="sys-version">轻页 LitePage v1.0</div>
<?php qx_close(); ?>
