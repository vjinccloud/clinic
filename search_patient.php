<?php
// 防止直接访问
define('ACCESS', true);

// 包含数据库连接
require_once 'db.php';

// 设置响应头为JSON
header('Content-Type: application/json');

// 检查请求方法
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => '仅支持 POST 请求']);
    exit;
}

// 讀取 JSON 請求內容並轉為陣列
$input = json_decode(file_get_contents('php://input'), true);

// 檢查解析是否成功
if (json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode(['success' => false, 'message' => 'JSON 解析失敗']);
    exit;
}

// 获取生日参数
$birthday = $input['birthday'] ?? '';
if (empty($birthday)) {
    echo json_encode(['success' => false, 'message' => '生日不能为空']);
    exit;
}

try {
    // 在患者表中搜索匹配的生日
    $sql = "SELECT member_name, gender, birthday, physiological_age
            FROM patients
            WHERE birthday = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s', $birthday);
    $stmt->execute();

    // 取結果
    $result = $stmt->get_result();
    if ($result && $result->num_rows > 0) {
        $patient = $result->fetch_assoc();
        echo json_encode([
            'success' => true,
            'patient' => $patient,
            'message' => '找到现有患者资料'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => '未找到匹配的患者资料'
        ]);
    }

    $stmt->close();
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => '数据库查询失败: ' . $e->getMessage()
    ]);
}

$conn->close();
?>