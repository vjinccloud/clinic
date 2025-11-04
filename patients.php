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

// 处理添加病患
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $action == 'add') {
    $member_name = $_POST['member_name'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $birthday = $_POST['birthday'] ?? '';
	
	$father_height = $_POST['father_height'] ?? '';
	$mother_height = $_POST['mother_height'] ?? '';
	$height01 = $_POST['genetic_height_display01'] ?? '';
	$height02 = $_POST['genetic_height_display02'] ?? '';
	
    // 验证表单数据
    $errors = array();

    if (empty($member_name)) {
        $errors[] = "姓名不能為空";
    }

    if (empty($gender)) {
        $errors[] = "性別不能為空";
    }

    if (empty($birthday)) {
        $errors[] = "生日不能為空";
    }

    // 计算生理年龄
    $age = '';
    $case_number = '';
    if (!empty($birthday)) {
        $birth_date = new DateTime($birthday);
        $today = new DateTime();
        $age = $birth_date->diff($today)->y;

        // 生成病歷號：生日年月日格式 (YYYYMMDD)
        $case_number = $birth_date->format('Ymd');
    }

    // 检查病歷號是否已存在
    if (!empty($case_number)) {
        $sql = "SELECT * FROM patients WHERE case_number = '" . safe_value($conn, $case_number) . "'";
        $result = $conn->query($sql);
        if ($result->num_rows > 0) {
            $errors[] = "該生日對應的病歷號已存在";
        }
    }

    if (empty($errors)) {
        // 插入病患资料
        $sql = "INSERT INTO patients (case_number, member_name, gender, birthday, physiological_age, father_height, mother_height, height0, height1) VALUES (
            '" . safe_value($conn, $case_number) . "',
            '" . safe_value($conn, $member_name) . "',
            '" . safe_value($conn, $gender) . "',
            '" . safe_value($conn, $birthday) . "',
            '" . safe_value($conn, $age) . "',
			'" . safe_value($conn, $father_height) . "',
			'" . safe_value($conn, $mother_height) . "',
			'" . safe_value($conn, $height01) . "',
			'" . safe_value($conn, $height02) . "'		
        )";

        if ($conn->query($sql)) {
            $_SESSION['success_msg'] = "病患資料新增成功！";
            header("Location: patients.php");
            exit();
        } else {
            $_SESSION['error_msg'] = "病患資料新增失敗：" . $conn->error;
        }
    } else {
        $_SESSION['error_msg'] = implode("<br>", $errors);
    }
}

