<?php
defined('QX') or exit;
$s = qx_site();
$plugin = qx_plugin();
$sp = isset($plugin['space']) && is_array($plugin['space']) ? $plugin['space'] : array();
$prot = isset($plugin['protect']) && is_array($plugin['protect']) ? $plugin['protect'] : array();
// 自动加密
$autoConf = qx_auto_conf();
$autoOn = $autoConf['on'];
$autoDays = $autoConf['days'];
$autoMap = array(30 => '30 天', 180 => '6 个月', 365 => '1 年', 1095 => '3 年');
$autoText = $autoMap[$autoDays];
$hasGlobalPwd = trim((string)($prot['global_password'] ?? '')) !== '';
$protDesc = '未启用密码';
if (!empty($prot['global']) && $hasGlobalPwd) $protDesc = '所有文章均需密码访问';
elseif ($autoOn) $protDesc = '发表满 ' . $autoText . '后自动加密';
// 自动别名
$slugConf = isset($plugin['slug']) && is_array($plugin['slug']) ? $plugin['slug'] : array();
$slugAuto = !isset($slugConf['auto']) ? 1 : (int)$slugConf['auto'];
$slugMode = (string)($slugConf['mode'] ?? 'date');
$slugScope = isset($slugConf['scope']) && is_array($slugConf['scope']) ? $slugConf['scope'] : array('post' => 1, 'page' => 1);
$slugIntl = class_exists('Transliterator');
// 拼音规则不可用时回落
if (!$slugIntl && ($slugMode === 'pinyin' || $slugMode === 'initial')) $slugMode = 'date';
// 站点地图
$mapConf = isset($plugin['sitemap']) && is_array($plugin['sitemap']) ? $plugin['sitemap'] : array();
$mapOn = !empty($mapConf['on']);
$mapXml = !isset($mapConf['xml']) ? true : !empty($mapConf['xml']);
$mapHtml = !isset($mapConf['html']) ? true : !empty($mapConf['html']);
// robots.txt
$rbConf = isset($plugin['robots']) && is_array($plugin['robots']) ? $plugin['robots'] : array();
$rbOn = !empty($rbConf['on']);
$rbBlock = !empty($rbConf['block']);
$rbSitemap = !isset($rbConf['sitemap']) ? true : !empty($rbConf['sitemap']);
$rbPaths = (string)($rbConf['paths'] ?? "/admin/\n/data/");
// CDN 兼容
$cdnConf = isset($plugin['cdn']) && is_array($plugin['cdn']) ? $plugin['cdn'] : array();
$cdnOn = !isset($cdnConf['on']) ? true : !empty($cdnConf['on']);
$cdnMode = (string)($cdnConf['mode'] ?? 'smart');
if (!in_array($cdnMode, array('smart', 'live', 'cache'), true)) $cdnMode = 'smart';

// 固定链接
$pmConf = isset($plugin['permalink']) && is_array($plugin['permalink']) ? $plugin['permalink'] : array();
$pmPost = (string)($pmConf['post'] ?? '');
$pmCat = (string)($pmConf['cat'] ?? '');

// 备案字段
$icpNum = (string)($s['footerIcpNum'] ?? '');
$icpUrl = (string)($s['footerIcpUrl'] ?? '');
$psNum = (string)($s['footerPsNum'] ?? '');
$psUrl = (string)($s['footerPsUrl'] ?? '');
$oldIcp = trim((string)($s['footerIcp'] ?? ''));
if ($oldIcp !== '' && $icpNum === '' && $psNum === ''
&& preg_match_all('/<a[^>]*href="([^"]*)"[^>]*>(.*?)<\/a>/i', $oldIcp, $m)) {
if (isset($m[1][0])) { $icpUrl = $m[1][0]; $icpNum = trim(strip_tags($m[2][0])); }
if (isset($m[1][1])) { $psUrl = $m[1][1]; $psNum = trim(strip_tags($m[2][1])); }
}

// 当前页签
$tab = qx_get_str('tab', 'base');
if (!in_array($tab, array('base', 'appearance', 'feature'), true)) $tab = 'base';

