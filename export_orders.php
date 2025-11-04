<?php
// 防止直接访问
define('ACCESS', true);

// 包含认证文件
require_once 'auth.php';

// 检查登录状态
check_login();

// 设置CSV文件标头
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="订单数据_' . date('Y-m-d') . '.csv"');

// 创建输出流
$output = fopen('php://output', 'w');

// 添加UTF-8 BOM用于Excel正确显示中文
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// 写入CSV头部
fputcsv($output, ['订单编号', '商品ID', '订单状态', '实际打款金额', '创建时间']);

// 构建搜索条件
$search_condition = '';

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = safe_value($conn, $_GET['search']);
    $search_condition = " WHERE order_number LIKE '%$search%' OR product_id LIKE '%$search%'";
}

if (isset($_GET['status']) && !empty($_GET['status'])) {
    $status = safe_value($conn, $_GET['status']);
    if (!empty($search_condition)) {
        $search_condition .= " AND status = '$status'";
    } else {
        $search_condition = " WHERE status = '$status'";
    }
}

// 获取订单数据
$sql = "SELECT order_number, product_id, status, amount, created_at FROM medicals" . $search_condition . " ORDER BY created_at DESC";
$result = $conn->query($sql);

// 写入数据行
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, [
            $row['order_number'],
            $row['product_id'],
            $row['status'],
            $row['amount'],
            date('Y-m-d H:i', strtotime($row['created_at']))
        ]);
    }
}

// 关闭输出流
fclose($output);
exit;
?> 