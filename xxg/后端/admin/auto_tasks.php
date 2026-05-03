<?php
require_once 'config/config.php';
checkLogin();

$db = getDBConnection();

// 处理操作
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'toggle_status') {
        $task_id = $_POST['task_id'];
        $stmt = $db->prepare("UPDATE auto_tasks SET status = 1 - status WHERE id = ?");
        $stmt->execute([$task_id]);
        
        // 记录日志
        $stmt = $db->prepare("INSERT INTO admin_log (admin_name, action, ip) VALUES (?, ?, ?)");
        $stmt->execute([$_SESSION['admin_username'], "切换定时任务状态 ID:{$task_id}", $_SERVER['REMOTE_ADDR']]);
        
        jsonResponse(true, '状态更新成功');
    }
    
    if ($action === 'delete_task') {
        $task_id = $_POST['task_id'];
        $stmt = $db->prepare("DELETE FROM auto_tasks WHERE id = ?");
        $stmt->execute([$task_id]);
        
        // 记录日志
        $stmt = $db->prepare("INSERT INTO admin_log (admin_name, action, ip) VALUES (?, ?, ?)");
        $stmt->execute([$_SESSION['admin_username'], "删除定时任务 ID:{$task_id}", $_SERVER['REMOTE_ADDR']]);
        
        jsonResponse(true, '删除成功');
    }
    
    if ($action === 'execute_now') {
        $task_id = $_POST['task_id'];
        
        // 获取任务信息
        $stmt = $db->prepare("SELECT * FROM auto_tasks WHERE id = ?");
        $stmt->execute([$task_id]);
        $task = $stmt->fetch();
        
        if (!$task) {
            jsonResponse(false, '任务不存在');
        }
        
        // 调用步数修改API
        $stmt = $db->query("SELECT config_key, config_value FROM system_config WHERE config_key IN ('step_api_url', 'step_api_key')");
        $configs = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        
        $api_url = $configs['step_api_url'] ?? '';
        $api_key = $configs['step_api_key'] ?? '';
        
        if (empty($api_url)) {
            jsonResponse(false, '未配置步数API');
        }
        
        // 解密密码（与cron脚本保持一致）
        $encryptKey = 'step_auto_task_key_2026';
        $password = openssl_decrypt(base64_decode($task['password']), 'AES-128-ECB', $encryptKey, OPENSSL_RAW_DATA);
        
        if (!$password) {
            jsonResponse(false, '密码解密失败');
        }
        
        // 调用API
        $url = $api_url . '?' . http_build_query([
            'key' => $api_key,
            'account' => $task['account'],
            'password' => $password,
            'steps' => $task['steps']
        ]);
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        $response = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            jsonResponse(false, '请求失败: ' . $error);
        }
        
        $resultMsg = trim($response) ?: '未知响应';
        $success = false;
        
        // 先尝试解析JSON
        $result = json_decode($response, true);
        if ($result && is_array($result)) {
            // JSON格式响应
            if (isset($result['code']) && $result['code'] == 200) {
                $success = true;
            }
            $resultMsg = $result['message'] ?? $result['msg'] ?? $response;
        }
        
        // 无论是否JSON，只要包含"成功"就认为成功
        if (strpos($resultMsg, '成功') !== false) {
            $success = true;
        }
        
        // 更新任务状态
        $stmt = $db->prepare("UPDATE auto_tasks SET last_execute = NOW(), last_result = ? WHERE id = ?");
        $stmt->execute([$resultMsg, $task_id]);
        
        // 记录执行日志
        $stmt = $db->prepare("INSERT INTO auto_task_log (task_id, user_id, account, steps, success, result) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$task_id, $task['user_id'], $task['account'], $task['steps'], $success ? 1 : 0, $resultMsg]);
        
        // 返回结果
        jsonResponse($success, $resultMsg);
    }
}

// 获取任务列表
$page = $_GET['page'] ?? 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$search = $_GET['search'] ?? '';
$user_filter = $_GET['user_id'] ?? '';
$status_filter = $_GET['status'] ?? '';

$where = ' WHERE 1=1';
$params = [];

if ($search) {
    $where .= " AND (t.account LIKE ? OR u.nickname LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($user_filter !== '') {
    $where .= " AND t.user_id = ?";
    $params[] = $user_filter;
}
if ($status_filter !== '') {
    $where .= " AND t.status = ?";
    $params[] = $status_filter;
}

