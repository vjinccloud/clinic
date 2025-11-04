<?php
// 防止直接访问
define('ACCESS', true);

// 包含认证文件
require_once 'auth.php';

// 检查登录状态
check_login();

// 获取基本统计数据
$stats = array();

// 获取当前订单总数
$sql = "SELECT COUNT(*) as total FROM orders";
$result = $conn->query($sql);
$row = $result->fetch_assoc();
$stats['total_orders'] = $row['total'] ?? 0;

// 获取各状态订单数量
$status_counts = array(
    '待付款' => 0,
    '已付款' => 0,
    '已发货' => 0,
    '已完成' => 0,
    '已取消' => 0
);

$sql = "SELECT status, COUNT(*) as count FROM orders GROUP BY status";
$result = $conn->query($sql);
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $status_counts[$row['status']] = $row['count'];
    }
}

// 计算总收入
$sql = "SELECT SUM(amount) as total_income FROM orders WHERE status IN ('已付款', '已发货', '已完成')";
$result = $conn->query($sql);
$row = $result->fetch_assoc();
$stats['total_income'] = $row['total_income'] ?? 0;

// 获取最近7天的订单数据
$days = array();
$counts = array();

for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $days[] = date('m-d', strtotime("-$i days"));
    
    $start_date = $date . ' 00:00:00';
    $end_date = $date . ' 23:59:59';
    
    $sql = "SELECT COUNT(*) as count FROM orders WHERE created_at BETWEEN '$start_date' AND '$end_date'";
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    $counts[] = $row['count'] ?? 0;
}

// 获取前10个卖得最好的商品
$sql = "SELECT product_id, COUNT(*) as count, SUM(amount) as total_amount 
        FROM orders 
        WHERE status IN ('已付款', '已发货', '已完成')
        GROUP BY product_id 
        ORDER BY count DESC, total_amount DESC 
        LIMIT 10";
$result = $conn->query($sql);
$top_products = array();
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $top_products[] = $row;
    }
}

// 包含头部文件
include_once 'header.php';
?>

<div class="card">
    <h2>数据统计</h2>
    
    <div class="stats-overview">
        <div class="row">
            <div class="stats-card">
                <h3>订单总数</h3>
                <div class="stats-value"><?php echo number_format($stats['total_orders']); ?></div>
            </div>
            
            <div class="stats-card">
                <h3>总收入</h3>
                <div class="stats-value">￥<?php echo number_format($stats['total_income'], 2); ?></div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <h2>订单状态统计</h2>
    
    <div class="chart-container">
        <canvas id="statusChart"></canvas>
    </div>
    
    <div class="table-responsive">
        <table class="stats-table">
            <thead>
                <tr>
                    <th>订单状态</th>
                    <th>订单数量</th>
                    <th>占比</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                foreach ($status_counts as $status => $count) {
                    $percentage = ($stats['total_orders'] > 0) ? round(($count / $stats['total_orders']) * 100, 2) : 0;
                ?>
                <tr>
                    <td><?php echo $status; ?></td>
                    <td><?php echo $count; ?></td>
                    <td><?php echo $percentage; ?>%</td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <h2>最近7天订单走势</h2>
    
    <div class="chart-container">
        <canvas id="orderTrendChart"></canvas>
    </div>
</div>

<div class="card">
    <h2>热门商品TOP10</h2>
    
    <div class="table-responsive">
        <table class="stats-table">
            <thead>
                <tr>
                    <th>排名</th>
                    <th>商品ID</th>
                    <th>销售数量</th>
                    <th>销售金额</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                if (!empty($top_products)) {
                    foreach ($top_products as $index => $product) {
                ?>
                <tr>
                    <td><?php echo $index + 1; ?></td>
                    <td><?php echo htmlspecialchars($product['product_id']); ?></td>
                    <td><?php echo $product['count']; ?></td>
                    <td>￥<?php echo number_format($product['total_amount'], 2); ?></td>
                </tr>
                <?php 
                    }
                } else {
                ?>
                <tr>
                    <td colspan="4">暂无数据</td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<!-- 引入Chart.js库 -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
// 当页面加载完成后初始化图表
document.addEventListener('DOMContentLoaded', function() {
    // 订单状态饼图
    const statusChartCtx = document.getElementById('statusChart').getContext('2d');
    const statusChart = new Chart(statusChartCtx, {
        type: 'pie',
        data: {
            labels: [
                <?php foreach ($status_counts as $status => $count) { echo "'$status', "; } ?>
            ],
            datasets: [{
                data: [
                    <?php foreach ($status_counts as $count) { echo "$count, "; } ?>
                ],
                backgroundColor: [
                    '#FFC107', // 待付款 - 黄色
                    '#17A2B8', // 已付款 - 青色
                    '#4A6FA5', // 已发货 - 蓝色
                    '#28A745', // 已完成 - 绿色
                    '#DC3545'  // 已取消 - 红色
                ],
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom'
                },
                title: {
                    display: true,
                    text: '订单状态分布'
                }
            },
            animation: {
                animateScale: true,
                animateRotate: true
            }
        }
    });
    
    // 最近7天订单走势图
    const trendChartCtx = document.getElementById('orderTrendChart').getContext('2d');
    const trendChart = new Chart(trendChartCtx, {
        type: 'line',
        data: {
            labels: [
                <?php foreach ($days as $day) { echo "'$day', "; } ?>
            ],
            datasets: [{
                label: '订单数量',
                data: [
                    <?php foreach ($counts as $count) { echo "$count, "; } ?>
                ],
                borderColor: '#4A6FA5',
                backgroundColor: 'rgba(74, 111, 165, 0.2)',
                tension: 0.3,
                fill: true
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'top'
                },
                title: {
                    display: true,
                    text: '最近7天订单数量趋势'
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            },
            animation: {
                duration: 2000,
                easing: 'easeOutQuart'
            }
        }
    });
    
    // 为统计数字添加简单的动画效果
    const statsValues = document.querySelectorAll('.stats-value');
    statsValues.forEach((element, index) => {
        setTimeout(() => {
            element.style.opacity = '1';
            element.style.transform = 'translateY(0)';
        }, 300 * (index + 1));
    });
});
</script>

<?php include_once 'footer.php'; ?> 