// 处理编辑病患
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $action == 'edit') {
    $id = (int)$_POST['id'];
    $member_name = $_POST['member_name'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $birthday = $_POST['birthday'] ?? '';

	$father_height = $_POST['father_height'] ?? '';
	$mother_height = $_POST['mother_height'] ?? '';
	$height01 = $_POST['genetic_height_display01'] ?? '';
	$height02 = $_POST['genetic_height_display02'] ?? '';
	
    // 验证表单数据
    $errors = array();

    if (empty($member_name)) {
        $errors[] = "姓名不能為空";
    }

    if (empty($gender)) {
        $errors[] = "性別不能為空";
    }

    if (empty($birthday)) {
        $errors[] = "生日不能為空";
    }

    // 计算生理年龄
    $age = '';
    $case_number = '';
    if (!empty($birthday)) {
        $birth_date = new DateTime($birthday);
        $today = new DateTime();
        $age = $birth_date->diff($today)->y;

        // 生成病歷號：生日年月日格式 (YYYYMMDD)
        $case_number = $birth_date->format('Ymd');
    }

    // 检查病歷號是否已存在（除了当前编辑的记录）
    if (!empty($case_number)) {
        $sql = "SELECT * FROM patients WHERE case_number = '" . safe_value($conn, $case_number) . "' AND id != $id";
        $result = $conn->query($sql);
        if ($result->num_rows > 0) {
            $errors[] = "該生日對應的病歷號已存在";
        }
    }

    if (empty($errors)) {
        // 更新病患资料
        $sql = "UPDATE patients SET
            case_number = '" . safe_value($conn, $case_number) . "',
            member_name = '" . safe_value($conn, $member_name) . "',
            gender = '" . safe_value($conn, $gender) . "',
            birthday = '" . safe_value($conn, $birthday) . "',
            physiological_age = '" . safe_value($conn, $age) . "',
			father_height = '" . safe_value($conn, $father_height) . "',
			mother_height = '" . safe_value($conn, $mother_height) . "',
			height0 = '" . safe_value($conn, $height01) . "',
			height1 = '" . safe_value($conn, $height02) . "'			
            WHERE id = $id";

        if ($conn->query($sql)) {
            $_SESSION['success_msg'] = "病患資料更新成功！";
	        // 更新預約资料
            $sql = "UPDATE orders SET
                member_name = '" . safe_value($conn, $member_name) . "',
                gender = '" . safe_value($conn, $gender) . "',
                birthday = '" . safe_value($conn, $birthday) . "',
                physiological_age = " . safe_value($conn, $age) . "
                WHERE patient_id = $id";

            if ($conn->query($sql)) {
                $_SESSION['success_msg'] = "預約資料更新成功！";
                header("Location: patients.php");
                exit();				
            } else {
                $_SESSION['error_msg'] = "預約資料更新失敗：" . $conn->error;
            }
        } else {
            $_SESSION['error_msg'] = "病患資料更新失敗：" . $conn->error;
        }
    } else {
        $_SESSION['error_msg'] = implode("<br>", $errors);
    }
}

// 处理删除病患
if ($action == 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];

    // 删除病患资料
    $sql = "DELETE FROM patients WHERE id = $id";

    if ($conn->query($sql)) {
        $_SESSION['success_msg'] = "病患資料刪除成功！";
    } else {
        $_SESSION['error_msg'] = "病患資料刪除失敗：" . $conn->error;
    }

    header("Location: patients.php");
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

// 年齡範圍搜尋
if (isset($_GET['age_from']) && !empty($_GET['age_from'])) {
    $age_from = (int)$_GET['age_from'];
    $where_conditions[] = "physiological_age >= $age_from";
    $search_params['age_from'] = $_GET['age_from'];
}

if (isset($_GET['age_to']) && !empty($_GET['age_to'])) {
    $age_to = (int)$_GET['age_to'];
    $where_conditions[] = "physiological_age <= $age_to";
    $search_params['age_to'] = $_GET['age_to'];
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

.form-row .form-group input,
.form-row .form-group select {
    box-sizing: border-box;
}

.form-actions {
    margin-top: 20px;
    display: flex;
    gap: 10px;
}

.search-container-patient {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 10px;
    margin-bottom: 20px;
    border: 1px solid #dee2e6;
}

.search-title-patient {
    color: #495057;
    margin-bottom: 15px;
    font-size: 16px;
    font-weight: bold;
}

.readonly {
    background-color: #e9ecef;
    color: #6c757d;
    cursor: not-allowed;
}

@media (max-width: 1024px) {
    .form-row {
        gap: 15px;
    }

    .form-row .form-group {
        flex: 0 0 calc(50% - 10px);
        min-width: 180px;
    }
}

@media (max-width: 768px) {
    .form-row {
        flex-direction: column;
        gap: 15px;
    }

    .form-row .form-group {
        flex: none;
        width: 100%;
        margin-bottom: 10px;
        min-width: auto;
    }

    .form-row .form-group input,
    .form-row .form-group select {
        width: 100% !important;
        max-width: 100% !important;
    }
}

@media (max-width: 480px) {
    .form-row .form-group {
        min-width: auto;
    }

    .form-row .form-group input,
    .form-row .form-group select {
        width: 100% !important;
        min-width: 150px;
    }
}
</style>

<?php if ($action == 'add'): ?>
<!-- 添加病患表单 -->
<div class="card">
    <h2>新增病患基本資料</h2>
    <form action="patients.php?action=add" method="post">
        <div class="form-row">
            <div class="form-group">
                <label for="member_name">姓名：</label>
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
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="birthday">生日：</label>
                <input type="date" id="birthday" name="birthday" required value="<?php echo $_POST['birthday'] ?? ''; ?>" onchange="calculateAge(); generateCaseNumber();" style="width:200px; height:40px; font-size:18px;">
            </div>
            <div class="form-group">
                <label for="physiological_age">生理年齡：</label>
                <input type="text" id="physiological_age" name="physiological_age" readonly class="readonly" style="width:150px;" placeholder="將根據生日自動計算">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="case_number_display">病歷號：</label>
                <input type="text" id="case_number_display" readonly class="readonly" style="width:200px;" placeholder="將根據生日自動生成 (YYYYMMDD)">
            </div>
            <div class="form-group">
                <!-- 空白欄位保持對齊 -->
            </div>
        </div>

        <!-- 父母身高與基因身高計算 -->
        <fieldset style="border: 2px solid #ffc107; padding: 15px; margin-bottom: 20px; border-radius: 5px;">
            <legend style="color: #e59819; font-weight: bold;">父母身高與基因身高計算</legend>

            <div class="form-row">
                <div class="form-group">
                    <label for="father_height">父親身高：</label>
                    <input type="number" id="father_height" name="father_height" step="0.1" min="100" max="250"
                           value="<?php echo $_POST['father_height'] ?? ($existing_medical_record['father_height'] ?? ''); ?>" style="width:150px;" onchange="calculateGeneticHeight()">
                    <span style="color: #666;">公分</span>
                </div>
                <div class="form-group">
                    <label for="mother_height">母親身高：</label>
                    <input type="number" id="mother_height" name="mother_height" step="0.1" min="100" max="250"
                           value="<?php echo $_POST['mother_height'] ?? ($existing_medical_record['mother_height'] ?? ''); ?>" style="width:150px;" onchange="calculateGeneticHeight()">
                    <span style="color: #666;">公分</span>
                </div>
                <div class="form-group">
                    <label for="genetic_height_display">基因身高：</label>
                    <input type="text" id="genetic_height_display01" name="genetic_height_display01" readonly class="genetic-height-display"
                           style="width:150px;" placeholder="將自動計算">
                    <span style="color: #666;">公分</span> 到
                    <input type="text" id="genetic_height_display02" name="genetic_height_display02" readonly class="genetic-height-display"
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
		
        <div class="form-actions">
            <button type="submit">新增病患資料</button>
            <a href="patients.php" class="btn">取消</a>
        </div>
    </form>
</div>

<script>
// 計算基因身高
function calculateGeneticHeight() {
    const fatherHeight = parseFloat(document.getElementById('father_height').value);
    const motherHeight = parseFloat(document.getElementById('mother_height').value);
    const gender = document.getElementById('gender').value;

    if (fatherHeight && motherHeight && gender) {
        let geneticHeight0;
		let geneticHeight1;
        if (gender === '男') {
            geneticHeight0 = (fatherHeight + motherHeight + 13) / 2 - 5;
			geneticHeight1 = (fatherHeight + motherHeight + 13) / 2 + 5;
        } else {
            geneticHeight0 = (fatherHeight + motherHeight - 13) / 2 - 5;
			geneticHeight1 = (fatherHeight + motherHeight - 13) / 2 + 5;
        }

        document.getElementById('genetic_height_display01').value = geneticHeight0.toFixed(1);
		document.getElementById('genetic_height_display02').value = geneticHeight1.toFixed(1);
        //document.getElementById('genetic_reference').textContent = geneticHeight.toFixed(1);
    }
}

// 自動計算年齡的函數
function calculateAge() {
    const birthday = document.getElementById('birthday').value;
    if (birthday) {
        const today = new Date();
        const birthDate = new Date(birthday);
        let age = today.getFullYear() - birthDate.getFullYear();
        const monthDiff = today.getMonth() - birthDate.getMonth();

        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
            age--;
        }

        document.getElementById('physiological_age').value = age + '歲';
    }
}

// 自動生成病歷號的函數
function generateCaseNumber() {
    const birthday = document.getElementById('birthday').value;
    if (birthday) {
        const birthDate = new Date(birthday);
        const year = birthDate.getFullYear();
        const month = String(birthDate.getMonth() + 1).padStart(2, '0');
        const day = String(birthDate.getDate()).padStart(2, '0');
        const caseNumber = year + month + day;

        document.getElementById('case_number_display').value = caseNumber;
    }
}

// 页面加载时计算年龄和病歷號
document.addEventListener('DOMContentLoaded', function() {
    calculateAge();
    generateCaseNumber();
});
</script>

<?php elseif ($action == 'edit' && isset($_GET['id'])): ?>
<!-- 编辑病患表单 -->
<?php
$id = (int)$_GET['id'];
$sql = "SELECT * FROM patients WHERE id = $id";
$result = $conn->query($sql);

if ($result->num_rows == 1) {
    $patient = $result->fetch_assoc();
?>
<div class="card">
    <h2>編輯病患基本資料</h2>
    <form action="patients.php?action=edit" method="post">
        <input type="hidden" name="id" value="<?php echo $patient['id']; ?>">
        <div class="form-row">
            <div class="form-group">
                <label for="member_name">姓名：</label>
                <input type="text" id="member_name" name="member_name" required value="<?php echo htmlspecialchars($patient['member_name']); ?>" style="width:200px;">
            </div>
            <div class="form-group">
                <label for="gender">性別：</label>
                <select id="gender" name="gender" required style="width:150px;">
                    <option value="">請選擇性別</option>
                    <option value="男" <?php echo ($patient['gender'] == '男') ? 'selected' : ''; ?>>男</option>
                    <option value="女" <?php echo ($patient['gender'] == '女') ? 'selected' : ''; ?>>女</option>
                </select>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="birthday">生日：</label>
                <input type="date" id="birthday" name="birthday" required value="<?php echo htmlspecialchars($patient['birthday']); ?>" onchange="calculateAge(); generateCaseNumber();" style="width:200px; height:40px; font-size:18px;">
            </div>
            <div class="form-group">
                <label for="physiological_age">生理年齡：</label>
                <input type="text" id="physiological_age" name="physiological_age" readonly class="readonly" value="<?php echo htmlspecialchars($patient['physiological_age']); ?>歲" style="width:150px;">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="case_number_display">病歷號：</label>
                <input type="text" id="case_number_display" readonly class="readonly" value="<?php echo htmlspecialchars($patient['case_number']); ?>" style="width:200px;">
            </div>
            <div class="form-group">
                <!-- 空白欄位保持對齊 -->
            </div>
        </div>

        <!-- 父母身高與基因身高計算 -->
        <fieldset style="border: 2px solid #ffc107; padding: 15px; margin-bottom: 20px; border-radius: 5px;">
            <legend style="color: #e59819; font-weight: bold;">父母身高與基因身高計算</legend>

            <div class="form-row">
                <div class="form-group">
                    <label for="father_height">父親身高：</label>
                    <input type="number" id="father_height" name="father_height" step="0.1" min="100" max="250"
                           value="<?php echo $patient['father_height']; ?>" style="width:150px;" onchange="calculateGeneticHeight()">
                    <span style="color: #666;">公分</span>
                </div>
                <div class="form-group">
                    <label for="mother_height">母親身高：</label>
                    <input type="number" id="mother_height" name="mother_height" step="0.1" min="100" max="250"
                           value="<?php echo $patient['mother_height']; ?>" style="width:150px;" onchange="calculateGeneticHeight()">
                    <span style="color: #666;">公分</span>
                </div>
                <div class="form-group">
                    <label for="genetic_height_display">基因身高：</label>
                    <input type="text" id="genetic_height_display01" name="genetic_height_display01" readonly class="genetic-height-display"
                           style="width:150px;" value="<?php echo $patient['height0']; ?>" placeholder="將自動計算">
                    <span style="color: #666;">公分</span> 到
                    <input type="text" id="genetic_height_display02" name="genetic_height_display02" readonly class="genetic-height-display"
                           style="width:150px;" value="<?php echo $patient['height1']; ?>" placeholder="將自動計算">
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
		
        <div class="form-actions">
            <button type="submit">更新病患資料</button>
            <a href="patients.php" class="btn">取消</a>
        </div>
    </form>
</div>

<script>
// 計算基因身高
function calculateGeneticHeight() {
    const fatherHeight = parseFloat(document.getElementById('father_height').value);
    const motherHeight = parseFloat(document.getElementById('mother_height').value);
    const gender = document.getElementById('gender').value;

    if (fatherHeight && motherHeight && gender) {
        let geneticHeight0;
		let geneticHeight1;
        if (gender === '男') {
            geneticHeight0 = (fatherHeight + motherHeight + 13) / 2 - 5;
			geneticHeight1 = (fatherHeight + motherHeight + 13) / 2 + 5;
        } else {
            geneticHeight0 = (fatherHeight + motherHeight - 13) / 2 - 5;
			geneticHeight1 = (fatherHeight + motherHeight - 13) / 2 + 5;
        }

        document.getElementById('genetic_height_display01').value = geneticHeight0.toFixed(1);
		document.getElementById('genetic_height_display02').value = geneticHeight1.toFixed(1);
        //document.getElementById('genetic_reference').textContent = geneticHeight.toFixed(1);
    }
}

// 自動計算年齡的函數
function calculateAge() {
    const birthday = document.getElementById('birthday').value;
    if (birthday) {
        const today = new Date();
        const birthDate = new Date(birthday);
        let age = today.getFullYear() - birthDate.getFullYear();
        const monthDiff = today.getMonth() - birthDate.getMonth();

        if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthDate.getDate())) {
            age--;
        }

        document.getElementById('physiological_age').value = age + '歲';
    }
}

