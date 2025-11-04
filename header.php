<?php
// 防止直接访问
if (!defined('ACCESS')) {
    define('ACCESS', true);
}


// 开始会话
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 获取当前页面名称
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>診所系統 v1.0</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="page-wrapper">
        <?php if (isset($_SESSION['admin_id'])): ?>
        <!-- 侧边栏 -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">診所系統 v1.0</div>
            </div>
            <ul class="sidebar-menu">
                <li>
                    <a href="index.php" <?php echo ($currentPage == 'index.php') ? 'class="active"' : ''; ?>>
                        <i class="bi bi-house-door"></i> 首頁
                    </a>
                </li>
                <li>
                    <a href="orders.php" <?php echo ($currentPage == 'orders.php') ? 'class="active"' : ''; ?>>
                        <i class="bi bi-cart"></i> 預約資料管理
                    </a>
                </li>
                <li>
                    <a href="medicals.php" <?php echo ($currentPage == 'medicals.php') ? 'class="active"' : ''; ?>>
                        <i class="bi bi-cart"></i> 看診資料管理
                    </a>
                </li>				
                <li>
                    <a href="patients.php" <?php echo ($currentPage == 'patients.php') ? 'class="active"' : ''; ?>>
                        <i class="bi bi-graph-up"></i> 病患基本資料
                    </a>
                </li>
                <li>
                    <a href="admin.php" <?php echo ($currentPage == 'admin.php') ? 'class="active"' : ''; ?>>
                        <i class="bi bi-gear"></i> 使用者資料
                    </a>
                </li>
            </ul>
            <div class="sidebar-footer">
                <a href="logout.php" style="color: white; text-decoration: none;">
                    <i class="bi bi-box-arrow-right"></i> 登出系統
                </a>
            </div>
        </aside>

        <!-- 移动端侧边栏切换按钮 -->
        <button class="sidebar-toggle">
            <i class="bi bi-list"></i>
        </button>
        <?php endif; ?>

        <!-- 主内容区域 -->
        <main class="<?php echo isset($_SESSION['admin_id']) ? 'main-content' : ''; ?>">
            <?php if (isset($_SESSION['admin_id'])): ?>
            <header>
                <h2 class="header-title">
                    <?php
                    switch ($currentPage) {
                        case 'index.php':
                            echo '首頁';
                            break;
                        case 'orders.php':
                            echo '預約資料管理';
                            break;
                        case 'medicals.php':
                            echo '看診資料管理';
                            break;							
                        case 'patients.php':
                            echo '病患基本資料';
                            break;
                        case 'admin.php':
                            echo '使用者資料';
                            break;
                        default:
                            echo '診所系統';
                    }
                    ?>
                </h2>
                <div class="user-info">
                    <span><i class="bi bi-person-circle"></i> <?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
                </div>
            </header>
            <?php else: ?>
            <header>
                <h1>診所系統 v1.0</h1>
            </header>
            <?php endif; ?>
            
            <?php
            // 显示成功消息
            if (isset($_SESSION['success_msg'])) {
                echo '<div class="alert alert-success">' . $_SESSION['success_msg'] . '</div>';
                unset($_SESSION['success_msg']);
            }
            
            // 显示错误消息
            if (isset($_SESSION['error_msg'])) {
                echo '<div class="alert alert-danger">' . $_SESSION['error_msg'] . '</div>';
                unset($_SESSION['error_msg']);
            }
            ?>
            
            <!-- 这里是内容区域，页面内容将在这里显示 -->
            <div class="content-area"> 