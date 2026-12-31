<div align="center">

# 轻页 LitePage

无需数据库的 PHP 博客程序，文章、页面与设置均以文件存储，上传到支持 PHP 的主机即可运行。

[下载最新版](https://github.com/trushotsoft/litepage/releases/latest) · [更新日志](./CHANGELOG.md) · [反馈问题](https://github.com/trushotsoft/litepage/issues) · [全部软件](https://www.qunxiang.com.cn/products/)

</div>

## 快速开始

> 升级或迁移前，请同时备份 `data` 目录与 `config.php`；文章、页面与设置存于 `data` 目录，访问凭据存于 `config.php`。

1. 打开[最新版发布页](https://github.com/trushotsoft/litepage/releases/latest)，在 **Assets** 中下载 `LitePage-1.0.zip`，解压后将 `LitePage-1.0` 目录内的全部文件上传至网站根目录或子目录，保持原有目录结构；服务器为 Apache 时需一并上传隐藏文件 `.htaccess`。
2. 将 `data` 目录及其子目录设为 PHP 可写，通常为 755，保存失败时可试 777；其余文件保持 644。
3. 访问 `install.php`，设置不少于 8 位的管理密码，完成初始化后删除 `install.php`。
4. 配置伪静态，否则文章与分类链接将返回 404。规则见《使用说明》第 4 节：Nginx 写入服务器面板的「伪静态」输入框，Apache 需开启 `mod_rewrite`；子目录安装时还需调整规则中的路径。
5. 访问 `/admin/` 进入后台，在「站点设置 → 基本信息」填写站点名称与站点网址，再于「站点设置 → 外观」选择主题。

## 功能

| 功能 | 说明 |
| --- | --- |
| **文件存储** | 无需数据库，备份 `data` 目录与 `config.php` 即可完整保存 |
| **内容组织** | 文章、页面、分类与归档 |
| **固定链接** | 别名与标题分离，调整链接结构后旧地址 301 跳转 |
| **访问控制** | 阅读密码与到期自动加密，隐藏受保护正文 |
| **安全管理** | 登录验证码、失败锁定与提交限流 |
| **备份迁移** | JSON 数据包导入导出，内置回收站、站点地图与 RSS |

## 使用边界

- 需要 PHP 7.4 及以上与 Apache 或 Nginx；无需数据库，也不依赖 Composer 与外部 CDN。
- 未配置伪静态时，文章与分类链接返回 404；Apache 还需开启 `mod_rewrite` 并保留 `.htaccess`。
- 阅读密码与到期自动加密仅隐藏正文，标题与列表仍然可见。
- 站点数据与附件保存在部署服务器上，迁移时须同时保留 `data` 目录与 `config.php`。
- 升级时替换程序文件即可，但不得覆盖 `data` 目录与 `config.php`，否则将丢失内容与设置。
- 站点涉及他人个人信息时，告知与保护义务由站点运营者依法承担。

> 请定期备份 `data` 目录与 `config.php`，或在后台导出 JSON 数据包；服务器故障或误删造成的数据丢失无法恢复。

## 运行要求

| 项目 | 要求 |
| --- | --- |
| PHP | 7.4 及以上 |
| Web 服务器 | Apache 或 Nginx，开启伪静态 |
| 磁盘 | 可用空间 50 MB 以上 |
| 数据库 | 无需 |

## 部署与升级

1. 备份 `data` 目录与 `config.php`。
2. 用新版本的程序文件覆盖旧文件，保留 `data` 目录与 `config.php`。
3. 检查前台与 `/admin/` 是否正常；如更新说明另有要求，按说明执行。

## 反馈

请在 [Issues](https://github.com/trushotsoft/litepage/issues) 中注明 PHP 版本、Web 服务器与伪静态配置、复现步骤及报错原文。请勿上传 `config.php` 中的密钥、管理员密码哈希与站点数据。

## 许可

本项目采用 [GPL-3.0-only](./LICENSE) 许可。修改后再分发时，须以同一许可证提供对应源码。

---

群像设计工作室 · [hi@qunxiang.com.cn](mailto:hi@qunxiang.com.cn)