// 自動生成病歷號的函數
function generateCaseNumber() {
    const birthday = document.getElementById('birthday').value;
    if (birthday) {
        const birthDate = new Date(birthday);
        const year = birthDate.getFullYear();
        const month = String(birthDate.getMonth() + 1).padStart(2, '0');
        const day = String(birthDate.getDate()).padStart(2, '0');
        const caseNumber = year + month + day;

        document.getElementById('case_number_display').value = caseNumber;
    }
}

// 页面加载时计算年龄和病歷號
document.addEventListener('DOMContentLoaded', function() {
    calculateAge();
    generateCaseNumber();
});
</script>
<?php } else { ?>
<div class="alert alert-danger">未找到該病患</div>
<a href="patients.php" class="btn">返回病患列表</a>
<?php } ?>

<?php else: ?>
<!-- 病患列表 -->
<div class="card">
    <h2>病患基本資料管理</h2>

    <div class="search-container-patient">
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
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>年齡範圍：</label>
                    <div style="display: flex; gap: 10px; align-items: center;">
                        <input type="number" name="age_from" placeholder="最小年齡" min="0" max="120" value="<?php echo $_GET['age_from'] ?? ''; ?>" style="width:100px;">
                        <span>到</span>
                        <input type="number" name="age_to" placeholder="最大年齡" min="0" max="120" value="<?php echo $_GET['age_to'] ?? ''; ?>" style="width:100px;">
                    </div>
                </div>
                <div class="form-group">
                    <label>&nbsp;</label>
                    <div>
                        <button type="submit">搜尋</button>
                        <a href="patients.php" class="btn">重置</a>
                    </div>
                </div>
                <div class="form-group">
                    <label>&nbsp;</label>
                    <div>
                        <a href="patients.php?action=add" class="add-order-btn"><i class="bi bi-plus-circle"></i> 新增病患資料</a>
                    </div>
                </div>				
            </div>
        </form>
    </div>

    <?php
    // 获取总记录数
    $sql = "SELECT COUNT(*) as total FROM patients" . $search_condition;
    $result = $conn->query($sql);
    $row = $result->fetch_assoc();
    $total_records = $row['total'];

    // 计算总页数
    $total_pages = ceil($total_records / $records_per_page);

    // 获取当前页的记录
    $sql = "SELECT * FROM patients" . $search_condition . " ORDER BY created_at DESC LIMIT $offset, $records_per_page";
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
                    <th>生日</th>
                    <th>生理年齡</th>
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
                    <td><?php echo date('Y-m-d', strtotime($row['birthday'])); ?></td>
                    <td><?php echo htmlspecialchars($row['physiological_age']); ?>歲</td>
                    <td><?php echo date('Y-m-d H:i', strtotime($row['created_at'])); ?></td>
                    <td>
                        <a href="patients.php?action=edit&id=<?php echo $row['id']; ?>" class="btn btn-info">編輯</a>
                        <a href="javascript:void(0);" onclick="deletePatient(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars($row['member_name']); ?>')" class="btn btn-danger">刪除</a>
                    </td>
                </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>

    <?php if ($total_pages > 1) {
        // 构建分页URL
        $page_url = 'patients.php?';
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
    <div class="alert">沒有找到病患記錄</div>
    <?php } ?>
</div>

<script>
// 删除确认
function deletePatient(id, patientName) {
    if (confirm("確定要刪除病患 " + patientName + " 的資料嗎？")) {
        window.location.href = "patients.php?action=delete&id=" + id;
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