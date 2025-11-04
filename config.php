<?php
// 数据库配置
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'clinic_system');

// 时区设置
date_default_timezone_set('Asia/Taipei');

// 全局URL
define('BASE_URL', '/cs');

// 防止直接访问文件
if (!defined('ACCESS')) {
    define('ACCESS', true);
}

?> 