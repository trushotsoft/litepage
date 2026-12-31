<?php
defined('QX') or exit;

// 全站配置
// 上线前换随机值

// 验证码签名密钥
// 留空即可，安装时会自动生成随机值
define('QX_SECRET', '');

// 管理密码
// 留空即可，安装时会自动写入 bcrypt 哈希
define('QX_ADMIN_HASH', '');

// 提交限流
define('QX_RATE_WINDOW', 3600);
define('QX_RATE_MAX', 10);

// 验证码有效期
define('QX_CAPTCHA_TTL', 300);

// 后台会话超时
define('QX_ADMIN_IDLE', 86400);

// 登录失败锁定
define('QX_FAIL_MAX', 5);
define('QX_FAIL_LOCK', 600);

// 反向代理信任
// 只有来自受信网段的请求才读取 X-Forwarded-For
// 内网与回环地址已内置；使用 CDN 时可在此补充其回源网段
// 未补充时系统会自动放宽按 IP 的限制，不会误锁访客
define('QX_TRUSTED_PROXIES', array(
'10.0.0.0/8',
'172.16.0.0/12',
'192.168.0.0/16',
'127.0.0.0/8',
));

// 内部存储
define('QX_STORE_DATA', QX_ROOT . '/data/store');

// 回收站上限
define('QX_TRASH_MAX', 50);
