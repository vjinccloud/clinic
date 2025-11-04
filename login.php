<?php
// 防止直接访问
define('ACCESS', true);

// 包含认证文件
require_once 'auth.php';

// 如果已登录，重定向到首页
if (is_logged_in()) {
    header("Location: index.php");
    exit();
}

// 处理登录表单提交
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $_SESSION['error_msg'] = "用户名和密码不能为空！";
    } else {
        if (login($username, $password)) {
            header("Location: index.php");
            exit();
        } else {
            $_SESSION['error_msg'] = "用户名或密码错误！";
        }
    }
}

// 包含头部文件（无导航栏）
include_once 'header.php';
?>

<div class="login-page">
    <div class="login-container">
        <div class="card">
            <h2 class="text-center">診所系統 v1.0</h2>
            <form action="" method="post">
                <div class="form-group">
                    <label for="username">使用者：</label>
                    <input type="text" id="username" name="username" required>
                </div>
                <div class="form-group">
                    <label for="password">密码：</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <button type="submit" class="welcome-anim" style="width: 100%;">登入</button>
            </form>
        </div>
    </div>
</div>

<script>
// 简单的登录动画效果
document.addEventListener('DOMContentLoaded', function() {
    const card = document.querySelector('.card');
    setTimeout(() => {
        card.style.transform = 'translateY(0)';
        card.style.opacity = '1';
    }, 100);
});
</script>

<?php include_once 'footer.php'; ?> 