<?php
defined('QX') or exit;
$flash = qx_flash();
$siteName = trim((string)qx_site('name', '轻页 LitePage'));
if ($siteName === '') $siteName = '轻页 LitePage';
?><!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo h($siteName); ?>管理后台</title>
<link rel="stylesheet" href="<?php echo QX_ADMIN_URL; ?>style.css">
<link rel="shortcut icon" href="<?php echo h(qx_favicon()); ?>">
</head>
<body class="login-body">
<div class="login-card">
<div class="login-brand"><img src="<?php echo h(QX_LOGO); ?>" alt="<?php echo h($siteName); ?>" onerror='this.outerHTML=<?php echo qx_js($siteName); ?>'></div>
<div class="login-title"><?php echo h($siteName); ?>管理后台</div>
<?php if (!empty($loginErr)): ?><div class="alert alert-error"><?php echo h($loginErr); ?></div><?php endif; ?>
<?php if ($flash): ?><div class="alert alert-<?php echo h($flash['t']); ?>"><?php echo h($flash['m']); ?></div><?php endif; ?>
<form method="post" autocomplete="off">
<?php echo qx_csrf_field(); ?>
<input type="hidden" name="action" value="login">
<div class="form-item">
<label>管理密码</label>
<input type="password" name="pass" class="input" required autofocus autocomplete="current-password">
</div>
<div class="form-item">
<label>验证码</label>
<div class="login-captcha">
<input type="text" name="captcha" class="input" required maxlength="4" inputmode="numeric" autocomplete="off" placeholder="4 位数字">
<input type="hidden" name="token" value="<?php echo h($cap['token']); ?>">
<img id="cap-img" src="<?php echo QX_ADMIN_URL; ?>captcha.php?t=<?php echo h(urlencode($cap['token'])); ?>&amp;w=110&amp;h=35" alt="验证码" title="刷新验证码" aria-label="刷新验证码">
</div>
</div>
<button class="btn btn-primary btn-block" type="submit">登录后台</button>
</form>
<div class="login-copy">轻页 LitePage</div>
</div>
<script>
(function () {
var img = document.getElementById('cap-img');
img.addEventListener('click', function () {
fetch('<?php echo QX_ADMIN_URL; ?>captcha.php?action=captcha', { cache: 'no-store' })
.then(function (r) { return r.json(); })
.then(function (d) {
if (!d.ok) return;
document.querySelector('input[name="token"]').value = d.token;
img.src = '<?php echo QX_ADMIN_URL; ?>captcha.php?t=' + encodeURIComponent(d.token) + '&w=110&h=35';
document.querySelector('input[name="captcha"]').focus();
});
});
})();
</script>
</body>
</html>
