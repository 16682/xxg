<?php
require_once 'config/config.php';
checkLogin();

$db = getDBConnection();

$task_id = $_GET['task_id'] ?? 0;

if (!$task_id) {
    echo '<div class="text-muted">无效的任务ID</div>';
    exit;
}

// 获取最近20条日志
$stmt = $db->prepare("SELECT * FROM auto_task_log WHERE task_id = ? ORDER BY executed_at DESC LIMIT 20");
$stmt->execute([$task_id]);
$logs = $stmt->fetchAll();

if (empty($logs)) {
    echo '<div style="text-align: center; padding: 40px; color: #999;">暂无执行日志</div>';
    exit;
}

foreach ($logs as $log):
    $resultText = $log['result'] ?? '';
    $result = json_decode($resultText, true);
    if ($result && isset($result['msg'])) {
        $resultText = $result['msg'];
    }
    
    // 根据结果内容判断是否成功
    $isSuccess = false;
    if ($log['success']) {
        $isSuccess = true;
    }
    // 检查是否包含成功关键词
    if (strpos($log['result'], '成功') !== false || strpos($log['result'], 'success') !== false) {
        $isSuccess = true;
    }
    // 排除明确的错误
    if (strpos($log['result'], '错误') !== false || strpos($log['result'], '失败') !== false) {
        $isSuccess = false;
    }
?>
<div class="log-item">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <div>
            <strong><?php echo htmlspecialchars($log['account']); ?></strong>
            <span style="color: #666; margin-left: 10px;"><?php echo number_format($log['steps']); ?> 步</span>
        </div>
        <span class="badge <?php echo $isSuccess ? 'badge-success' : 'badge-danger'; ?>">
            <?php echo $isSuccess ? '成功' : '失败'; ?>
        </span>
    </div>
    <div class="log-time"><?php echo $log['executed_at']; ?></div>
    <div class="log-result"><?php echo htmlspecialchars($resultText); ?></div>
</div>
<?php endforeach; ?>