// 可用主题
$themes = array();
$tdir = QX_ROOT . '/themes';
if (is_dir($tdir)) {
foreach (glob($tdir . '/*', GLOB_ONLYDIR) as $d) {
$nm = basename($d);
if (is_file($d . '/style.css')) $themes[] = $nm;
}
}
if (!$themes) $themes = array('default');
// 默认主题置顶，其余按名称排列
usort($themes, function ($a, $b) {
if ($a === 'default') return -1;
if ($b === 'default') return 1;
return strcmp($a, $b);
});
// 主题显示名
if (!function_exists('qx_theme_label')) {
function qx_theme_label($t) { $m = array('default' => '默认主题', 'classic' => '传统风格'); return isset($m[$t]) ? $m[$t] : $t; }
}

// 图标选项
$navIcons = array(
'home' => '首页', 'file' => '文章', 'user' => '人物', 'star' => '星星',
'search' => '搜索', 'image' => '图片', 'link' => '链接', 'music' => '音乐',
'video' => '视频', 'heart' => '爱心', 'bookmark' => '书签', 'mail' => '邮件',
'moon' => '月亮', 'camera' => '相机', 'archive' => '归档', 'clock' => '时钟',
'grid' => '宫格', 'tag' => '标签', 'msg' => '气泡',
);
// 默认导航
$nav = $s['nav'] ?? array();
if (!is_array($nav) || count(array_filter($nav, 'is_array')) === 0) {
$nav = array(
array('icon' => 'home', 'url' => '/', 'label' => '首页'),
array('icon' => 'file', 'url' => '/blog/', 'label' => '博客'),
array('icon' => 'user', 'url' => '/about/', 'label' => '关于'),
);
}
$nav = array_values(array_filter($nav, 'is_array'));
if (!$nav) $nav[] = array('icon' => '', 'url' => '', 'label' => '');

$tabs = array(
'base' => '基本信息',
'appearance' => '外观',
'feature' => '功能',
);
qx_open('setting', '站点设置');
?>
<div class="tabs" role="tablist">
<?php foreach ($tabs as $tk => $tl): ?>
<a class="tab-link<?php echo $tk === $tab ? ' active' : ''; ?>" href="index.php?m=setting&amp;tab=<?php echo h($tk); ?>"><?php echo h($tl); ?></a>
<?php endforeach; ?>
</div>
<?php qx_alert(); ?>

<?php if ($tab === 'base'): ?>
<form method="post" action="index.php" id="qx-form">
<?php echo qx_csrf_field(); ?>
<input type="hidden" name="action" value="site_save">
<input type="hidden" name="tab" value="base">
<input type="hidden" name="back" value="<?php echo qx_attr(qx_self()); ?>">
<div class="card">
<div class="card-head"><div class="card-title">基本信息</div></div>
<div class="card-body">
<div class="form-item">
<label>站点名称</label>
<input type="text" name="name" class="input" value="<?php echo qx_attr($s['name'] ?? ''); ?>">
</div>
<div class="form-item">
<label>站点描述<?php echo qx_tip('用于首页的搜索引擎摘要；留空不输出'); ?></label>
<textarea name="description" class="textarea" rows="3"><?php echo h($s['description'] ?? ''); ?></textarea>
</div>
<div class="form-item">
<label>站点作者<?php echo qx_tip('留空时显示「管理员」'); ?></label>
<input type="text" name="author" class="input" value="<?php echo qx_attr($s['author'] ?? ''); ?>" placeholder="如：张小页">
</div>
<div class="form-item">
<label>站点网址<?php echo qx_tip('站点地图与 robots.txt 使用此地址'); ?></label>
<input type="text" name="siteUrl" class="input" value="<?php echo qx_attr($s['siteUrl'] ?? ''); ?>">
</div>
<div class="form-item">
<label>站点 Logo<?php echo qx_tip('留空时使用默认图标'); ?></label>
<div class="input-action">
<input type="text" name="adminLogo" data-img class="input" value="<?php echo qx_attr($s['adminLogo'] ?? ''); ?>" placeholder="/img/logo.svg">
<button type="button" class="btn" data-img-picker>选择图片</button>
</div>
</div>
<div class="form-row">
<div class="form-item">
<label>首页页面<?php echo qx_tip('填写页面别名；留空显示文章列表'); ?></label>
<input type="text" name="homeSlug" class="input" value="<?php echo qx_attr($s['homeSlug'] ?? ''); ?>">
</div>
<div class="form-item">
<label>每页文章数<?php echo qx_tip('前台每页显示的文章数'); ?></label>
<input type="text" name="pageSize" class="input input-num" value="<?php echo (int)($s['pageSize'] ?? 10); ?>">
</div>
</div>
</div>
<div class="card-foot"><button type="submit" class="btn btn-primary"><?php echo qx_icon('save'); ?> 保存设置</button></div>
</div>
</form>

