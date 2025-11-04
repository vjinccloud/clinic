<?php
// 防止直接访问
define('ACCESS', true);

// 包含认证文件
require_once 'auth.php';

// 检查登录状态
check_login();

// 定义每页显示的记录数
$records_per_page = 10;

// 获取当前页数
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$page = max(1, $page); // 确保页码至少为1

// 计算LIMIT子句的偏移量
$offset = ($page - 1) * $records_per_page;

// 处理操作
$action = isset($_GET['action']) ? $_GET['action'] : '';

// 处理文件上传
function handleFileUpload($file, $upload_dir) {
    if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return false;
    }

    $allowed_extensions = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx'];
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($file_extension, $allowed_extensions)) {
        return false;
    }

    $new_filename = date('YmdHis') . '_' . uniqid() . '.' . $file_extension;
    $upload_path = $upload_dir . $new_filename;

    if (move_uploaded_file($file['tmp_name'], $upload_path)) {
        return $new_filename;
    }

    return false;
}

// 处理添加医疗记录
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $action == 'add') {
    $patient_id = (int)($_POST['patient_id'] ?? 0);
    $case_number = $_POST['case_number'] ?? '';
    $member_name = $_POST['member_name'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $birthday = $_POST['birthday'] ?? '';
    $physiological_age = $_POST['physiological_age'] ?? '';
    $estimated_bone_age = $_POST['estimated_bone_age'] ?? '';
    $current_height = $_POST['current_height'] ?? '';
    $current_weight = $_POST['current_weight'] ?? '';
    $father_height = $_POST['father_height'] ?? '';
    $mother_height = $_POST['mother_height'] ?? '';
    $notes = $_POST['notes'] ?? '';

    // 验证表单数据
    $errors = array();

    if (empty($patient_id)) {
        $errors[] = "病患ID不能為空";
    }

    if (empty($case_number)) {
        $errors[] = "病歷號不能為空";
    }

    if (empty($member_name)) {
        $errors[] = "姓名不能為空";
    }

    if (empty($current_height) || !is_numeric($current_height)) {
        $errors[] = "身高必須是數字";
    }

    if (empty($current_weight) || !is_numeric($current_weight)) {
        $errors[] = "體重必須是數字";
    }

    // 计算父母基因身高
    $genetic_height = '';
    if (!empty($father_height) && !empty($mother_height) && is_numeric($father_height) && is_numeric($mother_height)) {
        if ($gender == '男') {
            $genetic_height = round((((float)$father_height + (float)$mother_height + 13) / 2), 1);
        } else {
            $genetic_height = round((((float)$father_height + (float)$mother_height - 13) / 2), 1);
        }
    }

    // 处理文件上传
    $upload_dir = 'uploads/medical_files/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    $blood_test_file = '';
    $xray_file = '';

    if (isset($_FILES['blood_test']) && $_FILES['blood_test']['error'] == UPLOAD_ERR_OK) {
        $blood_test_file = handleFileUpload($_FILES['blood_test'], $upload_dir);
    }

    if (isset($_FILES['xray']) && $_FILES['xray']['error'] == UPLOAD_ERR_OK) {
        $xray_file = handleFileUpload($_FILES['xray'], $upload_dir);
    }

    if (empty($errors)) {
        // 先插入医疗记录主表
        $sql = "INSERT INTO medicals (patient_id, case_number, member_name, gender, birthday, physiological_age, estimated_bone_age, father_height, mother_height, genetic_height, blood_test_file, xray_file, notes) VALUES (
            " . (int)$patient_id . ",
            '" . safe_value($conn, $case_number) . "',
            '" . safe_value($conn, $member_name) . "',
            '" . safe_value($conn, $gender) . "',
            '" . safe_value($conn, $birthday) . "',
            '" . safe_value($conn, $physiological_age) . "',
            '" . safe_value($conn, $estimated_bone_age) . "',
            " . (!empty($father_height) ? (float)$father_height : "NULL") . ",
            " . (!empty($mother_height) ? (float)$mother_height : "NULL") . ",
            " . (!empty($genetic_height) ? (float)$genetic_height : "NULL") . ",
            '" . safe_value($conn, $blood_test_file) . "',
            '" . safe_value($conn, $xray_file) . "',
            '" . safe_value($conn, $notes) . "'
        )";

        if ($conn->query($sql)) {
            $medical_record_id = $conn->insert_id;

            // 插入身高体重记录
            if (!empty($current_height) && !empty($current_weight)) {
                $height_weight_sql = "INSERT INTO height_weight_records (medical_record_id, patient_id, height, weight, record_date) VALUES (
                    " . (int)$medical_record_id . ",
                    " . (int)$patient_id . ",
                    " . (float)$current_height . ",
                    " . (float)$current_weight . ",
                    NOW()
                )";
                $conn->query($height_weight_sql);
            }

            $_SESSION['success_msg'] = "醫療記錄新增成功！";
            header("Location: medicals.php");
            exit();
        } else {
            $_SESSION['error_msg'] = "醫療記錄新增失敗：" . $conn->error;
        }
    } else {
        $_SESSION['error_msg'] = implode("<br>", $errors);
    }
}

// 处理编辑医疗记录
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $action == 'edit') {
    $id = (int)($_POST['medical_record_id'] ?? 0);
    $patient_id = (int)($_POST['patient_id'] ?? 0);
    $case_number = $_POST['case_number'] ?? '';
    $member_name = $_POST['member_name'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $birthday = $_POST['birthday'] ?? '';
    $physiological_age = $_POST['physiological_age'] ?? '';
    $estimated_bone_age = $_POST['estimated_bone_age'] ?? '';
    $current_height = $_POST['current_height'] ?? '';
    $current_weight = $_POST['current_weight'] ?? '';
    $father_height = $_POST['father_height'] ?? '';
    $mother_height = $_POST['mother_height'] ?? '';
    $notes = $_POST['notes'] ?? '';

    // 验证表单数据
    $errors = array();

    if (empty($id)) {
        $errors[] = "醫療記錄ID不能為空";
    }

    if (empty($patient_id)) {
        $errors[] = "病患ID不能為空";
    }

    if (empty($current_height) || !is_numeric($current_height)) {
        $errors[] = "身高必須是數字";
    }

    if (empty($current_weight) || !is_numeric($current_weight)) {
        $errors[] = "體重必須是數字";
    }

    // 计算父母基因身高
    $genetic_height = '';
    if (!empty($father_height) && !empty($mother_height) && is_numeric($father_height) && is_numeric($mother_height)) {
        if ($gender == '男') {
            $genetic_height = round((((float)$father_height + (float)$mother_height + 13) / 2), 1);
        } else {
            $genetic_height = round((((float)$father_height + (float)$mother_height - 13) / 2), 1);
        }
    }

    // 处理文件上传
    $upload_dir = 'uploads/medical_files/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    $blood_test_file = $_POST['existing_blood_test'] ?? '';
    $xray_file = $_POST['existing_xray'] ?? '';

    if (isset($_FILES['blood_test']) && $_FILES['blood_test']['error'] == UPLOAD_ERR_OK) {
        $new_blood_test = handleFileUpload($_FILES['blood_test'], $upload_dir);
        if ($new_blood_test) {
            $blood_test_file = $new_blood_test;
        }
    }

    if (isset($_FILES['xray']) && $_FILES['xray']['error'] == UPLOAD_ERR_OK) {
        $new_xray = handleFileUpload($_FILES['xray'], $upload_dir);
        if ($new_xray) {
            $xray_file = $new_xray;
        }
    }

    if (empty($errors)) {
        // 更新医疗记录主表
        $sql = "UPDATE medicals SET
            estimated_bone_age = '" . safe_value($conn, $estimated_bone_age) . "',
            father_height = " . (!empty($father_height) ? (float)$father_height : "NULL") . ",
            mother_height = " . (!empty($mother_height) ? (float)$mother_height : "NULL") . ",
            genetic_height = " . (!empty($genetic_height) ? (float)$genetic_height : "NULL") . ",
            blood_test_file = '" . safe_value($conn, $blood_test_file) . "',
            xray_file = '" . safe_value($conn, $xray_file) . "',
            notes = '" . safe_value($conn, $notes) . "'
            WHERE id = " . (int)$id;

        if ($conn->query($sql)) {
            // 插入新的身高体重记录
            if (!empty($current_height) && !empty($current_weight)) {
                $height_weight_sql = "INSERT INTO height_weight_records (medical_record_id, patient_id, height, weight, record_date) VALUES (
                    " . (int)$id . ",
                    " . (int)$patient_id . ",
                    " . (float)$current_height . ",
                    " . (float)$current_weight . ",
                    NOW()
                )";
                $conn->query($height_weight_sql);
            }

            $_SESSION['success_msg'] = "醫療記錄更新成功！";
            header("Location: medicals.php");
            exit();
        } else {
            $_SESSION['error_msg'] = "醫療記錄更新失敗：" . $conn->error;
        }
    } else {
        $_SESSION['error_msg'] = implode("<br>", $errors);
    }
}

