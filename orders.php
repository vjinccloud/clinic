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

// 处理添加订单
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $action == 'add') {
    $appointment_date = $_POST['appointment_date'] ?? '';
    $appointment_time = $_POST['appointment_time'] ?? '';
    $member_name = $_POST['member_name'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $birthday = $_POST['birthday'] ?? '';
    $doctor = $_POST['doctor'] ?? '';
    $appointment_type = $_POST['appointment_type'] ?? '';

    // 验证表单数据
    $errors = array();

    if (empty($appointment_date)) {
        $errors[] = "預約日期不能為空";
    }

    if (empty($appointment_time)) {
        $errors[] = "預約時間不能為空";
    }

    if (empty($member_name)) {
        $errors[] = "會員姓名不能為空";
    }

    if (empty($gender)) {
        $errors[] = "性別不能為空";
    }

    if (empty($birthday)) {
        $errors[] = "生日不能為空";
    }

    if (empty($doctor)) {
        $errors[] = "看診醫生不能為空";
    }

    if (empty($appointment_type)) {
        $errors[] = "預約類型不能為空";
    }

    // 计算生理年齡
    $age = '';
    if (!empty($birthday)) {
        $birth_date = new DateTime($birthday);
        $today = new DateTime();
        $age = $birth_date->diff($today)->y;
    }

    if (empty($errors)) {
        // 生成病歷號：生日年月日格式 (YYYYMMDD)
        $case_number = '';
        if (!empty($birthday)) {
            $birth_date = new DateTime($birthday);
            $case_number = $birth_date->format('Ymd');
        }

        // 檢查病患是否存在，如果不存在則自動建立
        $patient_id = null;
        if (!empty($case_number)) {
            // 先檢查病患是否已存在
            $check_patient_sql = "SELECT id FROM patients WHERE case_number = '" . safe_value($conn, $case_number) . "'";
            $patient_result = $conn->query($check_patient_sql);

            if ($patient_result->num_rows > 0) {
                // 病患已存在，取得 patient_id
                $patient_row = $patient_result->fetch_assoc();
                $patient_id = $patient_row['id'];
                $patient_created_msg = "使用現有病患資料";
            } else {
                // 病患不存在，自動建立新病患資料
                $insert_patient_sql = "INSERT INTO patients (case_number, member_name, gender, birthday, physiological_age) VALUES (
                    '" . safe_value($conn, $case_number) . "',
                    '" . safe_value($conn, $member_name) . "',
                    '" . safe_value($conn, $gender) . "',
                    '" . safe_value($conn, $birthday) . "',
                    '" . safe_value($conn, $age) . "'
                )";

                if ($conn->query($insert_patient_sql)) {
                    $patient_id = $conn->insert_id;
                    $patient_created_msg = "已自動建立新病患資料";
                } else {
                    $_SESSION['error_msg'] = "自動建立病患資料失敗：" . $conn->error;
                    $errors[] = "自動建立病患資料失敗";
                }
            }
        }

        // 如果病患資料處理成功，繼續插入預約訂單
        if (empty($errors) && !empty($patient_id)) {
            // 生成預約單號：年月日流水號 (YYYYMMDD0001)
            $order_date_prefix = date('Ymd');

            // 查詢當天已有的最大流水號
            $order_number_sql = "SELECT MAX(CAST(RIGHT(order_number, 4) AS UNSIGNED)) as max_sequence
                                FROM orders
                                WHERE order_number LIKE '" . $order_date_prefix . "%'";
            $order_result = $conn->query($order_number_sql);

            $next_sequence = 1;
            if ($order_result && $order_result->num_rows > 0) {
                $order_row = $order_result->fetch_assoc();
                if ($order_row['max_sequence'] !== null) {
                    $next_sequence = $order_row['max_sequence'] + 1;
                }
            }

            // 格式化為4位數流水號
            $order_number = $order_date_prefix . sprintf('%04d', $next_sequence);

            // 插入订单，包含 order_number, case_number 和 patient_id
            $sql = "INSERT INTO orders (order_number, appointment_date, appointment_time, member_name, gender, birthday, physiological_age, doctor, appointment_type, case_number, patient_id) VALUES (
                '" . safe_value($conn, $order_number) . "',
                '" . safe_value($conn, $appointment_date) . "',
                '" . safe_value($conn, $appointment_time) . "',
                '" . safe_value($conn, $member_name) . "',
                '" . safe_value($conn, $gender) . "',
                '" . safe_value($conn, $birthday) . "',
                '" . safe_value($conn, $age) . "',
                '" . safe_value($conn, $doctor) . "',
                '" . safe_value($conn, $appointment_type) . "',
                '" . safe_value($conn, $case_number) . "',
                " . (int)$patient_id . "
            )";

            if ($conn->query($sql)) {
                $_SESSION['success_msg'] = "預約資料添加成功！(" . $patient_created_msg . ")";
                header("Location: orders.php");
                exit();
            } else {
                $_SESSION['error_msg'] = "預約資料添加失敗：" . $conn->error;
            }
        }
    } else {
        $_SESSION['error_msg'] = implode("<br>", $errors);
    }
}

