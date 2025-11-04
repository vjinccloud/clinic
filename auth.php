<?php
// 防止直接访问
if (!defined('ACCESS')) {
    define('ACCESS', true);
}


// 开始会话
session_start();

// 包含数据库连接
require_once 'db.php';

// 检查是否已登录
function is_logged_in() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

// 重定向到登录页面（如果未登录）
function check_login() {
    if (!is_logged_in()) {
        header("Location: login.php");
        exit();
    }
}

// 登录处理
function login($username, $password) {
    global $conn;
    
    // 防止SQL注入
    $username = safe_value($conn, $username);
    
    $sql = "SELECT * FROM admin WHERE username = '$username'";
    $result = $conn->query($sql);
    
    if ($result->num_rows == 1) {
        $row = $result->fetch_assoc();
        if (password_verify($password, $row['password'])) {
            // 登录成功
            $_SESSION['admin_id'] = $row['id'];
            $_SESSION['admin_username'] = $row['username'];
            return true;
        }
    }
    
    return false;
}

// 注销
function logout() {
    // 清除所有会话变量
    $_SESSION = array();
    
    // 销毁会话
    session_destroy();
    
    // 重定向到登录页面
    header("Location: login.php");
    exit();
}

// 修改密码
function change_password($admin_id, $current_password, $new_password) {
    global $conn;
    
    $admin_id = (int)$admin_id;
    
    $sql = "SELECT * FROM admin WHERE id = $admin_id";
    $result = $conn->query($sql);
    
    if ($result->num_rows == 1) {
        $row = $result->fetch_assoc();
        if (password_verify($current_password, $row['password'])) {
            // 当前密码正确，可以更新
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $sql = "UPDATE admin SET password = '$hashed_password' WHERE id = $admin_id";
            if ($conn->query($sql)) {
                return true;
            }
        }
    }
    
    return false;
}
?> 