// 处理删除医疗记录
if ($action == 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];

    // 删除医疗记录
    $sql = "DELETE FROM medicals WHERE id = $id";

    if ($conn->query($sql)) {
        $_SESSION['success_msg'] = "醫療記錄刪除成功！";
    } else {
        $_SESSION['error_msg'] = "醫療記錄刪除失敗：" . $conn->error;
    }

    header("Location: medicals.php");
    exit();
}

// 构建搜索条件
$search_condition = '';
$search_params = array();
$where_conditions = array();

// 病歷號或姓名搜尋
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = safe_value($conn, $_GET['search']);
    $where_conditions[] = "(case_number LIKE '%$search%' OR member_name LIKE '%$search%')";
    $search_params['search'] = $_GET['search'];
}

// 性別搜尋
if (isset($_GET['gender']) && !empty($_GET['gender'])) {
    $gender = safe_value($conn, $_GET['gender']);
    $where_conditions[] = "gender = '$gender'";
    $search_params['gender'] = $_GET['gender'];
}

// 組合所有搜尋條件
if (!empty($where_conditions)) {
    $search_condition = " WHERE " . implode(" AND ", $where_conditions);
}

// 获取病患信息并检查是否已有医疗记录
$selected_patient = null;
$existing_medical_record = null;
$height_weight_records = array();
$auto_action = $action;

// 處理編輯模式和查看模式：從 id 參數載入醫療記錄
if (($action == 'edit' || $action == 'view') && isset($_GET['id'])) {
    $medical_id = (int)$_GET['id'];

    // 載入醫療記錄
    $medical_sql = "SELECT * FROM medicals WHERE id = $medical_id";
    $medical_result = $conn->query($medical_sql);

    if ($medical_result->num_rows > 0) {
        $existing_medical_record = $medical_result->fetch_assoc();

        // 根據醫療記錄中的 patient_id 載入病患資料
        $patient_id = (int)$existing_medical_record['patient_id'];
        $patient_sql = "SELECT * FROM patients WHERE id = $patient_id";
        $patient_result = $conn->query($patient_sql);

        if ($patient_result->num_rows > 0) {
            $selected_patient = $patient_result->fetch_assoc();
        }

        // 載入身高體重歷史記錄
        $hw_sql = "SELECT * FROM height_weight_records WHERE medical_record_id = $medical_id ORDER BY record_date ASC";
        $hw_result = $conn->query($hw_sql);
        if ($hw_result && $hw_result->num_rows > 0) {
            while ($hw_row = $hw_result->fetch_assoc()) {
                $height_weight_records[] = $hw_row;
            }
        }
    }
}
// 處理從病患列表進入的情況
elseif (isset($_GET['patient_id'])) {
    $patient_id = (int)$_GET['patient_id'];

    // 获取病患信息
    $patient_sql = "SELECT * FROM patients WHERE id = $patient_id";
    $patient_result = $conn->query($patient_sql);
    if ($patient_result->num_rows > 0) {
        $selected_patient = $patient_result->fetch_assoc();

        // 检查是否已有医疗记录
        $medical_sql = "SELECT * FROM medicals WHERE patient_id = $patient_id ORDER BY created_at DESC LIMIT 1";
        $medical_result = $conn->query($medical_sql);

        if ($medical_result->num_rows > 0) {
            // 已有医疗记录，进入编辑模式
            $existing_medical_record = $medical_result->fetch_assoc();
            if (empty($action) || $action == 'add') {
                $auto_action = 'edit';
            }

            // 載入身高體重歷史記錄
            $medical_id = (int)$existing_medical_record['id'];
            $hw_sql = "SELECT * FROM height_weight_records WHERE medical_record_id = $medical_id ORDER BY record_date ASC";
            $hw_result = $conn->query($hw_sql);
            if ($hw_result && $hw_result->num_rows > 0) {
                while ($hw_row = $hw_result->fetch_assoc()) {
                    $height_weight_records[] = $hw_row;
                }
            }
        } else {
            // 没有医疗记录，进入新增模式
            if (empty($action)) {
                $auto_action = 'add';
            }
        }
    }
}

// 包含头部文件
include_once 'header.php';
?>

<style>
.form-row {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
    margin-bottom: 15px;
    align-items: flex-start;
    justify-content: flex-start;
}

.form-row1{
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
    margin-bottom: 15px;
    align-items: flex-start;
    justify-content: flex-start;
}

.form-row .form-group {
    flex: 0 0 auto;
    margin-bottom: 0;
    min-width: 200px;
}

.form-row .form-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: bold;
    text-align: left;
}

.form-row .form-group input {
    box-sizing: border-box;
}

.form-actions {
    margin-top: 20px;
    display: flex;
    gap: 10px;
}

.growth-chart-info {
    background: #e8f4fd;
    padding: 15px;
    border-radius: 8px;
    margin: 15px 0;
    border: 1px solid #bee5eb;
}

.height-weight-records {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 8px;
    margin: 15px 0;
    border: 1px solid #dee2e6;
}

.file-upload-section {
    background: #fff3cd;
    padding: 15px;
    border-radius: 8px;
    margin: 15px 0;
    border: 1px solid #ffeaa7;
}

.readonly {
    background-color: #e9ecef;
    color: #6c757d;
    cursor: not-allowed;
}

.genetic-height-display {
    background-color: #d1ecf1;
    color: #0c5460;
    font-weight: bold;
}

fieldset {
    border: 2px solid #007bff;
    padding: 15px;
    margin-bottom: 20px;
    border-radius: 5px;
}

legend {
    color: #007bff;
    font-weight: bold;
    padding: 0 10px;
}

@media (max-width: 1024px) {
    .form-row, .form-row1 {
        gap: 15px;
    }

    .form-row .form-group {
        flex: 0 0 calc(50% - 10px);
        min-width: 180px;
    }
}

@media (max-width: 768px) {
    .form-row, .form-row1 {
        flex-direction: column;
        gap: 15px;
    }

    .form-row .form-group {
        flex: none;
        width: 100%;
        margin-bottom: 10px;
        min-width: auto;
    }

    .form-row .form-group input {
        width: 100% !important;
        max-width: 100% !important;
    }
}