// 处理编辑订单
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $action == 'edit') {
    $id = (int)$_POST['id'];
    $appointment_date = $_POST['appointment_date'] ?? '';
    $appointment_time = $_POST['appointment_time'] ?? '';
    $member_name = $_POST['member_name'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $birthday = $_POST['birthday'] ?? '';
    $doctor = $_POST['doctor'] ?? '';
    $appointment_type = $_POST['appointment_type'] ?? '';

    // 验证表单数据
    $errors = array();

    if (empty($appointment_date)) {
        $errors[] = "預約日期不能為空";
    }

    if (empty($appointment_time)) {
        $errors[] = "預約時間不能為空";
    }

    if (empty($member_name)) {
        $errors[] = "會員姓名不能為空";
    }

    if (empty($gender)) {
        $errors[] = "性別不能為空";
    }

    if (empty($birthday)) {
        $errors[] = "生日不能為空";
    }

    if (empty($doctor)) {
        $errors[] = "看診醫生不能為空";
    }

    if (empty($appointment_type)) {
        $errors[] = "預約類型不能為空";
    }

    // 计算生理年龄
    $age = '';
    if (!empty($birthday)) {
        $birth_date = new DateTime($birthday);
        $today = new DateTime();
        $age = $birth_date->diff($today)->y;
    }

    if (empty($errors)) {
        // 生成病歷號：生日年月日格式 (YYYYMMDD)
        $case_number = '';
        if (!empty($birthday)) {
            $birth_date = new DateTime($birthday);
            $case_number = $birth_date->format('Ymd');
        }

        // 檢查病患是否存在，如果不存在則自動建立
        $patient_id = null;
        if (!empty($case_number)) {
            // 先檢查病患是否已存在
            $check_patient_sql = "SELECT id FROM patients WHERE case_number = '" . safe_value($conn, $case_number) . "'";
            $patient_result = $conn->query($check_patient_sql);

            if ($patient_result->num_rows > 0) {
                // 病患已存在，取得 patient_id 並更新病患資料
                $patient_row = $patient_result->fetch_assoc();
                $patient_id = $patient_row['id'];

                // 更新病患資料以保持同步
                $update_patient_sql = "UPDATE patients SET
                    member_name = '" . safe_value($conn, $member_name) . "',
                    gender = '" . safe_value($conn, $gender) . "',
                    birthday = '" . safe_value($conn, $birthday) . "',
                    physiological_age = '" . safe_value($conn, $age) . "'
                    WHERE id = " . (int)$patient_id;

                if ($conn->query($update_patient_sql)) {
                    $patient_updated_msg = "已同步更新病患資料";
                } else {
                    $patient_updated_msg = "病患資料同步失敗";
                }
            } else {
                // 病患不存在，自動建立新病患資料
                $insert_patient_sql = "INSERT INTO patients (case_number, member_name, gender, birthday, physiological_age) VALUES (
                    '" . safe_value($conn, $case_number) . "',
                    '" . safe_value($conn, $member_name) . "',
                    '" . safe_value($conn, $gender) . "',
                    '" . safe_value($conn, $birthday) . "',
                    '" . safe_value($conn, $age) . "'
                )";

                if ($conn->query($insert_patient_sql)) {
                    $patient_id = $conn->insert_id;
                    $patient_updated_msg = "已自動建立新病患資料";
                } else {
                    $_SESSION['error_msg'] = "自動建立病患資料失敗：" . $conn->error;
                    $errors[] = "自動建立病患資料失敗";
                }
            }
        }

        // 如果病患資料處理成功，繼續更新預約訂單
        if (empty($errors) && !empty($patient_id)) {
            // 更新订单，包含 case_number 和 patient_id
            $sql = "UPDATE orders SET
                appointment_date = '" . safe_value($conn, $appointment_date) . "',
                appointment_time = '" . safe_value($conn, $appointment_time) . "',
                member_name = '" . safe_value($conn, $member_name) . "',
                gender = '" . safe_value($conn, $gender) . "',
                birthday = '" . safe_value($conn, $birthday) . "',
                physiological_age = '" . safe_value($conn, $age) . "',
                doctor = '" . safe_value($conn, $doctor) . "',
                appointment_type = '" . safe_value($conn, $appointment_type) . "',
                case_number = '" . safe_value($conn, $case_number) . "',
                patient_id = " . (int)$patient_id . "
                WHERE id = $id";

            if ($conn->query($sql)) {
                $_SESSION['success_msg'] = "預約資料更新成功！(" . $patient_updated_msg . ")";
                header("Location: orders.php");
                exit();
            } else {
                $_SESSION['error_msg'] = "預約資料更新失敗：" . $conn->error;
            }
        }
    } else {
        $_SESSION['error_msg'] = implode("<br>", $errors);
    }
}