$stmt = $db->prepare("SELECT COUNT(*) as count FROM auto_tasks t LEFT JOIN users u ON t.user_id = u.id $where");
$stmt->execute($params);
$total = $stmt->fetch()['count'];
$total_pages = ceil($total / $limit);

$sql = "SELECT t.*, u.nickname, u.is_vip, u.vip_expire_date 
        FROM auto_tasks t 
        LEFT JOIN users u ON t.user_id = u.id 
        $where 
        ORDER BY t.created_at DESC 
        LIMIT $limit OFFSET $offset";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$tasks = $stmt->fetchAll();

// 统计数据
$stmt = $db->query("SELECT COUNT(*) as total, SUM(status = 1) as active FROM auto_tasks");
$stats = $stmt->fetch();

include 'includes/header.php';
?>

<div class="page-header">
    <h2>⏰ 定时任务管理</h2>
    <div class="header-actions">
        <form method="GET" class="search-form">
            <input type="text" name="search" placeholder="搜索账号/用户昵称" value="<?php echo htmlspecialchars($search); ?>">
            <select name="status">
                <option value="">全部状态</option>
                <option value="1" <?php echo $status_filter === '1' ? 'selected' : ''; ?>>启用</option>
                <option value="0" <?php echo $status_filter === '0' ? 'selected' : ''; ?>>禁用</option>
            </select>
            <button type="submit">搜索</button>
        </form>
    </div>
</div>

<div class="stats-row">
    <div class="stat-card">
        <div class="stat-value"><?php echo $stats['total'] ?? 0; ?></div>
        <div class="stat-label">总任务数</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?php echo $stats['active'] ?? 0; ?></div>
        <div class="stat-label">启用中</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?php echo ($stats['total'] ?? 0) - ($stats['active'] ?? 0); ?></div>
        <div class="stat-label">已禁用</div>
    </div>
</div>

<div class="content-card">
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>用户</th>
                    <th>账号</th>
                    <th>步数</th>
                    <th>执行时间</th>
                    <th>上次执行</th>
                    <th>状态</th>
                    <th>创建时间</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($tasks)): ?>
                <tr>
                    <td colspan="9" style="text-align: center; padding: 40px; color: #999;">暂无定时任务</td>
                </tr>
                <?php else: ?>
                <?php foreach ($tasks as $task): ?>
                <tr>
                    <td><?php echo $task['id']; ?></td>
                    <td>
                        <div class="user-info-mini">
                            <div><?php echo htmlspecialchars($task['nickname'] ?? '未知用户'); ?></div>
                            <div class="text-muted">ID: <?php echo $task['user_id']; ?></div>
                            <?php if ($task['is_vip'] && strtotime($task['vip_expire_date']) > time()): ?>
                            <span class="badge badge-vip">VIP</span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td>
                        <code><?php echo htmlspecialchars($task['account']); ?></code>
                    </td>
                    <td>
                        <strong><?php echo number_format($task['steps']); ?></strong> 步
                    </td>
                    <td>
                        <span class="time-badge">🕐 <?php echo substr($task['execute_time'], 0, 5); ?></span>
                    </td>
                    <td>
                        <?php if ($task['last_execute']): ?>
                        <div><?php echo date('m-d H:i', strtotime($task['last_execute'])); ?></div>
                        <?php 
                        $lastResult = $task['last_result'] ?? '';
                        $isSuccess = false;
                        
                        // 尝试解析JSON
                        $jsonResult = json_decode($lastResult, true);
                        if ($jsonResult && isset($jsonResult['code']) && $jsonResult['code'] == 200) {
                            $isSuccess = true;
                        }
                        // 检查是否包含成功关键词
                        if (strpos($lastResult, '成功') !== false || strpos($lastResult, 'success') !== false) {
                            $isSuccess = true;
                        }
                        // 排除明确的错误
                        if (strpos($lastResult, '错误') !== false || strpos($lastResult, '失败') !== false) {
                            $isSuccess = false;
                        }
                        ?>
                        <span class="badge <?php echo $isSuccess ? 'badge-success' : 'badge-danger'; ?>">
                            <?php echo $isSuccess ? '成功' : '失败'; ?>
                        </span>
                        <?php else: ?>
                        <span class="text-muted">未执行</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($task['status']): ?>
                        <span class="badge badge-success">启用</span>
                        <?php else: ?>
                        <span class="badge badge-danger">禁用</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo date('Y-m-d H:i', strtotime($task['created_at'])); ?></td>
                    <td>
                        <button class="btn btn-sm btn-primary" onclick="executeNow(<?php echo $task['id']; ?>)">立即执行</button>
                        <button class="btn btn-sm" onclick="toggleStatus(<?php echo $task['id']; ?>)">
                            <?php echo $task['status'] ? '禁用' : '启用'; ?>
                        </button>
                        <button class="btn btn-sm" onclick="viewLogs(<?php echo $task['id']; ?>)">日志</button>
                        <button class="btn btn-sm btn-danger" onclick="deleteTask(<?php echo $task['id']; ?>)">删除</button>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
        <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo $status_filter; ?>" 
           class="page-link <?php echo $i == $page ? 'active' : ''; ?>">
            <?php echo $i; ?>
        </a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</div>