@media (max-width: 480px) {
    .form-row .form-group {
        min-width: auto;
    }

    .form-row .form-group input {
        width: 100% !important;
        min-width: 150px;
    }
}
</style>

<?php if ($auto_action == 'add' || $auto_action == 'edit' || $auto_action == 'view'): ?>
<!-- 医疗记录表单 -->
<div class="card">
    <?php if ($auto_action == 'view'): ?>
        <h2>查看看診記錄</h2>
    <?php endif; ?>
    <!-- <h2><?php echo ($auto_action == 'edit' && $existing_medical_record) ? '編輯看診記錄' : '新增看診記錄'; ?></h2> -->
    <form action="medicals.php?action=<?php echo $auto_action; ?>" method="post" enctype="multipart/form-data">
        <?php if ($auto_action == 'edit' && $existing_medical_record): ?>
            <input type="hidden" name="medical_record_id" value="<?php echo $existing_medical_record['id']; ?>">
        <?php endif; ?>

        <!-- 病患基本資料 -->
        <fieldset style="border: 2px solid #007bff; padding: 15px; margin-bottom: 20px; border-radius: 5px;">
            <legend style="color: #007bff; font-weight: bold;">病患基本資料</legend>

            <div class="form-row">
                <div class="form-group">
                    <label for="case_number">病歷號：</label>
                    <input type="text" id="case_number" name="case_number" readonly class="readonly"
                           value="<?php echo htmlspecialchars($selected_patient['case_number'] ?? ''); ?>" style="width:200px;">
                    <input type="hidden" name="patient_id" value="<?php echo $selected_patient['id'] ?? ''; ?>">
                </div>
                <div class="form-group">
                    <label for="member_name">姓名：</label>
                    <input type="text" id="member_name" name="member_name" readonly class="readonly"
                           value="<?php echo htmlspecialchars($selected_patient['member_name'] ?? ''); ?>" style="width:200px;">
                </div>						
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="gender">性別：</label>
                    <input type="text" id="gender" name="gender" readonly class="readonly"
                           value="<?php echo htmlspecialchars($selected_patient['gender'] ?? ''); ?>" style="width:150px;">
                </div>
                <div class="form-group">
                    <label for="birthday">生日：</label>
                    <input type="date" id="birthday" name="birthday" readonly class="readonly"
                           value="<?php echo htmlspecialchars($selected_patient['birthday'] ?? ''); ?>" style="width:150px; height:40px; font-size:18px;">
                </div>
                <div class="form-group">
                    <label for="physiological_age">生理年齡：</label>
                    <input type="text" id="physiological_age" name="physiological_age" readonly class="readonly"
                           value="<?php echo htmlspecialchars($selected_patient['physiological_age'] ?? ''); ?>歲" style="width:150px;">
                </div>
            </div>
        </fieldset>

        <!-- 醫療檢查資料 -->
        <fieldset style="border: 2px solid #28a745; padding: 15px; margin-bottom: 20px; border-radius: 5px;">
            <legend style="color: #28a745; font-weight: bold;">醫療檢查資料</legend>

            <div class="form-row">
                <div class="form-group">
                    <label for="estimated_bone_age_year">預估骨齡：</label>
                    <input type="number" id="estimated_bone_age_year" name="estimated_bone_age_year" min="0" max="25"
                           value="<?php
                           $bone_age = $_POST['estimated_bone_age'] ?? ($existing_medical_record['estimated_bone_age'] ?? '');
                           echo $bone_age ? floor($bone_age) : '';
                           ?>" style="width:80px;" placeholder="0">
                    <span style="color: #666;">歲</span>
                    <input type="number" id="estimated_bone_age_month" name="estimated_bone_age_month" min="0" max="11"
                           value="<?php
                           $bone_age = $_POST['estimated_bone_age'] ?? ($existing_medical_record['estimated_bone_age'] ?? '');
                           echo $bone_age ? round(($bone_age - floor($bone_age)) * 12) : '';
                           ?>" style="width:80px; margin-left:5px;" placeholder="0">
                    <span style="color: #666;">個月</span>
                    <input type="hidden" id="estimated_bone_age" name="estimated_bone_age" value="<?php echo $_POST['estimated_bone_age'] ?? ($existing_medical_record['estimated_bone_age'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="current_height">目前身高：</label>
                    <input type="number" id="current_height" name="current_height" step="0.1" min="0" max="250"
                           value="<?php echo $_POST['current_height'] ?? ''; ?>" style="width:150px;" required>
                    <span style="color: #666;">公分</span>
                    <?php if ($auto_action == 'edit'): ?>
                        <br><small style="color: #666;">※ 請輸入新的身高數值以新增記錄</small>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="current_weight">目前體重：</label>
                    <input type="number" id="current_weight" name="current_weight" step="0.1" min="0" max="200"
                           value="<?php echo $_POST['current_weight'] ?? ''; ?>" style="width:150px;" required>
                    <span style="color: #666;">公斤</span>
                    <?php if ($auto_action == 'edit'): ?>
                        <br><small style="color: #666;">※ 請輸入新的體重數值以新增記錄</small>
                    <?php endif; ?>
                </div>
            </div>
        </fieldset>

        <!-- 父母身高與基因身高計算 -->
        <fieldset style="border: 2px solid #ffc107; padding: 15px; margin-bottom: 20px; border-radius: 5px;">
            <legend style="color: #e59819; font-weight: bold;">父母身高與基因身高計算</legend>

            <div class="form-row">
                <div class="form-group">
                    <label for="father_height">父親身高：</label>
                    <input type="number" id="father_height" name="father_height" step="0.1" min="100" max="250"
                           value="<?php echo htmlspecialchars($existing_medical_record['father_height'] ?? $selected_patient['father_height'] ?? ''); ?>" style="width:150px;" onchange="calculateGeneticHeight()">
                    <span style="color: #666;">公分</span>
                </div>
                <div class="form-group">
                    <label for="mother_height">母親身高：</label>
                    <input type="number" id="mother_height" name="mother_height" step="0.1" min="100" max="250"
                           value="<?php echo htmlspecialchars($existing_medical_record['mother_height'] ?? $selected_patient['mother_height'] ?? ''); ?>" style="width:150px;" onchange="calculateGeneticHeight()">
                    <span style="color: #666;">公分</span>
                </div>
                <div class="form-group">
                    <label for="genetic_height_display">基因身高：</label>
                    <input type="text" id="genetic_height_display01" name="genetic_height_display01" readonly class="genetic-height-display"
						   value="<?php echo htmlspecialchars($selected_patient['height0'] ?? ''); ?>"
                           style="width:150px;" placeholder="將自動計算">
                    <span style="color: #666;">公分</span> 到
                    <input type="text" id="genetic_height_display02" name="genetic_height_display02" readonly class="genetic-height-display"
						   value="<?php echo htmlspecialchars($selected_patient['height1'] ?? ''); ?>"
                           style="width:150px;" placeholder="將自動計算">
                    <span style="color: #666;">公分</span>					
                </div>
            </div>

            <div class="growth-chart-info">
                <strong>基因身高計算公式：</strong><br>
                • 男孩：(父親身高 + 母親身高 + 13) ÷ 2<br>
                • 女孩：(父親身高 + 母親身高 - 13) ÷ 2<br>
                <small style="color: #666;">此計算將用於生長曲線分析，判斷兒童身高落點</small>
            </div>
        </fieldset>

        <!-- 生長曲線資訊 -->
        <fieldset style="border: 2px solid #17a2b8; padding: 15px; margin-bottom: 20px; border-radius: 5px;">
            <legend style="color: #17a2b8; font-weight: bold;">生長曲線分析</legend>

            <div class="height-weight-records">
                <h4>身高體重記錄追蹤</h4>
                <p><strong>目前記錄：</strong>身高 <span id="height_display">--</span> 公分，體重 <span id="weight_display">--</span> 公斤</p>
                <p><strong>基因身高參考：</strong><span id="genetic_reference">--</span> 公分</p>

                <?php if (!empty($height_weight_records)): ?>
                <div style="margin-top: 15px;">
                    <h5 style="color: #17a2b8;">歷史身高體重記錄</h5>
                    <table style="width: 100%; border-collapse: collapse; margin-top: 10px;">
                        <thead>
                            <tr style="background: #e9ecef;">
                                <th style="padding: 8px; border: 1px solid #dee2e6;">記錄日期</th>
                                <th style="padding: 8px; border: 1px solid #dee2e6;">身高 (cm)</th>
                                <th style="padding: 8px; border: 1px solid #dee2e6;">體重 (kg)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($height_weight_records as $record): ?>
                            <tr>
                                <td style="padding: 8px; border: 1px solid #dee2e6;"><?php echo date('Y-m-d H:i', strtotime($record['record_date'])); ?></td>
                                <td style="padding: 8px; border: 1px solid #dee2e6; text-align: center;"><?php echo htmlspecialchars($record['height']); ?></td>
                                <td style="padding: 8px; border: 1px solid #dee2e6; text-align: center;"><?php echo htmlspecialchars($record['weight']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>

                <small style="color: #666; display: block; margin-top: 10px;">系統將根據歷史記錄產生生長曲線圖表，並與標準曲線比較分析</small>
            </div>

            <!-- 身高曲線圖 -->
            <div style="margin-top: 20px; background: white; padding: 15px; border-radius: 8px; border: 1px solid #e5e7eb;">
                <h4 style="margin-top: 0; margin-bottom: 10px;">台灣標準身高曲線圖</h4>
                <p style="color: #555; margin-bottom: 15px; font-size: 14px;">根據台灣男女生身高統計資料繪製。滑鼠移到折線上可查看每個年齡的平均身高。</p>

                <canvas id="heightChart" height="140" style="max-width: 100%;"></canvas>

                <div id="genderLegend" style="margin-top: 10px; font-size: 14px; color: #444;">
                    <!-- 性別圖例將由JavaScript動態更新 -->
                </div>

                <div style="display: flex; gap: 16px; margin-top: 16px;">
                    <div style="flex: 1; background: #f8f9fa; padding: 10px; border-radius: 5px;">
                        <h5 style="margin-top: 0; margin-bottom: 8px; color: #007bff;">男生統計</h5>
                        <div id="maleStatsDisplay" style="font-size: 13px; color: #666;"></div>
                    </div>
                    <div style="flex: 1; background: #f8f9fa; padding: 10px; border-radius: 5px;">
                        <h5 style="margin-top: 0; margin-bottom: 8px; color: #dc3545;">女生統計</h5>
                        <div id="femaleStatsDisplay" style="font-size: 13px; color: #666;"></div>
                    </div>
                </div>
            </div>
        </fieldset>

        <!-- 文件上傳 -->
        <fieldset class="file-upload-section">
            <legend style="color: #e59819; font-weight: bold;">檢查報告上傳</legend>

            <div class="form-row">
                <div class="form-group">
                    <label for="blood_test">抽血報告：</label>
                    <?php if ($auto_action != 'view'): ?>
                        <input type="file" id="blood_test" name="blood_test" accept=".jpg,.jpeg,.png,.pdf,.doc,.docx" style="width:250px;">
                        <small style="color: #666;">支援格式：JPG, PNG, PDF, DOC, DOCX</small>
                    <?php endif; ?>
                    <?php if (!empty($existing_medical_record['blood_test_file'])): ?>
                        <br><small style="color: #007bff;">
                            <?php if ($auto_action == 'view'): ?>
                                <a href="uploads/medical_files/<?php echo htmlspecialchars($existing_medical_record['blood_test_file']); ?>" target="_blank" style="color: #007bff; text-decoration: underline;">
                                    <?php echo htmlspecialchars($existing_medical_record['blood_test_file']); ?>
                                </a>
                            <?php else: ?>
                                目前檔案：<?php echo htmlspecialchars($existing_medical_record['blood_test_file']); ?>
                            <?php endif; ?>
                        </small>
                        <?php if ($auto_action == 'edit'): ?>
                            <input type="hidden" name="existing_blood_test" value="<?php echo htmlspecialchars($existing_medical_record['blood_test_file']); ?>">
                        <?php endif; ?>
                    <?php elseif ($auto_action == 'view'): ?>
                        <span style="color: #999;">未上傳</span>
                    <?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="xray">X光片：</label>
                    <?php if ($auto_action != 'view'): ?>
                        <input type="file" id="xray" name="xray" accept=".jpg,.jpeg,.png,.pdf" style="width:250px;">
                        <small style="color: #666;">支援格式：JPG, PNG, PDF</small>
                    <?php endif; ?>
                    <?php if (!empty($existing_medical_record['xray_file'])): ?>
                        <br><small style="color: #007bff;">
                            <?php if ($auto_action == 'view'): ?>
                                <a href="uploads/medical_files/<?php echo htmlspecialchars($existing_medical_record['xray_file']); ?>" target="_blank" style="color: #007bff; text-decoration: underline;">
                                    <?php echo htmlspecialchars($existing_medical_record['xray_file']); ?>
                                </a>
                            <?php else: ?>
                                目前檔案：<?php echo htmlspecialchars($existing_medical_record['xray_file']); ?>
                            <?php endif; ?>
                        </small>
                        <?php if ($auto_action == 'edit'): ?>
                            <input type="hidden" name="existing_xray" value="<?php echo htmlspecialchars($existing_medical_record['xray_file']); ?>">
                        <?php endif; ?>
                    <?php elseif ($auto_action == 'view'): ?>
                        <span style="color: #999;">未上傳</span>
                    <?php endif; ?>
                </div>
            </div>
        </fieldset>

        <!-- 備註 -->
        <div class="form-row">
            <div class="form-group" style="width:100%;">
                <label for="notes">病歷紀錄：</label>
                <textarea id="notes" name="notes" rows="10" style="width:100%; min-height:250px; font-size:16px;" placeholder="記錄其他相關醫療資訊..."><?php echo $_POST['notes'] ?? ($existing_medical_record['notes'] ?? ''); ?></textarea>
            </div>
        </div>

        <div class="form-actions">
            <?php if ($auto_action == 'view'): ?>
                <a href="medicals.php?action=edit&id=<?php echo $existing_medical_record['id']; ?>" class="btn" style="background: #007bff; color: white;">編輯</a>
                <a href="medicals.php" class="btn">返回列表</a>
            <?php else: ?>
                <button type="submit">
                    <?php echo ($auto_action == 'edit' && $existing_medical_record) ? '更新看診記錄' : '新增看診記錄'; ?>
                </button>
                <a href="medicals.php" class="btn">取消</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<script>
// 檢查是否為查看模式
const isViewMode = '<?php echo $auto_action; ?>' === 'view';

// 如果是查看模式，將所有表單元素設為唯讀
if (isViewMode) {
    document.addEventListener('DOMContentLoaded', function() {
        // 禁用所有輸入欄位
        const inputs = document.querySelectorAll('input:not([type="hidden"]), textarea, select');
        inputs.forEach(input => {
            input.setAttribute('readonly', 'readonly');
            input.setAttribute('disabled', 'disabled');
            input.style.cursor = 'not-allowed';
            // 如果是 file input，隱藏它
            if (input.type === 'file') {
                input.style.display = 'none';
            }
        });

        // 移除 onchange 事件
        const father = document.getElementById('father_height');
        const mother = document.getElementById('mother_height');
        if (father) father.removeAttribute('onchange');
        if (mother) mother.removeAttribute('onchange');
    });
}

// 計算基因身高
function calculateGeneticHeight() {
    const fatherHeight = parseFloat(document.getElementById('father_height').value);
    const motherHeight = parseFloat(document.getElementById('mother_height').value);
    const gender = document.getElementById('gender').value;

    if (fatherHeight && motherHeight && gender) {
		let geneticHeight = 0;
        let geneticHeight01 = 0;
		let geneticHeight02 = 0;
        if (gender === '男') {
			geneticHeight = (fatherHeight + motherHeight + 13) / 2;
            geneticHeight01 = (fatherHeight + motherHeight + 13) / 2 - 5;
			geneticHeight02 = (fatherHeight + motherHeight + 13) / 2 + 5;
        } else {
			geneticHeight = (fatherHeight + motherHeight - 13) / 2;
            geneticHeight01 = (fatherHeight + motherHeight - 13) / 2 - 5;
			geneticHeight02 = (fatherHeight + motherHeight - 13) / 2 + 5;
        }

        document.getElementById('genetic_height_display01').value = geneticHeight01.toFixed(1);
		document.getElementById('genetic_height_display02').value = geneticHeight02.toFixed(1);
        document.getElementById('genetic_reference').textContent = geneticHeight.toFixed(1);
    }
}

// 更新性別圖例
function updateGenderLegend() {
    const patientGender = document.getElementById('gender')?.value || '';
    const legendElement = document.getElementById('genderLegend');

    if (!legendElement) return;

    let legendHTML = '';

    if (patientGender === '男') {
        legendHTML = '<span style="display:inline-block; width:12px; height:12px; border-radius:50%; background:#3b82f6; vertical-align:middle; margin-right:6px;"></span>男生百分位曲線';
    } else if (patientGender === '女') {
        legendHTML = '<span style="display:inline-block; width:12px; height:12px; border-radius:50%; background:#ef4444; vertical-align:middle; margin-right:6px;"></span>女生百分位曲線';
    } else {
        legendHTML = '<span style="display:inline-block; width:12px; height:12px; border-radius:50%; background:#3b82f6; vertical-align:middle; margin-right:6px;"></span>男生 &nbsp;&nbsp; <span style="display:inline-block; width:12px; height:12px; border-radius:50%; background:#ef4444; vertical-align:middle; margin-right:6px;"></span>女生';
    }

    legendElement.innerHTML = legendHTML;
    console.log('Updated gender legend for:', patientGender || '未指定');
}

// 更新身高體重顯示
function updateHeightWeightDisplay() {
    const height = document.getElementById('current_height').value;
    const weight = document.getElementById('current_weight').value;

    console.log('Updating height/weight display - Height:', height, 'Weight:', weight);

    // 如果輸入欄位有值，顯示輸入的值
    if (height) {
        document.getElementById('height_display').textContent = height;
    } else if (heightWeightHistory && heightWeightHistory.length > 0) {
        // 否則顯示最新的歷史記錄
        const latestRecord = heightWeightHistory[heightWeightHistory.length - 1];
        document.getElementById('height_display').textContent = latestRecord.height;
    } else {
        document.getElementById('height_display').textContent = '--';
    }

    if (weight) {
        document.getElementById('weight_display').textContent = weight;
    } else if (heightWeightHistory && heightWeightHistory.length > 0) {
        // 否則顯示最新的歷史記錄
        const latestRecord = heightWeightHistory[heightWeightHistory.length - 1];
        document.getElementById('weight_display').textContent = latestRecord.weight;
    } else {
        document.getElementById('weight_display').textContent = '--';
    }

    // 更新圖表中的目前身高標記
    console.log('Calling updateChartCurrentHeight from updateHeightWeightDisplay');
    updateChartCurrentHeight();
}

// 更新圖表中的目前身高標記
function updateChartCurrentHeight() {
    if (!window.heightChart || !window.heightChart.data || !window.heightChart.data.datasets) {
        console.log('Chart not ready for update');
        return;
    }

    const currentHeightInput = document.getElementById('current_height');
    const physiologicalAgeInput = document.getElementById('physiological_age');

    let currentHeight = 0;
    let physiologicalAge = 0;

    if (currentHeightInput && currentHeightInput.value) {
        currentHeight = parseFloat(currentHeightInput.value);
    }

    if (physiologicalAgeInput && physiologicalAgeInput.value) {
        const ageStr = physiologicalAgeInput.value.toString().replace('歲', '').replace('歳', '').trim();
        physiologicalAge = parseFloat(ageStr);
    }

    console.log('Updating chart - Age:', physiologicalAge, 'Height:', currentHeight);

    // 尋找目前身高數據集
    let currentHeightDatasetIndex = -1;
    try {
        for (let i = 0; i < window.heightChart.data.datasets.length; i++) {
            if (window.heightChart.data.datasets[i].label === '目前身高') {
                currentHeightDatasetIndex = i;
                break;
            }
        }
    } catch (e) {
        console.error('Error finding dataset:', e);
        return;
    }

    if (currentHeight > 0 && physiologicalAge > 0) {
        const newData = [{
            x: physiologicalAge,
            y: currentHeight
        }];

        if (currentHeightDatasetIndex >= 0) {
            // 更新現有數據
            window.heightChart.data.datasets[currentHeightDatasetIndex].data = newData;
        } else {
            // 新增數據集
            window.heightChart.data.datasets.push({
                label: '目前身高',
                data: newData,
                backgroundColor: '#FF0000',
                borderColor: '#FF0000',
                borderWidth: 5,
                pointRadius: 5,
                pointHoverRadius: 10,
                pointStyle: 'circle',
                showLine: false,
                fill: false,
                order: 0, // 確保在最上層顯示
                tension: 0
            });
        }
    } else {
        // 移除目前身高標記
        if (currentHeightDatasetIndex >= 0) {
            window.heightChart.data.datasets.splice(currentHeightDatasetIndex, 1);
        }
    }

    // 更新圖表
    try {
        window.heightChart.update();
        console.log('Chart updated successfully');
    } catch (e) {
        console.error('Error updating chart:', e);
    }
}

// 監聽身高體重變化
function setupEventListeners() {
    const heightInput = document.getElementById('current_height');
    const weightInput = document.getElementById('current_weight');
    const ageInput = document.getElementById('physiological_age');

    if (heightInput) {
        heightInput.addEventListener('input', function() {
            console.log('Height changed to:', this.value);
            updateHeightWeightDisplay();
        });
        console.log('Height input listener added');
    }

    if (weightInput) {
        weightInput.addEventListener('input', function() {
            console.log('Weight changed to:', this.value);
            updateHeightWeightDisplay();
        });
        console.log('Weight input listener added');
    }

    // 監聽年齡變化（雖然是唯讀，但可能由程式更新）
    if (ageInput) {
        const observer = new MutationObserver(function(mutations) {
            console.log('Age changed, updating chart');
            updateChartCurrentHeight();
        });
        observer.observe(ageInput, {
            attributes: true,
            childList: true,
            subtree: true
        });
        console.log('Age observer added');
    }
}

// 計算預估骨齡（年+月轉換為小數）
function calculateBoneAge() {
    const years = parseInt(document.getElementById('estimated_bone_age_year').value) || 0;
    const months = parseInt(document.getElementById('estimated_bone_age_month').value) || 0;
    const boneAge = years + (months / 12);
    document.getElementById('estimated_bone_age').value = boneAge > 0 ? boneAge.toFixed(2) : '';
}

// 事件監聽器將在圖表初始化後設置

// 頁面載入時計算基因身高和更新顯示
document.addEventListener('DOMContentLoaded', function() {
    calculateGeneticHeight();
    updateHeightWeightDisplay();

    // 監聽骨齡輸入變化
    const boneAgeYear = document.getElementById('estimated_bone_age_year');
    const boneAgeMonth = document.getElementById('estimated_bone_age_month');

    if (boneAgeYear) {
        boneAgeYear.addEventListener('input', calculateBoneAge);
    }
    if (boneAgeMonth) {
        boneAgeMonth.addEventListener('input', calculateBoneAge);
    }
});
</script>

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
// 從 PHP 傳遞歷史記錄數據到 JavaScript
const heightWeightHistory = <?php echo json_encode($height_weight_records); ?>;
const patientBirthday = '<?php echo $selected_patient['birthday'] ?? ''; ?>';

// 台灣標準身高數據 - 百分位資料
const ageLabels = [0.0, 0.5, 1.0, 1.5, 2.0, 2.5, 3.0, 3.5, 4.0, 4.5, 5.0, 5.5, 6.0, 6.5, 7.0, 7.5, 8.0, 8.5, 9.0, 9.5, 10.0, 10.5, 11.0, 11.5, 12.0, 12.5, 13.0, 13.5, 14.0, 14.5, 15.0, 15.5, 16.0, 16.5, 17.0, 17.5, 18.0, 18.5];

// 男生百分位數據 (7條線)
const malePercentiles = {
    p97: [51.8, 69.5, 78.0, 84.6, 90.1, 93.9, 97.9, 101.6, 105.1, 108.5, 111.7, 114.8, 117.8, 120.8, 123.8, 126.9, 129.8, 132.7, 135.4, 138.0, 140.4, 142.8, 145.8, 148.8, 151.9, 155.0, 159.3, 163.6, 168.1, 172.5, 175.6, 178.7, 180.3, 181.9, 182.5, 182.6, 182.8],
    p85: [49.0, 66.7, 74.9, 81.2, 86.4, 90.0, 93.8, 97.3, 100.6, 103.8, 106.8, 109.7, 112.5, 115.3, 118.1, 121.0, 123.7, 126.4, 128.9, 131.3, 133.5, 135.7, 138.5, 141.3, 144.2, 147.1, 151.1, 155.1, 159.3, 163.4, 166.2, 169.0, 170.4, 171.8, 172.3, 172.4, 172.6],
    p75: [47.9, 65.4, 73.4, 79.5, 84.6, 88.1, 91.8, 95.2, 98.4, 101.5, 104.4, 107.2, 109.9, 112.6, 115.3, 118.1, 120.7, 123.3, 125.7, 128.0, 130.1, 132.2, 134.9, 137.6, 140.4, 143.2, 147.1, 150.9, 154.9, 158.8, 161.5, 164.2, 165.5, 166.8, 167.3, 167.4, 167.6],
    p50: [46.3, 63.6, 71.3, 77.2, 82.1, 85.5, 89.1, 92.4, 95.4, 98.4, 101.2, 103.9, 106.5, 109.2, 111.8, 114.5, 117.0, 119.5, 121.8, 124.0, 126.0, 128.0, 130.5, 133.0, 135.6, 138.2, 141.9, 145.5, 149.3, 153.0, 155.5, 158.0, 159.3, 160.5, 160.9, 161.0, 161.5],
    p25: [44.7, 61.8, 69.2, 74.8, 79.6, 83.0, 86.6, 89.9, 93.0, 96.0, 98.8, 101.5, 104.1, 106.7, 109.2, 111.8, 114.2, 116.6, 118.8, 120.9, 122.8, 124.7, 127.0, 129.3, 131.7, 134.1, 137.7, 141.3, 145.1, 148.8, 151.3, 153.8, 154.9, 156.0, 156.4, 156.5, 156.7],
    p15: [43.2, 60.1, 67.4, 72.9, 77.6, 80.9, 84.4, 87.6, 90.6, 93.5, 96.2, 98.8, 101.3, 103.8, 106.2, 108.7, 111.0, 113.3, 115.4, 117.4, 119.2, 121.0, 123.2, 125.4, 127.7, 130.0, 133.5, 137.0, 140.7, 144.3, 146.7, 149.1, 150.1, 151.1, 151.5, 151.6, 151.8],
    p3: [40.8, 57.1, 64.2, 69.5, 74.0, 77.1, 80.4, 83.4, 86.2, 89.0, 91.5, 94.0, 96.3, 98.7, 101.0, 103.4, 105.6, 107.8, 109.8, 111.7, 113.4, 115.1, 117.2, 119.3, 121.5, 123.7, 127.0, 130.3, 133.8, 137.2, 139.4, 141.6, 142.5, 143.4, 143.7, 143.8, 144.0]
};

// 女生百分位數據 (7條線)
const femalePercentiles = {
    p97: [51.7, 68.9, 77.6, 84.7, 90.7, 94.9, 99.3, 103.4, 107.2, 110.8, 114.2, 117.4, 120.4, 123.4, 126.4, 129.4, 132.4, 135.4, 138.2, 140.9, 144.3, 147.6, 151.6, 155.5, 158.9, 162.3, 165.4, 168.5, 170.4, 172.3, 173.1, 173.9, 174.0, 174.1, 174.5, 174.6, 174.8],
    p85: [48.8, 65.6, 73.8, 80.3, 85.8, 89.7, 93.8, 97.6, 101.1, 104.4, 107.5, 110.4, 113.2, 116.0, 118.8, 121.6, 124.4, 127.2, 129.8, 132.3, 135.4, 138.5, 142.1, 145.6, 148.7, 151.8, 154.6, 157.4, 159.0, 160.6, 161.2, 161.8, 161.9, 162.8, 162.3, 162.4, 162.6],
    p75: [47.6, 64.0, 72.0, 78.3, 83.6, 87.4, 91.4, 95.1, 98.5, 101.7, 104.7, 107.5, 110.2, 112.9, 115.6, 118.3, 121.0, 123.7, 126.2, 128.6, 131.6, 134.5, 138.0, 141.4, 144.4, 147.4, 150.0, 152.6, 154.0, 155.4, 156.0, 156.6, 156.7, 156.8, 157.3, 157.4, 157.6],
    p50: [45.6, 61.5, 69.2, 75.2, 80.3, 84.0, 87.9, 91.4, 94.6, 97.6, 100.5, 103.0, 105.5, 108.1, 110.6, 113.1, 115.7, 118.3, 120.7, 123.0, 125.8, 128.5, 131.8, 135.0, 137.9, 140.8, 143.2, 143.5, 143.8, 144.0, 144.5, 145.0, 145.1, 145.5, 145.9, 146.0, 146.1],
    p25: [43.6, 60.6, 67.9, 73.4, 78.0, 81.3, 84.8, 88.1, 91.2, 94.2, 97.0, 99.7, 102.2, 104.7, 107.1, 109.5, 111.9, 114.3, 116.5, 118.6, 121.2, 123.8, 127.0, 130.2, 133.0, 135.8, 138.0, 140.2, 141.2, 142.2, 142.6, 143.0, 143.1, 144.0, 144.4, 144.5, 144.7],
    p15: [42.2, 58.9, 66.0, 71.3, 75.8, 79.0, 82.4, 85.6, 88.6, 91.5, 94.2, 96.8, 99.2, 101.6, 103.9, 106.2, 108.5, 110.8, 112.9, 114.9, 117.4, 119.9, 123.0, 126.1, 128.8, 131.5, 133.6, 135.7, 136.6, 137.5, 137.9, 138.3, 138.4, 141.1, 141.5, 141.6, 141.8],
    p3: [39.9, 55.8, 62.7, 67.8, 72.1, 75.1, 78.4, 81.5, 84.4, 87.2, 89.8, 92.2, 94.5, 96.8, 99.0, 101.2, 103.4, 105.6, 107.6, 109.5, 111.8, 114.1, 117.0, 119.9, 122.4, 124.9, 126.8, 128.7, 129.5, 130.3, 130.6, 130.9, 131.0, 133.4, 133.7, 133.8, 134.0]
};

// 初始化身高曲線圖
function initHeightChart() {
    const ctx = document.getElementById('heightChart');
    if (!ctx) {
        console.log('Canvas element not found');
        return;
    }
    if (typeof Chart === 'undefined') {
        console.log('Chart.js not loaded yet');
        return;
    }

    console.log('Initializing height chart...');

    // 如果已經有圖表實例，先销毀它
    if (window.heightChart) {
        try {
            if (typeof window.heightChart.destroy === 'function') {
                window.heightChart.destroy();
                console.log('Previous chart destroyed');
            }
        } catch (e) {
            console.log('Chart destroy error:', e);
        }
        window.heightChart = null;
    }

    // 定義每條線的顏色
    const femaleColors = {
        p97: '#A29BFE',    // 淺紫色
        p85: '#6C5CE7',    // 紫色
        p75: '#0984E3',    // 藍色
        p50: '#00B894',    // 綠色 (50th percentile 較醒目)
        p25: '#E17055',    // 橙紅色
        p15: '#FDCB6E',    // 黃色
        p3: '#FD79A8'      // 粉紅色
    };

    const maleColors = {
        p97: '#A29BFE',    // 淺紫色
        p85: '#6C5CE7',    // 紫色
        p75: '#45B7D1',    // 藍色
        p50: '#4ECDC4',    // 青色 (50th percentile 較醒目)
        p25: '#FFB347',    // 黃橙色
        p15: '#FF8E53',    // 橙色
        p3: '#FF6B6B'      // 紅色
    };

    // 獲取病患性別
    const patientGender = document.getElementById('gender')?.value || '';
    console.log('Patient gender:', patientGender);

    // 創建數據集
    const datasets = [];

    // 根據性別顯示相應的百分位線
    if (patientGender === '男' || patientGender === '') {
        // 男生百分位線
        Object.keys(malePercentiles).forEach(percentile => {
            const data = malePercentiles[percentile].map((height, index) => ({
                x: ageLabels[index],
                y: height
            }));

            datasets.push({
                label: `男生 ${percentile.replace('p', '')}%`,
                data: data,
                borderColor: maleColors[percentile],
                backgroundColor: maleColors[percentile] + '20',
                borderWidth: percentile === 'p50' ? 3 : 2,
                tension: 0.4,
                pointRadius: 0,
                pointHoverRadius: 4,
                fill: false
            });
        });
        console.log('Added male percentile curves');
    }

    if (patientGender === '女' || patientGender === '') {
        // 女生百分位線
        Object.keys(femalePercentiles).forEach(percentile => {
            const data = femalePercentiles[percentile].map((height, index) => ({
                x: ageLabels[index],
                y: height
            }));

            datasets.push({
                label: `女生 ${percentile.replace('p', '')}%`,
                data: data,
                borderColor: femaleColors[percentile],
                backgroundColor: femaleColors[percentile] + '20',
                borderWidth: percentile === 'p50' ? 3 : 2,
                //borderDash: percentile === 'p50' ? [] : [5, 5], // 50th 實線，其他虛線
                tension: 0.4,
                pointRadius: 0,
                pointHoverRadius: 4,
                fill: false
            });
        });
        console.log('Added female percentile curves');
    }

    // 獲取目前身高和年齡數據
    const currentHeightInput = document.getElementById('current_height');
    const physiologicalAgeInput = document.getElementById('physiological_age');

    let currentHeight = 0;
    let physiologicalAge = 0;

    if (currentHeightInput && currentHeightInput.value) {
        currentHeight = parseFloat(currentHeightInput.value);
    }

    if (physiologicalAgeInput && physiologicalAgeInput.value) {
        // 移除「歲」字並轉換為數字
        const ageStr = physiologicalAgeInput.value.toString().replace('歲', '').replace('歳', '').trim();
        physiologicalAge = parseFloat(ageStr);
    }

    console.log('Current Height:', currentHeight, 'Age:', physiologicalAge); // 調試用

    // 計算年齡的輔助函數
    function calculateAge(birthday, targetDate) {
        const birth = new Date(birthday);
        const target = new Date(targetDate);
        const diffMs = target - birth;
        const ageYears = diffMs / (1000 * 60 * 60 * 24 * 365.25);
        return ageYears;
    }

    // 繪製歷史身高體重記錄曲線
    if (heightWeightHistory && heightWeightHistory.length > 0 && patientBirthday) {
        const historyData = heightWeightHistory.map(record => {
            const age = calculateAge(patientBirthday, record.record_date);
            return {
                x: age,
                y: parseFloat(record.height)
            };
        });

        datasets.push({
            label: '歷史身高記錄',
            data: historyData,
            backgroundColor: '#10B981',
            borderColor: '#10B981',
            borderWidth: 3,
            pointRadius: 6,
            pointHoverRadius: 8,
            pointStyle: 'circle',
            showLine: true,
            fill: false,
            order: 1,
            tension: 0.3
        });
        console.log('Added height history with', historyData.length, 'records');
    }

    // 如果有目前身高和年齡數據，在圖表上標記
    if (currentHeight > 0 && physiologicalAge > 0) {
        datasets.push({
            label: '目前身高',
            data: [{
                x: physiologicalAge,
                y: currentHeight
            }],
            backgroundColor: '#FFD700',
            borderColor: '#FF8C00',
            borderWidth: 5,
            pointRadius: 10,
            pointHoverRadius: 15,
            pointStyle: 'circle',
            showLine: false,
            fill: false,
            order: 0, // 確保在最上層顯示
            tension: 0
        });
        console.log('Added current height marker at:', currentHeight, physiologicalAge); // 調試用
    }

    try {
        // 儲存圖表實例以便後續更新
        window.heightChart = new Chart(ctx.getContext('2d'), {
        type: 'line',
        data: {
            datasets: datasets
        },
        options: {
            responsive: true,
            interaction: {
                mode: 'nearest',
                intersect: false
            },
            scales: {
                x: {
                    type: 'linear',
                    position: 'bottom',
                    title: {
                        display: true,
                        text: '年齡（歲）'
                    },
                    min: 0,
                    max: 18,
                    ticks: {
                        stepSize: 1
                    }
                },
                y: {
                    title: {
                        display: true,
                        text: '身高（cm）'
                    },
                    min: 40,
                    max: 190,
                    ticks: {
                        stepSize: 10
                    }
                }
            },
            plugins: {
                tooltip: {
                    callbacks: {
                        label: function(ctx) {
                            const age = ctx.parsed.x;
                            const height = ctx.parsed.y;
                            return ctx.dataset.label + ': 年齡 ' + age.toFixed(1) + '歲, 身高 ' + height.toFixed(1) + 'cm';
                        }
                    }
                },
                legend: {
                    display: true,
                    position: 'right',
                    labels: {
                        usePointStyle: true,
                        padding: 15,
                        font: {
                            size: 11
                        },
                        filter: function(item) {
                            // 隐藏目前身高點在圖例中，因為它已經很明顯了
                            return item.text !== '目前身高';
                        }
                    }
                }
            }
        }
    });
        console.log('Chart initialized successfully');

        // 更新性別圖例
        updateGenderLegend();

        // 初始化後立即更新目前身高標記
        setTimeout(() => {
            updateChartCurrentHeight();
        }, 100);

    } catch (e) {
        console.error('Error initializing chart:', e);
        window.heightChart = null;
    }
}

// 計算統計數據
function summaryStats(values) {
    const nums = values.filter(v => typeof v === 'number');
    if (nums.length === 0) return '無資料';
    const min = Math.min(...nums);
    const max = Math.max(...nums);
    const avg = nums.reduce((a,b)=>a+b,0)/nums.length;
    return `年齡範圍：${nums.length}個點，平均身高：${avg.toFixed(1)} cm，最低：${min.toFixed(1)} cm，最高：${max.toFixed(1)} cm`;
}

// 初始化統計數據顯示
function initStatsDisplay() {
    const maleStatsElement = document.getElementById('maleStatsDisplay');
    const femaleStatsElement = document.getElementById('femaleStatsDisplay');

    if (maleStatsElement) {
        maleStatsElement.textContent = summaryStats(malePercentiles.p50);
    }
    if (femaleStatsElement) {
        femaleStatsElement.textContent = summaryStats(femalePercentiles.p50);
    }
}

// 頁面載入時初始化圖表
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM loaded, waiting for Chart.js...');

    // 等待Chart.js載入完成
    let attempts = 0;
    const maxAttempts = 50; // 5秒最大等待時間

    function waitForChart() {
        attempts++;
        if (typeof Chart !== 'undefined') {
            console.log('Chart.js loaded, initializing chart...');
            initHeightChart();
            initStatsDisplay();
            setupEventListeners();
        } else if (attempts < maxAttempts) {
            setTimeout(waitForChart, 100);
        } else {
            console.error('Chart.js failed to load after 5 seconds');
        }
    }

    waitForChart();
});
</script>