// 处理删除订单
if ($action == 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    // 删除订单
    $sql = "DELETE FROM orders WHERE id = $id";
    
    if ($conn->query($sql)) {
        $_SESSION['success_msg'] = "订单删除成功！";
    } else {
        $_SESSION['error_msg'] = "订单删除失败：" . $conn->error;
    }
    
    header("Location: orders.php");
    exit();
}

// 构建搜索条件
$search_condition = '';
$search_params = array();
$where_conditions = array();

// 時間範圍搜尋
if (isset($_GET['search_date_from']) && !empty($_GET['search_date_from'])) {
    $date_from = safe_value($conn, $_GET['search_date_from']);
    $where_conditions[] = "appointment_date >= '$date_from'";
    $search_params['search_date_from'] = $_GET['search_date_from'];
}

if (isset($_GET['search_date_to']) && !empty($_GET['search_date_to'])) {
    $date_to = safe_value($conn, $_GET['search_date_to']);
    $where_conditions[] = "appointment_date <= '$date_to'";
    $search_params['search_date_to'] = $_GET['search_date_to'];
}

// 會員姓名搜尋
if (isset($_GET['search_member_name']) && !empty($_GET['search_member_name'])) {
    $member_name = safe_value($conn, $_GET['search_member_name']);
    $where_conditions[] = "member_name LIKE '%$member_name%'";
    $search_params['search_member_name'] = $_GET['search_member_name'];
}

// 性別搜尋
if (isset($_GET['search_gender']) && !empty($_GET['search_gender'])) {
    $gender = safe_value($conn, $_GET['search_gender']);
    $where_conditions[] = "gender = '$gender'";
    $search_params['search_gender'] = $_GET['search_gender'];
}

// 生理年齡範圍搜尋
if (isset($_GET['search_age_from']) && !empty($_GET['search_age_from'])) {
    $age_from = (int)$_GET['search_age_from'];
    $where_conditions[] = "physiological_age >= $age_from";
    $search_params['search_age_from'] = $_GET['search_age_from'];
}

if (isset($_GET['search_age_to']) && !empty($_GET['search_age_to'])) {
    $age_to = (int)$_GET['search_age_to'];
    $where_conditions[] = "physiological_age <= $age_to";
    $search_params['search_age_to'] = $_GET['search_age_to'];
}

// 看診醫生搜尋
if (isset($_GET['search_doctor']) && !empty($_GET['search_doctor'])) {
    $doctor = safe_value($conn, $_GET['search_doctor']);
    $where_conditions[] = "doctor = '$doctor'";
    $search_params['search_doctor'] = $_GET['search_doctor'];
}

// 預約類型搜尋
if (isset($_GET['search_appointment_type']) && !empty($_GET['search_appointment_type'])) {
    $appointment_type = safe_value($conn, $_GET['search_appointment_type']);
    $where_conditions[] = "appointment_type = '$appointment_type'";
    $search_params['search_appointment_type'] = $_GET['search_appointment_type'];
}

