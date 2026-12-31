<?php
defined('QX') or exit;
// 前台公共底部
// 版权备案自定义
$footerCopy = trim((string)qx_site('footerCopy', ''));

// 备案分字段存储
$icpNum = trim((string)qx_site('footerIcpNum', ''));
$icpUrl = trim((string)qx_site('footerIcpUrl', ''));
$psNum  = trim((string)qx_site('footerPsNum', ''));
$psUrl  = trim((string)qx_site('footerPsUrl', ''));
if ($icpNum !== '' && $icpUrl === '') $icpUrl = 'https://beian.miit.gov.cn';
if ($psNum !== '' && $psUrl === '') $psUrl = 'https://beian.mps.gov.cn';
// 仅放行安全协议
$icpUrl = qx_safe_url($icpUrl);
$psUrl = qx_safe_url($psUrl);
?>
<footer class="site-footer">
<?php if ($footerCopy !== ''): ?>
<p class="footer-copy"><?php echo h($footerCopy); ?></p>
<?php endif; ?>
<?php if ($icpNum !== '' || $psNum !== ''): ?>
<p class="footer-icp"><?php
if ($icpNum !== '') echo '<a href="' . h($icpUrl) . '" target="_blank" rel="noopener">' . h($icpNum) . '</a>';
if ($psNum !== '') echo '<a href="' . h($psUrl) . '" target="_blank" rel="noopener">' . h($psNum) . '</a>';
?></p>
<?php endif; ?>
</footer>
</div>
</body>
</html>