<?php elseif ($tab === 'appearance'): ?>
<form method="post" action="index.php" id="qx-form">
<?php echo qx_csrf_field(); ?>
<input type="hidden" name="action" value="site_save">
<input type="hidden" name="tab" value="appearance">
<input type="hidden" name="back" value="<?php echo qx_attr(qx_self()); ?>">
<div class="card">
<div class="card-head"><div class="card-title">主题</div></div>
<div class="card-body">
<div class="form-item mb-0">
<label>当前主题</label>
<select name="theme" class="select">
<?php foreach ($themes as $t): ?>
<option value="<?php echo h($t); ?>"<?php echo strtolower((string)($s['theme'] ?? 'default')) === $t ? ' selected' : ''; ?>><?php echo h(qx_theme_label($t)); ?></option>
<?php endforeach; ?>
</select>
</div>
</div>
</div>
<div class="card">
<div class="card-head"><div class="card-title">前台导航<?php echo qx_tip('站内链接以 / 开头'); ?></div></div>
<div class="card-body">
<div id="nav-slots">
<?php foreach ($nav as $i => $item): ?>
<div class="nav-slot">
<div class="nav-slot-head">
<span class="muted small nav-slot-idx">第 <?php echo $i + 1; ?> 项</span>
<span class="nav-ops">
<button type="button" class="btn btn-sm btn-icon nav-up" title="上移导航项"><?php echo qx_icon('up', 14); ?></button>
<button type="button" class="btn btn-sm btn-icon nav-down" title="下移导航项"><?php echo qx_icon('down', 14); ?></button>
<button type="button" class="btn btn-sm btn-icon btn-danger nav-del" title="删除导航项"><?php echo qx_icon('trash', 14); ?></button>
</span>
</div>
<div class="icon-pick">
<input type="radio" name="nav_icon_<?php echo $i; ?>" id="navi-<?php echo $i; ?>-none" value=""<?php echo ($item['icon'] ?? '') === '' ? ' checked' : ''; ?>>
<label for="navi-<?php echo $i; ?>-none" class="pick-ic pick-ic-none" title="显示为文字">无</label>
<?php foreach ($navIcons as $ik => $il): ?>
<input type="radio" name="nav_icon_<?php echo $i; ?>" id="navi-<?php echo $i; ?>-<?php echo h($ik); ?>" value="<?php echo h($ik); ?>"<?php echo ($item['icon'] ?? '') === $ik ? ' checked' : ''; ?>>
<label for="navi-<?php echo $i; ?>-<?php echo h($ik); ?>" class="pick-ic" title="<?php echo h($il); ?>"><?php echo qx_icon($ik, 16); ?></label>
<?php endforeach; ?>
</div>
<div class="form-row">
<div class="form-item">
<label>链接</label>
<input type="text" name="nav_url_<?php echo $i; ?>" class="input nav-url" value="<?php echo qx_attr($item['url'] ?? ''); ?>" placeholder="/blog/ 或 https://…">
</div>
<div class="form-item">
<label>名称</label>
<input type="text" name="nav_label_<?php echo $i; ?>" class="input nav-label" value="<?php echo qx_attr($item['label'] ?? ''); ?>" placeholder="如：博客">
</div>
</div>
</div>
<?php endforeach; ?>
</div>
<div class="nav-add">
<button type="button" class="btn btn-ghost" id="nav-add"><?php echo qx_icon('plus', 16); ?> 添加导航项</button>
<span class="muted small">最多 10 项</span>
</div>
<template id="nav-tpl">
<div class="nav-slot">
<div class="nav-slot-head">
<span class="muted small nav-slot-idx">第 1 项</span>
<span class="nav-ops">
<button type="button" class="btn btn-sm btn-icon nav-up" title="上移导航项"><?php echo qx_icon('up', 14); ?></button>
<button type="button" class="btn btn-sm btn-icon nav-down" title="下移导航项"><?php echo qx_icon('down', 14); ?></button>
<button type="button" class="btn btn-sm btn-icon btn-danger nav-del" title="删除导航项"><?php echo qx_icon('trash', 14); ?></button>
</span>
</div>
<div class="icon-pick">
<input type="radio" id="navi-x-none" value="" checked>
<label for="navi-x-none" class="pick-ic pick-ic-none" title="显示为文字">无</label>
<?php foreach ($navIcons as $ik => $il): ?>
<input type="radio" id="navi-x-<?php echo h($ik); ?>" value="<?php echo h($ik); ?>">
<label for="navi-x-<?php echo h($ik); ?>" class="pick-ic" title="<?php echo h($il); ?>"><?php echo qx_icon($ik, 16); ?></label>
<?php endforeach; ?>
</div>
<div class="form-row">
<div class="form-item">
<label>链接</label>
<input type="text" class="input nav-url" value="" placeholder="/blog/ 或 https://…">
</div>
<div class="form-item">
<label>名称</label>
<input type="text" class="input nav-label" value="" placeholder="如：博客">
</div>
</div>
</div>
</template>
</div>
</div>
<div class="card">
<div class="card-head"><div class="card-title">页脚</div></div>
<div class="card-body">
<div class="form-item">
<label>版权信息<?php echo qx_tip('留空时不显示页脚版权信息'); ?></label>
<input type="text" name="footerCopy" class="input" value="<?php echo qx_attr($s['footerCopy'] ?? ''); ?>" placeholder="© 站点名称">
</div>
<div class="form-row">
<div class="form-item">
<label>ICP 备案号</label>
<input type="text" name="footerIcpNum" class="input" value="<?php echo qx_attr($icpNum); ?>" placeholder="如：京ICP备12345678号">
</div>
<div class="form-item">
<label>ICP 备案链接</label>
<input type="text" name="footerIcpUrl" class="input" value="<?php echo qx_attr($icpUrl); ?>" placeholder="默认 https://beian.miit.gov.cn">
</div>
</div>
<div class="form-row">
<div class="form-item">
<label>公安联网备案号</label>
<input type="text" name="footerPsNum" class="input" value="<?php echo qx_attr($psNum); ?>" placeholder="如：京公网安备11010502030111号">
</div>
<div class="form-item">
<label>公安联网备案链接</label>
<input type="text" name="footerPsUrl" class="input" value="<?php echo qx_attr($psUrl); ?>" placeholder="默认 https://beian.mps.gov.cn">
</div>
</div>
</div>
</div>
<div class="card">
<div class="card-foot"><button type="submit" class="btn btn-primary"><?php echo qx_icon('save'); ?> 保存设置</button></div>
</div>
</form>