// 病例號搜尋 (基於生日格式)
if (isset($_GET['search_case_number']) && !empty($_GET['search_case_number'])) {
    $case_number = safe_value($conn, $_GET['search_case_number']);
    // 假設病例號是生日的YYYYMMDD格式，轉換為日期格式進行搜尋
    if (preg_match('/^\d{8}$/', $case_number)) {
        $year = substr($case_number, 0, 4);
        $month = substr($case_number, 4, 2);
        $day = substr($case_number, 6, 2);
        $birthday_search = "$year-$month-$day";
        $where_conditions[] = "case_number = '$case_number'";
        $search_params['search_case_number'] = $_GET['search_case_number'];
    }
}

// 組合所有搜尋條件
if (!empty($where_conditions)) {
    $search_condition = " WHERE " . implode(" AND ", $where_conditions);
}

// 包含头部文件
include_once 'header.php';
?>

<style>
.form-row {
    display: flex;
    gap: 100px;
    margin-bottom: 15px;
}

.form-row .form-group {
    flex: 0;
    margin-bottom: 0;
}

.form-row .form-group1 {
    flex: 1;
    margin-bottom: 0;
}

.form-actions {
    margin-top: 20px;
    display: flex;
    gap: 10px;
}

.search-container-enhanced {
    background: #e9f4ff;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 25px;
    border: 1px solid #b3d9ff;
}

.search-title-enhanced {
    color: #0066cc;
    margin-bottom: 20px;
    font-size: 18px;
    font-weight: bold;
}

.search-row-enhanced {
    display: flex;
    gap: 15px;
    margin-bottom: 15px;
    flex-wrap: wrap;
}

.search-field-enhanced {
    flex: 1;
    min-width: 180px;
}

.search-field-enhanced label {
    display: block;
    margin-bottom: 5px;
    font-weight: bold;
    color: #333;
}

.search-field-enhanced input,
.search-field-enhanced select {
    width: 100%;
    padding: 8px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 14px;
}

.date-range-enhanced {
    display: flex;
    gap: 10px;
    align-items: center;
}

.date-range-enhanced input {
    flex: 1;
}

.age-range-enhanced {
    display: flex;
    gap: 10px;
    align-items: center;
}

.age-range-enhanced input {
    flex: 1;
}

.search-buttons-enhanced {
    display: flex;
    gap: 10px;
    margin-top: 20px;
}

.search-btn-enhanced {
    background-color: #28a745;
    color: white;
    padding: 10px 20px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 14px;
}

.search-btn-enhanced:hover {
    background-color: #218838;
}

.clear-btn-enhanced {
    background-color: #6c757d;
    color: white;
    padding: 10px 20px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 14px;
}

.clear-btn-enhanced:hover {
    background-color: #545b62;
}

@media (max-width: 1024px) {
    .form-row {
        flex-wrap: wrap;
    }

    .form-row .form-group {
        flex: 0 0 calc(50% - 10px);
    }

    .search-row-enhanced {
        flex-wrap: wrap;
    }

    .search-field-enhanced {
        flex: 0 0 calc(50% - 7.5px);
        min-width: 150px;
    }
}

@media (max-width: 768px) {
    .form-row {
        flex-direction: column;
        gap: 0;
    }

    .form-row .form-group {
        margin-bottom: 15px;
        flex: none;
    }

    .search-row-enhanced {
        flex-direction: column;
        gap: 0;
    }

    .search-field-enhanced {
        margin-bottom: 15px;
        flex: none;
        min-width: unset;
    }

    .search-buttons-enhanced {
        flex-direction: column;
    }
}
</style>