<?php else: ?>
<!-- 医疗记录列表 -->
<div class="card">
    <div class="search-container">
        <form action="" method="get">
            <div class="form-row">
                <div class="form-group">
                    <label for="search">病歷號或姓名：</label>
                    <input type="text" name="search" id="search" placeholder="請輸入病歷號或姓名" value="<?php echo $_GET['search'] ?? ''; ?>" style="width:200px;">
                </div>
                <div class="form-group">
                    <label for="gender">性別：</label>
                    <select name="gender" id="gender" style="width:150px;">
                        <option value="">全部性別</option>
                        <option value="男" <?php echo (isset($_GET['gender']) && $_GET['gender'] == '男') ? 'selected' : ''; ?>>男</option>
                        <option value="女" <?php echo (isset($_GET['gender']) && $_GET['gender'] == '女') ? 'selected' : ''; ?>>女</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>&nbsp;</label>
                    <div>
                        <button type="submit">搜尋</button>
                        <a href="medicals.php" class="btn">重置</a>
                    </div>
                </div>
                <div class="form-group">
					<div class="action-buttons" style="margin-top: 30px;">
						<a href="medicals.php?action=add" class="add-order-btn"><i class="bi bi-arrow-left"></i> 新增看診記錄</a>
					</div>
                </div>				
            </div>
        </form>
    </div>

    <?php
    // 获取总记录数
    $sql = "SELECT COUNT(*) as total FROM medicals" . $search_condition;
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    $total_records = $row['total'];

    // 计算总页数
    $total_pages = ceil($total_records / $records_per_page);

    // 获取当前页的记录
    $sql = "SELECT mr.*,
                   (SELECT COUNT(*) FROM height_weight_records hwr WHERE hwr.medical_record_id = mr.id) as record_count
            FROM medicals mr" . $search_condition . "
            ORDER BY mr.created_at DESC
            LIMIT $offset, $records_per_page";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
    ?>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>病歷號</th>
                    <th>姓名</th>
                    <th>性別</th>
                    <th>預估骨齡</th>
                    <th>基因身高</th>
                    <th>身高體重記錄數</th>
                    <th>建立時間</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()) { ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['case_number']); ?></td>
                    <td><?php echo htmlspecialchars($row['member_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['gender']); ?></td>
                    <td><?php echo htmlspecialchars($row['estimated_bone_age']); ?>歲</td>
                    <td><?php echo $row['genetic_height'] ? htmlspecialchars($row['genetic_height']) . 'cm' : '未設定'; ?></td>
                    <td><?php echo $row['record_count']; ?>筆</td>
                    <td><?php echo date('Y-m-d H:i', strtotime($row['created_at'])); ?></td>
                    <td>
                        <a href="medicals.php?action=view&id=<?php echo $row['id']; ?>" class="btn btn-success">查看</a>
                        <a href="medicals.php?action=edit&id=<?php echo $row['id']; ?>" class="btn btn-info">編輯</a>
                        <a href="javascript:void(0);" onclick="deleteMedical(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars($row['member_name']); ?>')" class="btn btn-danger">刪除</a>
                    </td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>

    <?php if ($total_pages > 1) {
        // 构建分页URL
        $page_url = 'medicals.php?';
        foreach ($search_params as $param => $value) {
            $page_url .= $param . '=' . urlencode($value) . '&';
        }
    ?>
    <div class="pagination">
        <?php if ($page > 1) { ?>
        <a href="<?php echo $page_url; ?>page=<?php echo ($page - 1); ?>">&laquo; 上一頁</a>
        <?php } ?>

        <?php
        // 计算显示的页码范围
        $start_page = max(1, $page - 2);
        $end_page = min($total_pages, $page + 2);

        for ($i = $start_page; $i <= $end_page; $i++) {
            $active_class = ($i == $page) ? 'active' : '';
        ?>
        <a href="<?php echo $page_url; ?>page=<?php echo $i; ?>" class="<?php echo $active_class; ?>"><?php echo $i; ?></a>
        <?php } ?>

        <?php if ($page < $total_pages) { ?>
        <a href="<?php echo $page_url; ?>page=<?php echo ($page + 1); ?>">下一頁 &raquo;</a>
        <?php } ?>
    </div>
    <?php } ?>

    <?php } else { ?>
    <div class="alert">沒有找到醫療記錄</div>
    <?php } ?>
</div>

<script>
// 删除确认
function deleteMedical(id, patientName) {
    if (confirm("確定要刪除 " + patientName + " 的醫療記錄嗎？")) {
        window.location.href = "medicals.php?action=delete&id=" + id;
    }
}

// 添加行动画效果
document.addEventListener('DOMContentLoaded', function() {
    const rows = document.querySelectorAll('tbody tr');
    rows.forEach((row, index) => {
        row.style.opacity = '0';
        row.style.transform = 'translateY(20px)';
        setTimeout(() => {
            row.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
            row.style.opacity = '1';
            row.style.transform = 'translateY(0)';
        }, 100 * (index + 1));
    });
});
</script>
<?php endif; ?>

<?php include_once 'footer.php'; ?>