<!-- 日志弹窗 -->
<div id="logModal" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3>📋 执行日志</h3>
            <button class="modal-close" onclick="closeModal()">&times;</button>
        </div>
        <div class="modal-body" id="logContent">
            加载中...
        </div>
    </div>
</div>

<style>
.stats-row {
    display: flex;
    gap: 20px;
    margin-bottom: 20px;
}

.stat-card {
    background: #fff;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    flex: 1;
    text-align: center;
}

.stat-value {
    font-size: 28px;
    font-weight: bold;
    color: #7B8CDE;
}

.stat-label {
    color: #666;
    margin-top: 5px;
}

.time-badge {
    background: #e8f4fd;
    color: #1890ff;
    padding: 4px 10px;
    border-radius: 12px;
    font-size: 13px;
}

.user-info-mini {
    line-height: 1.5;
}

code {
    background: #f5f5f5;
    padding: 2px 6px;
    border-radius: 4px;
    font-family: monospace;
}

.modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1000;
}

.modal-content {
    background: #fff;
    border-radius: 10px;
    width: 90%;
    max-width: 700px;
    max-height: 80vh;
    overflow: hidden;
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px 20px;
    border-bottom: 1px solid #eee;
}

.modal-header h3 {
    margin: 0;
}

.modal-close {
    background: none;
    border: none;
    font-size: 24px;
    cursor: pointer;
    color: #999;
}

.modal-body {
    padding: 20px;
    max-height: 60vh;
    overflow-y: auto;
}

.log-item {
    padding: 12px;
    border-bottom: 1px solid #eee;
}

.log-item:last-child {
    border-bottom: none;
}

.log-time {
    color: #999;
    font-size: 12px;
}

.log-result {
    margin-top: 5px;
    padding: 8px;
    background: #f9f9f9;
    border-radius: 4px;
    font-size: 13px;
    word-break: break-all;
}

.search-form select {
    padding: 8px 12px;
    border: 1px solid #ddd;
    border-radius: 6px;
    margin-right: 10px;
}
</style>

<script>
function toggleStatus(taskId) {
    if (!confirm('确定要切换任务状态吗？')) return;
    
    const formData = new FormData();
    formData.append('action', 'toggle_status');
    formData.append('task_id', taskId);
    
    fetch('auto_tasks.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        alert(data.message);
        if (data.success) location.reload();
    });
}

function deleteTask(taskId) {
    if (!confirm('确定要删除这个定时任务吗？此操作不可恢复！')) return;
    
    const formData = new FormData();
    formData.append('action', 'delete_task');
    formData.append('task_id', taskId);
    
    fetch('auto_tasks.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        alert(data.message);
        if (data.success) location.reload();
    });
}

function executeNow(taskId) {
    if (!confirm('确定要立即执行这个任务吗？')) return;
    
    const formData = new FormData();
    formData.append('action', 'execute_now');
    formData.append('task_id', taskId);
    
    fetch('auto_tasks.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        alert(data.message);
        if (data.success) location.reload();
    });
}

function viewLogs(taskId) {
    document.getElementById('logModal').style.display = 'flex';
    document.getElementById('logContent').innerHTML = '加载中...';
    
    fetch('auto_task_logs.php?task_id=' + taskId)
    .then(res => res.text())
    .then(html => {
        document.getElementById('logContent').innerHTML = html;
    });
}

function closeModal() {
    document.getElementById('logModal').style.display = 'none';
}

// 点击遮罩关闭
document.getElementById('logModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});
</script>

<?php include 'includes/footer.php'; ?>