<?php if ($action == 'add'): ?>
<!-- 添加订单表单 -->
<div class="card">
    <form action="orders.php?action=add" method="post">
        <div class="form-row">
            <div class="form-group">
                <label for="appointment_date">時間（日期）：</label>
                <input type="date" id="appointment_date" name="appointment_date" required value="<?php echo $_POST['appointment_date'] ?? date('Y-m-d'); ?>" style="width:150px; height:40px; font-size:18px;">
            </div>
            <div class="form-group">
                <label for="appointment_time">時間（時段）：</label>
                <select id="appointment_time" name="appointment_time" required style="width:150px;">
                    <option value="">請選擇時段</option>
                    <option value="早上" <?php echo (isset($_POST['appointment_time']) && $_POST['appointment_time'] == '早上') ? 'selected' : ''; ?>>早上</option>
                    <option value="下午" <?php echo (isset($_POST['appointment_time']) && $_POST['appointment_time'] == '下午') ? 'selected' : ''; ?>>下午</option>
                </select>
            </div>
            <div class="form-group">
                <label for="birthday">生日：</label>
                <input type="date" id="birthday" name="birthday" required value="<?php echo $_POST['birthday'] ?? ''; ?>" onchange="calculateAge(); searchPatientByBirthday();" style="width:150px; height:40px; font-size:18px;">
            </div>			
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="member_name">會員姓名：</label>
                <input type="text" id="member_name" name="member_name" required value="<?php echo $_POST['member_name'] ?? ''; ?>" style="width:200px;">
            </div>		
            <div class="form-group">
                <label for="gender">性別：</label>
                <select id="gender" name="gender" required style="width:150px;">
                    <option value="">請選擇性別</option>
                    <option value="男" <?php echo (isset($_POST['gender']) && $_POST['gender'] == '男') ? 'selected' : ''; ?>>男</option>
                    <option value="女" <?php echo (isset($_POST['gender']) && $_POST['gender'] == '女') ? 'selected' : ''; ?>>女</option>
                </select>
            </div>
            <div class="form-group">
                <label for="physiological_age">生理年齡：</label>
                <input type="text" id="physiological_age" name="physiological_age" readonly style="width:150px;">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="doctor">看診醫生：</label>
                <select id="doctor" name="doctor" required style="width:150px;">
                    <option value="">請選擇醫生</option>
                    <option value="黃仁智院長" <?php echo (isset($_POST['doctor']) && $_POST['doctor'] == '黃仁智院長') ? 'selected' : ''; ?>>黃仁智院長</option>
                </select>
            </div>
            <div class="form-group">
                <label for="appointment_type">預約類型：</label>
                <select id="appointment_type" name="appointment_type" required style="width:160px;">
                    <option value="">請選擇預約類型</option>
                    <option value="初診" <?php echo (isset($_POST['appointment_type']) && $_POST['appointment_type'] == '初診') ? 'selected' : ''; ?>>初診</option>
                    <option value="複診" <?php echo (isset($_POST['appointment_type']) && $_POST['appointment_type'] == '複診') ? 'selected' : ''; ?>>複診</option>
                </select>
            </div>
            <div class="form-group">
                <!-- 空白欄位保持對齊 -->
            </div>
        </div>

        <div class="form-actions">
            <button type="submit">新增預約資料</button>
            <a href="orders.php" class="btn">取消</a>
        </div>
    </form>
</div>

<script>
function calculateAge() {
    const birthday = document.getElementById('birthday').value;
    if (birthday) {
        const birthDate = new Date(birthday);
        const today = new Date();
        let age = today.getFullYear() - birthDate.getFullYear();
        const monthDiff = today.getMonth() - birthDate.getMonth();

        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
            age--;
        }

        document.getElementById('physiological_age').value = age + '歲';
    }
}

// 通过生日搜索病患资料并自动填充
function searchPatientByBirthday() {
    const birthday = document.getElementById('birthday').value; //.replace("-", "").replace("-", "");
    //debugger;
    if (birthday) {
        fetch('search_patient.php', {
			method: 'POST',
			headers: {
				'Content-Type': 'application/json',
			},
			body: JSON.stringify({ birthday: birthday })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success && data.patient) {
                document.getElementById('member_name').value = data.patient.member_name || '';
                document.getElementById('gender').value = data.patient.gender || '';
                alert('找到現有病患資料，已自動填入姓名和性別');
            }
        })
        .catch(error => {
            console.log('搜索病患資料失敗:', error);
        });
    }

}

// 页面加载时计算年龄
document.addEventListener('DOMContentLoaded', function() {
    calculateAge();
});
</script>

<?php elseif ($action == 'edit' && isset($_GET['id'])): ?>
<!-- 编辑订单表单 -->
<?php
$id = (int)$_GET['id'];
$sql = "SELECT * FROM orders WHERE id = $id";
$result = $conn->query($sql);

