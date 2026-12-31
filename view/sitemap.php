<?php
defined('QX') or exit;
// 站点地图
header('Content-Type: application/xml; charset=utf-8');
echo qx_sitemap_xml();
exit;
