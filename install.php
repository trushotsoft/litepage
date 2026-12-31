<?php
// 轻页 LitePage 安装向导
// 首次使用：设置管理密码，自动生成密钥并初始化数据文件
// 安装完成后请删除本文件
define('QX', 1);
require __DIR__ . '/core.php';

$installed = (QX_ADMIN_HASH !== '');
$err = '';
$done = false;

if (!$installed && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
$p1 = (string)($_POST['pwd'] ?? '');
$p2 = (string)($_POST['pwd2'] ?? '');
if (strlen($p1) < 8) {
$err = '密码至少 8 位';
} elseif ($p1 !== $p2) {
$err = '两次输入的密码不一致';
} else {
$ok = qx_write_config(array(
'QX_SECRET' => bin2hex(random_bytes(32)),
'QX_ADMIN_HASH' => password_hash($p1, PASSWORD_DEFAULT),
));
if (!$ok) {
$err = 'config.php 写入失败，请检查该文件是否有写入权限';
} else {
if (!is_dir(QX_DATA)) @mkdir(QX_DATA, 0755, true);
foreach (array('post', 'page', 'store') as $sub) {
if (!is_dir(QX_DATA . '/' . $sub)) @mkdir(QX_DATA . '/' . $sub, 0755, true);
}
qx_data_save('site', array(
'name' => '我的博客',
'description' => '',
'author' => '',
'siteUrl' => '',
'homeSlug' => '',
'pageSize' => 10,
'theme' => 'default',
'nav' => array(
array('icon' => 'home', 'url' => '/', 'label' => '首页'),
array('icon' => 'file', 'url' => '/blog/', 'label' => '博客'),
),
'footerCopy' => '',
));
qx_data_save('plugin', array());
qx_data_save('category', array('items' => array()));
qx_data_save('post', array('items' => array()));
qx_data_save('page', array('items' => array()));
$done = true;
}
}
}
?><!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>安装 - 轻页 LitePage</title>
<style>
body{margin:0;padding:40px 20px;background:#f5f5f5;color:#303030;font-size:14px;
font-family:-apple-system,"PingFang SC","Microsoft YaHei",sans-serif;line-height:1.8;}
.box{max-width:420px;margin:60px auto;padding:40px;background:#fff;border-radius:8px;
box-sizing:border-box;}
h1{margin:0 0 30px;font-size:16px;font-weight:bold;}
p{margin:0 0 20px;}
label{display:block;margin-bottom:8px;font-weight:bold;}
input{display:block;width:100%;margin-bottom:20px;padding:10px;border:1px solid #ddd;
border-radius:4px;font-size:14px;font-family:inherit;box-sizing:border-box;}
input:focus{border-color:#03a9f4;outline:none;}
button{display:block;width:100%;padding:10px;border:none;border-radius:4px;background:#03a9f4;
color:#fff;font-size:14px;font-family:inherit;cursor:pointer;}
button:hover{background:#0288d1;}
.err{margin-bottom:20px;padding:10px 15px;border:1px solid #f5c2c2;border-radius:4px;
background:#fdf0f0;color:#c00;}
.ok{margin-bottom:20px;padding:10px 15px;border:1px solid #bfe3bf;border-radius:4px;
background:#f0f9f0;color:#3a7a3a;}
.tip{color:#999;font-size:12px;}
a{color:#03a9f4;text-decoration:none;}
code{background:#f2f2f2;padding:2px 5px;border-radius:3px;font-size:13px;}
</style>
</head>
<body>
<div class="box">
<?php if ($installed): ?>
<h1>轻页 LitePage</h1>
<div class="ok">本系统已安装完成。</div>
<p>出于安全考虑，请删除服务器上的 <code>install.php</code> 文件。</p>
<p class="tip"><a href="<?php echo h((QX_BASE === '' ? '' : QX_BASE) . '/'); ?>">前往首页</a> ·
<a href="<?php echo h((QX_BASE === '' ? '' : QX_BASE) . '/admin/'); ?>">管理后台</a></p>
<?php elseif ($done): ?>
<h1>安装完成</h1>
<div class="ok">管理密码已设置，数据已初始化。</div>
<p>请立即删除服务器上的 <code>install.php</code> 文件，然后进入后台开始使用。</p>
<p class="tip"><a href="<?php echo h((QX_BASE === '' ? '' : QX_BASE) . '/admin/'); ?>">进入管理后台</a> ·
<a href="<?php echo h((QX_BASE === '' ? '' : QX_BASE) . '/'); ?>">查看首页</a></p>
<?php else: ?>
<h1>安装轻页 LitePage</h1>
<p>设置管理密码后将自动完成初始化。</p>
<?php if ($err !== ''): ?><div class="err"><?php echo h($err); ?></div><?php endif; ?>
<form method="post" action="">
<label>管理密码</label>
<input type="password" name="pwd" required minlength="8" autocomplete="new-password" placeholder="至少 8 位">
<label>确认密码</label>
<input type="password" name="pwd2" required minlength="8" autocomplete="new-password" placeholder="再次输入">
<button type="submit">开始安装</button>
</form>
<?php endif; ?>
</div>
</body>
</html>