if ($result->num_rows == 1) {
    $order = $result->fetch_assoc();
?>
<div class="card">
    <h2>編輯預約資料</h2>
    <form action="orders.php?action=edit" method="post">
        <input type="hidden" name="id" value="<?php echo $order['id']; ?>">
        <div class="form-row">
            <div class="form-group">
                <label for="appointment_date">時間（日期）：</label>
                <input type="date" id="appointment_date" name="appointment_date" required value="<?php echo $order['appointment_date'] ?? ''; ?>" style="width:150px; height:40px; font-size:18px;">
            </div>
            <div class="form-group">
                <label for="appointment_time">時間（時段）：</label>
                <select id="appointment_time" name="appointment_time" required style="width:150px;">
                    <option value="">請選擇時段</option>
                    <option value="早上" <?php echo (isset($order['appointment_time']) && $order['appointment_time'] == '早上') ? 'selected' : ''; ?>>早上</option>
                    <option value="下午" <?php echo (isset($order['appointment_time']) && $order['appointment_time'] == '下午') ? 'selected' : ''; ?>>下午</option>
                </select>
            </div>
            <div class="form-group">
                <label for="member_name">會員姓名：</label>
                <input type="text" id="member_name" name="member_name" required value="<?php echo $order['member_name'] ?? ''; ?>" style="width:200px;">
            </div>
        </div>		

        <div class="form-row">
            <div class="form-group">
                <label for="gender">性別：</label>
                <select id="gender" name="gender" required style="width:150px;">
                    <option value="">請選擇性別</option>
                    <option value="男" <?php echo ($order['gender'] == '男') ? 'selected' : ''; ?>>男</option>
                    <option value="女" <?php echo ($order['gender'] == '女') ? 'selected' : ''; ?>>女</option>
                </select>
            </div>
            <div class="form-group">
                <label for="birthday">生日：</label>
                <input type="date" id="birthday" name="birthday" required value="<?php echo htmlspecialchars($order['birthday']); ?>" onchange="calculateAge()" style="width:150px; height:40px; font-size:18px;">
            </div>
            <div class="form-group">
                <label for="physiological_age">生理年齡：</label>
                <input type="text" id="physiological_age" name="physiological_age" readonly value="<?php echo htmlspecialchars($order['physiological_age']); ?>歲" style="width:150px;">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="doctor">看診醫生：</label>
                <select id="doctor" name="doctor" required style="width:150px;">
                    <option value="">請選擇醫生</option>
                    <option value="黃仁智院長" <?php echo ($order['doctor'] == '黃仁智院長') ? 'selected' : ''; ?>>黃仁智院長</option>
                </select>
            </div>
            <div class="form-group">
                <label for="appointment_type">預約類型：</label>
                <select id="appointment_type" name="appointment_type" required style="width:150px;">
                    <option value="">請選擇預約類型</option>
                    <option value="初診" <?php echo ($order['appointment_type'] == '初診') ? 'selected' : ''; ?>>初診</option>
                    <option value="複診" <?php echo ($order['appointment_type'] == '複診') ? 'selected' : ''; ?>>複診</option>
                    <option value="取消" <?php echo ($order['appointment_type'] == '取消') ? 'selected' : ''; ?>>取消</option>
                </select>
            </div>
            <div class="form-group">
                <!-- 空白欄位保持對齊 -->
            </div>
        </div>

        <div class="form-actions">
            <button type="submit">更新預約資料</button>
            <a href="orders.php" class="btn">取消</a>
        </div>
    </form>
</div>

<script>
function calculateAge() {
    const birthday = document.getElementById('birthday').value;
    if (birthday) {
        const birthDate = new Date(birthday);
        const today = new Date();
        let age = today.getFullYear() - birthDate.getFullYear();
        const monthDiff = today.getMonth() - birthDate.getMonth();

        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
            age--;
        }

        document.getElementById('physiological_age').value = age + '歲';
    }
}

// 页面加载时计算年龄
document.addEventListener('DOMContentLoaded', function() {
    calculateAge();
});
</script>
<?php } else { ?>
<div class="alert alert-danger">未找到该订单</div>
<a href="orders.php" class="btn">返回订单列表</a>
<?php } ?>

