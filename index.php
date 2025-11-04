<?php
// 防止直接访问
define('ACCESS', true);

// 包含认证文件
require_once 'auth.php';

// 检查登录状态
check_login();

// 获取统计数据
$stats = array();

// 获取当前订单总数
$sql = "SELECT COUNT(*) as total FROM medicals";
$result = $conn->query($sql);
$row = $result->fetch_assoc();
$stats['total_orders'] = $row['total'] ?? 0;

// 获取已完成订单数量
$sql = "SELECT COUNT(*) as completed FROM medicals WHERE status = '已完成'";
$result = $conn->query($sql);
$row = $result->fetch_assoc();
$stats['completed_orders'] = $row['completed'] ?? 0;

// 获取总收入
$sql = "SELECT SUM(amount) as total_income FROM medicals WHERE status IN ('已付款', '已发货', '已完成')";
$result = $conn->query($sql);
$row = $result->fetch_assoc();
$stats['total_income'] = $row['total_income'] ?? 0;

// 包含头部文件
include_once 'header.php';
?>

<div class="card">
    <h2>系統概況</h2>
    <div class="stats-overview">
        <div class="row">
            <div class="stats-card">
                <h3>預約總數</h3>
                <div class="stats-value"><?php echo number_format($stats['total_orders']); ?></div>
            </div>
            
            <div class="stats-card">
                <h3>已完成</h3>
                <div class="stats-value"><?php echo number_format($stats['completed_orders']); ?></div>
            </div>         

        </div>
    </div>
    
    <div class="quick-links">
        <h3>快速操作</h3>
        <a href="medicals.php?action=add" class="btn">添加預約資料</a>
        <a href="medicals.php" class="btn">查看預約資料</a>
        <a href="stats.php" class="btn">查看統計資料</a>
    </div>
</div>

<script>
// 移除动画效果
document.addEventListener('DOMContentLoaded', function() {
    const statsValues = document.querySelectorAll('.stats-value');
    statsValues.forEach((element) => {
        element.style.opacity = '1';
    });
});
</script>

<?php include_once 'footer.php'; ?> 