<?php else: /* feature */ ?>
<form method="post" action="index.php" id="qx-form">
<?php echo qx_csrf_field(); ?>
<input type="hidden" name="action" value="site_save">
<input type="hidden" name="tab" value="feature">
<input type="hidden" name="back" value="<?php echo qx_attr(qx_self()); ?>">
<div class="feat-head">
<div class="card-title">功能模块</div>
</div>
<div class="feat-group" id="feat-permalink">
<div class="feat-row" role="button" tabindex="0" aria-expanded="false" aria-controls="permalink-cfg">
<div class="feat-ic feat-ic-blue"><?php echo qx_icon('link', 20); ?></div>
<div class="feat-info">
<div class="feat-name">固定链接</div>
</div>
<span class="feat-arrow"><?php echo qx_icon('chevron-down', 16); ?></span>
</div>
<div class="feat-cfg" id="permalink-cfg">
<div class="form-item">
<label>文章路径前缀<?php echo qx_tip('设置后文章地址变为 /前缀/别名/，原地址自动跳转'); ?></label>
<input type="text" class="input" name="permalink_post" value="<?php echo qx_attr($pmPost); ?>" placeholder="留空为 /别名/">
</div>
<div class="form-item mb-0">
<label>分类路径前缀<?php echo qx_tip('分类地址为 /前缀/分类别名/，留空使用 categories'); ?></label>
<input type="text" class="input" name="permalink_cat" value="<?php echo qx_attr($pmCat); ?>" placeholder="默认 categories">
</div>
</div>
</div>
<div class="feat-group" id="feat-space">
<div class="feat-row" role="button" tabindex="0" aria-expanded="false" aria-controls="space-cfg">
<div class="feat-ic feat-ic-blue"><?php echo qx_icon('pencil', 20); ?></div>
<div class="feat-info">
<div class="feat-name">排版优化<?php echo qx_tip('中文与英文、数字之间自动加空格'); ?></div>
</div>
<span class="feat-arrow"><?php echo qx_icon('chevron-down', 16); ?></span>
</div>
<div class="feat-cfg-body" id="space-cfg">
<label class="toggle">
<input type="checkbox" name="space_content" value="1"<?php echo !empty($sp['content']) ? ' checked' : ''; ?>>
<span class="toggle-track"></span><span class="toggle-text">正文</span>
</label>
<label class="toggle">
<input type="checkbox" name="space_title" value="1"<?php echo !empty($sp['title']) ? ' checked' : ''; ?>>
<span class="toggle-track"></span><span class="toggle-text">标题</span>
</label>
<label class="toggle">
<input type="checkbox" name="space_excerpt" value="1"<?php echo !empty($sp['excerpt']) ? ' checked' : ''; ?>>
<span class="toggle-track"></span><span class="toggle-text">摘要</span>
</label>
</div>
</div>
<div class="feat-group" id="feat-slug">
<div class="feat-row" role="button" tabindex="0" aria-expanded="false" aria-controls="slug-cfg">
<div class="feat-ic feat-ic-blue"><?php echo qx_icon('link', 20); ?></div>
<div class="feat-info">
<div class="feat-name">自动别名<?php echo qx_tip('别名留空时按所选规则生成'); ?></div>
</div>
<label class="toggle">
<input type="checkbox" name="slug_auto" value="1"<?php echo $slugAuto ? ' checked' : ''; ?>>
<span class="toggle-track"></span>
</label>
<span class="feat-arrow"><?php echo qx_icon('chevron-down', 16); ?></span>
</div>
<div class="feat-cfg" id="slug-cfg">
<div class="form-item">
<label>生成规则</label>
<div class="radio-list">
<label class="radio"><input type="radio" name="slug_mode" value="date"<?php echo $slugMode === 'date' ? ' checked' : ''; ?>><span>日期 + 序号</span><code>2026101301</code></label>
<label class="radio"><input type="radio" name="slug_mode" value="datetime"<?php echo $slugMode === 'datetime' ? ' checked' : ''; ?>><span>日期 + 时间</span><code>202610132336</code></label>
<label class="radio"><input type="radio" name="slug_mode" value="pinyin"<?php echo $slugMode === 'pinyin' ? ' checked' : ''; ?><?php echo $slugIntl ? '' : ' disabled'; ?>><span>拼音全拼</span><code>wo-de-yi-tian</code></label>
<label class="radio"><input type="radio" name="slug_mode" value="initial"<?php echo $slugMode === 'initial' ? ' checked' : ''; ?><?php echo $slugIntl ? '' : ' disabled'; ?>><span>拼音首字母</span><code>wdyt</code></label>
<label class="radio"><input type="radio" name="slug_mode" value="timestamp"<?php echo $slugMode === 'timestamp' ? ' checked' : ''; ?>><span>时间戳</span><code>post-1774593376</code></label>
</div>
<?php if (!$slugIntl): ?><div class="form-note">当前环境未启用 intl 扩展，拼音规则不可用</div><?php endif; ?>
</div>
<div class="form-item mb-0">
<label>适用范围<?php echo qx_tip('仅对新建内容生效，已有别名不受影响'); ?></label>
<div class="check-row">
<label class="toggle"><input type="checkbox" name="slug_scope_post" value="1"<?php echo !empty($slugScope['post']) ? ' checked' : ''; ?>><span class="toggle-track"></span><span class="toggle-text">文章</span></label>
<label class="toggle"><input type="checkbox" name="slug_scope_page" value="1"<?php echo !empty($slugScope['page']) ? ' checked' : ''; ?>><span class="toggle-track"></span><span class="toggle-text">页面</span></label>
</div>
</div>
</div>
</div>
<div class="feat-group" id="feat-protect">
<div class="feat-row" role="button" tabindex="0" aria-expanded="false" aria-controls="protect-cfg">
<div class="feat-ic feat-ic-blue"><?php echo qx_icon('bookmark', 20); ?></div>
<div class="feat-info">
<div class="feat-name">文章密码</div>
<div class="feat-desc"><?php echo h($protDesc); ?></div>
</div>
<span class="feat-arrow"><?php echo qx_icon('chevron-down', 16); ?></span>
</div>
<div class="feat-cfg" id="protect-cfg">
<div class="form-item">
<label>访问密码<?php echo qx_tip('全站文章均需此密码；单篇密码优先，10 分钟内免重复输入'); ?></label>
<div class="pwd-row">
<input type="text" name="protect_global_password" class="input" value="" placeholder="留空不修改">
<span class="badge badge-<?php echo $hasGlobalPwd ? 'green' : 'gray'; ?>"><?php echo $hasGlobalPwd ? '已设置' : '未设置'; ?></span>
</div>
<label class="toggle pwd-global-toggle"><input type="checkbox" name="protect_global" value="1"<?php echo !empty($prot['global']) ? ' checked' : ''; ?>><span class="toggle-track"></span><span class="toggle-text">所有文章均需密码</span></label>
</div>
<div class="form-item mb-0">
<label>自动加密<?php echo qx_tip('发表满所选时长后自动加密，密码由系统生成'); ?></label>
<div class="check-row">
<label class="toggle"><input type="checkbox" name="protect_auto" value="1"<?php echo $autoOn ? ' checked' : ''; ?>><span class="toggle-track"></span><span class="toggle-text">发表后自动加密码</span></label>
<select name="protect_auto_days" class="select select-sm auto-days">
<?php foreach ($autoMap as $dv => $dt): ?><option value="<?php echo $dv; ?>"<?php echo $autoDays === $dv ? ' selected' : ''; ?>><?php echo $dt; ?></option><?php endforeach; ?>
</select>
</div>
</div>
</div>
</div>
<div class="feat-group" id="feat-sitemap">
<div class="feat-row" role="button" tabindex="0" aria-expanded="false" aria-controls="sitemap-cfg">
<div class="feat-ic feat-ic-blue"><?php echo qx_icon('grid', 20); ?></div>
<div class="feat-info">
<div class="feat-name">站点地图</div>
</div>
<label class="toggle">
<input type="checkbox" name="sitemap_on" value="1"<?php echo $mapOn ? ' checked' : ''; ?>>
<span class="toggle-track"></span>
</label>
<span class="feat-arrow"><?php echo qx_icon('chevron-down', 16); ?></span>
</div>
<div class="feat-cfg" id="sitemap-cfg">
<div class="form-item mb-0">
<label>输出文件<?php echo qx_tip('内容变动时自动更新；关闭后不提供访问'); ?></label>
<div class="check-row">
<label class="toggle"><input type="checkbox" name="sitemap_xml" value="1"<?php echo $mapXml ? ' checked' : ''; ?>><span class="toggle-track"></span><span class="toggle-text">sitemap.xml</span></label>
<label class="toggle"><input type="checkbox" name="sitemap_html" value="1"<?php echo $mapHtml ? ' checked' : ''; ?>><span class="toggle-track"></span><span class="toggle-text">sitemap.html</span></label>
</div>
</div>
</div>
</div>
<div class="feat-group" id="feat-robots">
<div class="feat-row" role="button" tabindex="0" aria-expanded="false" aria-controls="robots-cfg">
<div class="feat-ic feat-ic-blue"><?php echo qx_icon('search', 20); ?></div>
<div class="feat-info">
<div class="feat-name">robots.txt<?php echo qx_tip('禁止索引时不输出站点地图地址'); ?></div>
</div>
<label class="toggle">
<input type="checkbox" name="robots_on" value="1"<?php echo $rbOn ? ' checked' : ''; ?>>
<span class="toggle-track"></span>
</label>
<span class="feat-arrow"><?php echo qx_icon('chevron-down', 16); ?></span>
</div>
<div class="feat-cfg" id="robots-cfg">
<div class="form-item">
<label>屏蔽目录<?php echo qx_tip('每行填写一个目录'); ?></label>
<textarea class="textarea" name="robots_paths" rows="4"><?php echo h($rbPaths); ?></textarea>
</div>
<div class="form-item mb-0">
<div class="check-row">
<label class="toggle"><input type="checkbox" name="robots_block" value="1"<?php echo $rbBlock ? ' checked' : ''; ?>><span class="toggle-track"></span><span class="toggle-text">禁止搜索引擎索引全站</span></label>
<label class="toggle"><input type="checkbox" name="robots_sitemap" value="1"<?php echo $rbSitemap ? ' checked' : ''; ?>><span class="toggle-track"></span><span class="toggle-text">附上站点地图地址</span></label>
</div>
</div>
</div>
</div>
<div class="feat-group" id="feat-cdn">
<div class="feat-row" role="button" tabindex="0" aria-expanded="false" aria-controls="cdn-cfg">
<div class="feat-ic feat-ic-blue"><?php echo qx_icon('archive', 20); ?></div>
<div class="feat-info">
<div class="feat-name">CDN 兼容<?php echo qx_tip('控制内容更新后缓存生效的时间'); ?></div>
</div>
<label class="toggle">
<input type="checkbox" name="cdn_on" value="1"<?php echo $cdnOn ? ' checked' : ''; ?>>
<span class="toggle-track"></span>
</label>
<span class="feat-arrow"><?php echo qx_icon('chevron-down', 16); ?></span>
</div>
<div class="feat-cfg" id="cdn-cfg">
<div class="form-item mb-0">
<label>缓存模式<?php echo qx_tip('允许缓存时，内容更新最多延迟 1 分钟'); ?></label>
<div class="check-row">
<label class="toggle"><input type="radio" name="cdn_mode" value="smart"<?php echo $cdnMode === 'smart' ? ' checked' : ''; ?>><span class="toggle-track"></span><span class="toggle-text">智能校验</span></label>
<label class="toggle"><input type="radio" name="cdn_mode" value="live"<?php echo $cdnMode === 'live' ? ' checked' : ''; ?>><span class="toggle-track"></span><span class="toggle-text">完全实时</span></label>
<label class="toggle"><input type="radio" name="cdn_mode" value="cache"<?php echo $cdnMode === 'cache' ? ' checked' : ''; ?>><span class="toggle-track"></span><span class="toggle-text">允许缓存</span></label>
</div>
</div>
</div>
</div>
<div class="form-actions"><button type="submit" class="btn btn-primary"><?php echo qx_icon('save'); ?> 保存设置</button></div>
</form>
<?php endif; ?>
<div class="modal-overlay" id="qx-pick">
<div class="modal">
<div class="modal-head">
<span class="modal-title">选择图片</span>
<button type="button" class="link-btn" data-modal-close="qx-pick">关闭选择</button>
</div>
<div class="modal-body">
<div class="pick-grid" id="qx-pick-grid"></div>
</div>
</div>
</div>
<?php qx_close(); ?>
