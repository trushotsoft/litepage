<?php
defined('QX') or exit;
// 密码表单
$post = $QX['post'] ?? null;
if (!$post) return;
$err = $QX['unlock_error'] ?? '';
?>
<div class="post-password">
<h2>这篇文章受密码保护</h2>
<?php if ($err !== ''): ?><p class="password-error"><?php echo h($err); ?></p><?php endif; ?>
<form method="post" action="">
<?php echo qx_csrf_field(); ?>
<input type="hidden" name="action" value="unlock">
<input type="hidden" name="cid" value="<?php echo (int)$post['cid']; ?>">
<input type="hidden" name="back" value="<?php echo h($_SERVER['REQUEST_URI'] ?? ''); ?>">
<div class="form-row">
<input type="password" name="pwd" placeholder="请输入阅读密码" required autofocus>
<button type="submit" class="btn">查看</button>
</div>
</form>
</div>