<?php else: ?>
<!-- 订单列表 -->
<div class="card">   
    <div class="search-container-enhanced">
        <form action="" method="get" id="searchForm">
            <!-- 第一行：時間範圍、會員姓名 -->
            <div class="form-row">
                <div class="form-group">
                    <label>時間範圍：</label>
                    <div class="date-range-enhanced">
                        <input type="date" name="search_date_from" id="search_date_from" value="<?php echo $_GET['search_date_from'] ?? ''; ?>" style="width:150px; height:40px; font-size:18px;">
                        <span>到</span>
                        <input type="date" name="search_date_to" id="search_date_to" value="<?php echo $_GET['search_date_to'] ?? ''; ?>" style="width:150px; height:40px; font-size:18px;">
                    </div>
                </div>
                <div class="form-group">
                    <label for="search_member_name">會員姓名：</label>
                    <input type="text" name="search_member_name" id="search_member_name" placeholder="請輸入會員姓名" value="<?php echo $_GET['search_member_name'] ?? ''; ?>" style="width:150px;">
                </div>
                <div class="form-group">
                    <label for="search_gender">性別：</label>
                    <select name="search_gender" id="search_gender" style="width:150px;">
                        <option value="">請選擇性別</option>
                        <option value="男" <?php echo (isset($_GET['search_gender']) && $_GET['search_gender'] == '男') ? 'selected' : ''; ?>>男</option>
                        <option value="女" <?php echo (isset($_GET['search_gender']) && $_GET['search_gender'] == '女') ? 'selected' : ''; ?>>女</option>
                    </select>
                </div>
            </div>

            <!-- 第二行：性別、生理年齡範圍 -->
            <div class="form-row">
                <div class="form-group">
                    <label>生理年齡：</label>
                    <div class="age-range-enhanced">
                        <input type="number" name="search_age_from" id="search_age_from" placeholder="最小年齡" min="0" max="120" value="<?php echo $_GET['search_age_from'] ?? ''; ?>" style="width:150px;">
                        <span>到</span>
                        <input type="number" name="search_age_to" id="search_age_to" placeholder="最大年齡" min="0" max="120" value="<?php echo $_GET['search_age_to'] ?? ''; ?>" style="width:150px;">
                    </div>
                </div>
                <div class="form-group">
                    <label for="search_doctor">看診醫生：</label>
                    <select name="search_doctor" id="search_doctor" style="width:150px;">
                        <option value="">請選擇醫生</option>
                        <option value="黃仁智院長" <?php echo (isset($_GET['search_doctor']) && $_GET['search_doctor'] == '黃仁智院長') ? 'selected' : ''; ?>>黃仁智院長</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="search_appointment_type">預約類型：</label>
                    <select name="search_appointment_type" id="search_appointment_type" style="width:150px;">
                        <option value="">請選擇類型</option>
                        <option value="初診" <?php echo (isset($_GET['search_appointment_type']) && $_GET['search_appointment_type'] == '初診') ? 'selected' : ''; ?>>初診</option>
                        <option value="複診" <?php echo (isset($_GET['search_appointment_type']) && $_GET['search_appointment_type'] == '複診') ? 'selected' : ''; ?>>複診</option>
                        <option value="取消" <?php echo (isset($_GET['search_appointment_type']) && $_GET['search_appointment_type'] == '取消') ? 'selected' : ''; ?>>取消</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="search_case_number">病例號：</label>
                    <input type="text" name="search_case_number" id="search_case_number" placeholder="生日年月日 (YYYYMMDD)" pattern="[0-9]{8}" maxlength="8" value="<?php echo $_GET['search_case_number'] ?? ''; ?>" style="width:150px;">
                </div>						
            </div>
			<div class="form-row">
				 <!-- 搜尋按鈕 -->
				<div class="form-group1">				
					<button type="submit" class="search-btn-enhanced">搜尋</button>
					<button type="button" class="clear-btn-enhanced" onclick="clearSearchForm()">清除</button>
					<a href="orders.php?action=add" class="add-order-btn"><i class="bi bi-plus-circle"></i> 新增預約資料</a>
				</div>	
			</div>			
        </form>
    </div>

    <?php
    // 获取总记录数
    $sql = "SELECT COUNT(*) as total FROM orders" . $search_condition;
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    $total_records = $row['total'];
    
    // 计算总页数
    $total_pages = ceil($total_records / $records_per_page);
    
    // 获取当前页的记录
    $sql = "SELECT * FROM orders" . $search_condition . " ORDER BY created_at DESC LIMIT $offset, $records_per_page";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
    ?>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>預約單號</th>
                    <th>病歷號</th>
					<th>姓名</th>
					<th>性別</th>
					<th>年齡</th>
                    <th>預約狀態</th>
                    <th>時段</th>
                    <th>建立時間</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()) { ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['order_number']); ?></td>
                    <td><?php echo htmlspecialchars($row['case_number']); ?></td>
					<td><?php echo htmlspecialchars($row['member_name']); ?></td>
					<td><?php echo htmlspecialchars($row['gender']); ?></td>
					<td><?php echo htmlspecialchars($row['physiological_age']); ?></td>
                    <td>
                        <?php
                        $appointment_type_class = '';
                        switch ($row['appointment_type']) {
                            case '初診':
                                $appointment_type_class = 'text-warning';
                                break;
                            case '複診':
                                $appointment_type_class = 'text-info';
                                break;								
                            case '已取消':
                                $appointment_type_class = 'text-danger';
                                break;
                        }
                        ?>
                        <span class="<?php echo $appointment_type_class; ?>"><?php echo $row['appointment_type']; ?></span>
                    </td>
                    <td>
                        <?php
                        $appointment_time_class = '';
                        switch ($row['appointment_time']) {
                            case '早上':
                                $appointment_time_class = 'text-info';
                                break;
                            case '下午':
                                $appointment_time_class = 'text-info';
                                break;
                        }
                        ?>
                        <span class="<?php echo $appointment_time_class; ?>"><?php echo $row['appointment_time']; ?></span>
                    </td>
                    <td><?php echo date('Y-m-d H:i', strtotime($row['created_at'])); ?></td>
                    <td>
                        <a href="orders.php?action=edit&id=<?php echo $row['id']; ?>" class="btn btn-info">编辑</a>
						<a href="medicals.php?patient_id=<?php echo $row['patient_id']; ?>" class="btn btn-success">看診資料</a>
                        <a href="javascript:void(0);" onclick="deleteOrder(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars($row['order_number']); ?>')" class="btn btn-danger">删除</a>
                    </td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
    
    <?php if ($total_pages > 1) { 
        // 构建分页URL
        $page_url = 'orders.php?';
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
    <div class="alert">沒有找到預約紀錄</div>
    <?php } ?>
