<?php
// 防止直接访问
if (!defined('ACCESS')) {
    die('直接访问被禁止');
}

// 包含配置文件
require_once 'config.php';

// 创建数据库连接
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// 检查连接
if ($conn->connect_error) {
    die("连接失败: " . $conn->connect_error);
}

// 设置字符集
$conn->set_charset("utf8");

// 创建数据库及表（如果不存在）
function init_database() {
    global $conn;
    
    // 创建数据库（如果不存在）
    $sql = "CREATE DATABASE IF NOT EXISTS " . DB_NAME . " DEFAULT CHARACTER SET utf8 COLLATE utf8_general_ci";
    $conn->query($sql);
    
    // 选择数据库
    $conn->select_db(DB_NAME);
    
    // 创建管理员表
    $sql = "CREATE TABLE IF NOT EXISTS admin (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8";
    $conn->query($sql);
    
    // 创建订单表
    $sql = "CREATE TABLE IF NOT EXISTS orders (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        order_number VARCHAR(50) NOT NULL UNIQUE,
        product_id VARCHAR(50) NOT NULL,
        status ENUM('待付款', '已付款', '已发货', '已完成', '已取消') NOT NULL DEFAULT '待付款',
        amount DECIMAL(10,2) NOT NULL,
        gender ENUM('男', '女') DEFAULT NULL,
        doctor VARCHAR(100) DEFAULT NULL,
        appointment_date DATE DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8";
    $conn->query($sql);
    
    // 更新现有orders表结构（添加新字段）
    $columns_to_add = [
        'gender' => "ALTER TABLE medicals ADD COLUMN gender ENUM('男', '女') DEFAULT NULL",
        'doctor' => "ALTER TABLE medicals ADD COLUMN doctor VARCHAR(100) DEFAULT NULL", 
        'appointment_date' => "ALTER TABLE medicals ADD COLUMN appointment_date DATE DEFAULT NULL"
    ];
    
    foreach ($columns_to_add as $column => $alter_sql) {
        $check_sql = "SHOW COLUMNS FROM medicals LIKE '$column'";
        $result = $conn->query($check_sql);
        if ($result->num_rows == 0) {
            $conn->query($alter_sql);
        }
    }
    
    // 检查管理员账户是否存在，不存在则创建默认账户（admin/admin123）
    $sql = "SELECT * FROM admin LIMIT 1";
    $result = $conn->query($sql);
    if ($result->num_rows == 0) {
        $default_password = password_hash('admin123', PASSWORD_DEFAULT);
        $sql = "INSERT INTO admin (username, password) VALUES ('admin', '$default_password')";
        $conn->query($sql);
    }
}

// 初始化数据库
init_database();

// 防止SQL注入的函数
function safe_value($conn, $value) {
    return $conn->real_escape_string($value);
}
?> 