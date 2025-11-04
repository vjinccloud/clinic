<?php
// 防止直接访问
define('ACCESS', true);

// 包含认证文件
require_once 'auth.php';

// 检查登录状态
check_login();

// 处理修改密码
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // 验证表单数据
    $errors = array();
    
    if (empty($current_password)) {
        $errors[] = "当前密码不能为空";
    }
    
    if (empty($new_password)) {
        $errors[] = "新密码不能为空";
    } elseif (strlen($new_password) < 6) {
        $errors[] = "新密码长度不能少于6个字符";
    }
    
    if ($new_password !== $confirm_password) {
        $errors[] = "两次输入的新密码不匹配";
    }
    
    if (empty($errors)) {
        // 尝试修改密码
        if (change_password($_SESSION['admin_id'], $current_password, $new_password)) {
            $_SESSION['success_msg'] = "密码修改成功！";
            // 跳转到当前页面，清除表单数据
            header("Location: admin.php");
            exit();
        } else {
            $_SESSION['error_msg'] = "密码修改失败，请确认当前密码正确。";
        }
    } else {
        $_SESSION['error_msg'] = implode("<br>", $errors);
    }
}

// 包含头部文件
include_once 'header.php';
?>

<div class="card">
    <h2>管理员设置</h2>
    
    <div class="admin-info">
        <h3>当前登录账户</h3>
        <p>用户名: <?php echo htmlspecialchars($_SESSION['admin_username']); ?></p>
    </div>
    
    <div class="change-password-form">
        <h3>修改密码</h3>
        <form action="" method="post" id="passwordForm">
            <div class="form-group">
                <label for="current_password">当前密码：</label>
                <input type="password" id="current_password" name="current_password" required>
            </div>
            <div class="form-group">
                <label for="new_password">新密码：</label>
                <input type="password" id="new_password" name="new_password" required minlength="6">
                <small>密码长度不少于6个字符</small>
            </div>
            <div class="form-group">
                <label for="confirm_password">确认新密码：</label>
                <input type="password" id="confirm_password" name="confirm_password" required minlength="6">
            </div>
            <button type="submit">修改密码</button>
        </form>
    </div>
</div>

<script>
// 为表单添加验证
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('passwordForm');
    const newPassword = document.getElementById('new_password');
    const confirmPassword = document.getElementById('confirm_password');
    
    form.addEventListener('submit', function(event) {
        // 检查新密码和确认密码是否匹配
        if (newPassword.value !== confirmPassword.value) {
            event.preventDefault();
            alert('两次输入的新密码不匹配');
        }
    });
    
    // 添加简单的动画效果
    const card = document.querySelector('.card');
    setTimeout(() => {
        card.style.transform = 'translateY(0)';
        card.style.opacity = '1';
    }, 100);
});
</script>

<?php include_once 'footer.php'; ?>