</div>

<script>
// 删除确认
function deleteOrder(id, orderNumber) {
    if (confirm("確定要刪除預約資料 " + orderNumber + " 嗎？")) {
        window.location.href = "orders.php?action=delete&id=" + id;
    }
}

// 清除搜尋表單
function clearSearchForm() {
    document.getElementById('search_date_from').value = '';
    document.getElementById('search_date_to').value = '';
    document.getElementById('search_member_name').value = '';
    document.getElementById('search_gender').value = '';
    document.getElementById('search_age_from').value = '';
    document.getElementById('search_age_to').value = '';
    document.getElementById('search_doctor').value = '';
    document.getElementById('search_appointment_type').value = '';
    document.getElementById('search_case_number').value = '';
}

// 搜尋表單驗證
document.getElementById('searchForm').addEventListener('submit', function(e) {
    const dateFrom = document.getElementById('search_date_from').value;
    const dateTo = document.getElementById('search_date_to').value;
    const ageFrom = document.getElementById('search_age_from').value;
    const ageTo = document.getElementById('search_age_to').value;
    const caseNumber = document.getElementById('search_case_number').value;

    // 驗證日期範圍
    if (dateFrom && dateTo && dateFrom > dateTo) {
        alert('開始日期不能晚於結束日期');
        e.preventDefault();
        return false;
    }

    // 驗證年齡範圍
    if (ageFrom && ageTo && parseInt(ageFrom) > parseInt(ageTo)) {
        alert('最小年齡不能大於最大年齡');
        e.preventDefault();
        return false;
    }

    // 驗證病例號格式
    if (caseNumber && !/^\d{8}$/.test(caseNumber)) {
        alert('病例號格式錯誤，請輸入8位數字 (YYYYMMDD)');
        e.preventDefault();
        return false;
    }

    return true;
});

// 病例號輸入格式化
document.getElementById('search_case_number').addEventListener('input', function(e) {
    // 只允許輸入數字
    this.value = this.value.replace(/[^\d]/g, '');

    // 限制最多8位數字
    if (this.value.length > 8) {
        this.value = this.value.substring(0, 8);
    }
});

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