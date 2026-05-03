<?php
/**
 * 定时任务执行脚本
 * 由宝塔面板计划任务每分钟执行一次
 * 
 * 使用方法：
 * 1. 在宝塔面板添加计划任务
 * 2. 任务类型：Shell脚本
 * 3. 执行周期：每分钟
 * 4. 脚本内容：php /www/wwwroot/your-domain.com/api/cron_execute_tasks.php
 */

// 设置时区
date_default_timezone_set('Asia/Shanghai');

// 记录开始时间
$startTime = microtime(true);
$currentTime = date('H:i');
$currentDate = date('Y-m-d');

// 检查是否强制执行所有任务（用于测试）
// 访问 ?force=1 或命令行 --force 参数
$forceAll = false;
if (isset($_GET['force']) || isset($_REQUEST['force'])) {
    $forceAll = true;
}
if (isset($argv[1]) && $argv[1] === '--force') {
    $forceAll = true;
}

echo "[" . date('Y-m-d H:i:s') . "] 开始执行自动任务检查...\n";
if ($forceAll) {
    echo "[模式] 强制执行所有启用的任务\n";
} else {
    echo "[模式] 正常模式，当前时间: $currentTime\n";
}

// 引用统一的数据库配置
require_once __DIR__ . '/config.php';

try {
    $db = getDBConnection();
    
    // 先查询所有任务数量（调试用）
    $stmt = $db->query("SELECT COUNT(*) as cnt FROM auto_tasks");
    $totalTasks = $stmt->fetch()['cnt'];
    echo "[调试] 数据库中共有 $totalTasks 个任务\n";
    
    // 查询启用的任务
    $stmt = $db->query("SELECT COUNT(*) as cnt FROM auto_tasks WHERE status = 1");
    $enabledTasks = $stmt->fetch()['cnt'];
    echo "[调试] 其中启用状态的有 $enabledTasks 个\n";
    
    // 获取API配置
    $stmt = $db->query("SELECT config_key, config_value FROM system_config WHERE config_key IN ('step_api_url', 'step_api_key')");
    $configs = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    $apiUrl = $configs['step_api_url'] ?? 'https://api.5k4.cn/api/zeep';
    $apiKey = $configs['step_api_key'] ?? '';
    
    if (empty($apiKey)) {
        echo "[错误] API密钥未配置\n";
        exit(1);
    }
    
    // 查询需要执行的任务
    // 条件：状态启用、执行时间匹配当前时间（精确到分钟）、今天未执行过
    if ($forceAll) {
        // 强制模式：执行所有启用的任务（今天未执行过的）
        $stmt = $db->prepare("
            SELECT t.*, u.is_vip, u.vip_expire_date, u.status as user_status
            FROM auto_tasks t
            JOIN users u ON t.user_id = u.id
            WHERE t.status = 1 
            AND (t.last_execute IS NULL OR DATE(t.last_execute) < ?)
        ");
        $stmt->execute([$currentDate]);
    } else {
        // 正常模式：只执行时间匹配的任务
        $stmt = $db->prepare("
            SELECT t.*, u.is_vip, u.vip_expire_date, u.status as user_status
            FROM auto_tasks t
            JOIN users u ON t.user_id = u.id
            WHERE t.status = 1 
            AND TIME_FORMAT(t.execute_time, '%H:%i') = ?
            AND (t.last_execute IS NULL OR DATE(t.last_execute) < ?)
        ");
        $stmt->execute([$currentTime, $currentDate]);
    }
    $tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "找到 " . count($tasks) . " 个待执行任务\n";
    
    foreach ($tasks as $task) {
        echo "\n处理任务 ID: {$task['id']}, 账号: {$task['account']}\n";
        
        // 检查用户状态
        if ($task['user_status'] != 1) {
            echo "  [跳过] 用户已被禁用\n";
            continue;
        }
        
        // 检查VIP状态
        if (!$task['is_vip'] || strtotime($task['vip_expire_date']) < time()) {
            echo "  [跳过] 用户VIP已过期\n";
            // 禁用该任务
            $db->prepare("UPDATE auto_tasks SET status = 0 WHERE id = ?")->execute([$task['id']]);
            continue;
        }
        
        // 解密密码
        $key = 'step_auto_task_key_2026';
        $password = openssl_decrypt(base64_decode($task['password']), 'AES-128-ECB', $key, OPENSSL_RAW_DATA);
        
        if (!$password) {
            echo "  [错误] 密码解密失败\n";
            continue;
        }
        
        // 调用步数修改API
        $fullUrl = $apiUrl . '?' . http_build_query([
            'key' => $apiKey,
            'account' => $task['account'],
            'password' => $password,
            'steps' => $task['steps']
        ]);
        
        echo "  调用API: " . preg_replace('/password=[^&]+/', 'password=***', $fullUrl) . "\n";
        
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $fullUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        $success = false;
        $resultMsg = '';
        
        if ($error) {
            $resultMsg = "请求失败: $error";
            echo "  [失败] $resultMsg\n";
        } else {
            $resultMsg = trim($response) ?: '未知响应';
            $result = json_decode($response, true);
            
            if ($result && is_array($result)) {
                // JSON格式响应
                if (isset($result['code']) && $result['code'] == 200) {
                    $success = true;
                }
                $resultMsg = $result['message'] ?? $result['msg'] ?? $response;
            }
            
            // 检查是否包含成功关键词
            if (strpos($resultMsg, '成功') !== false || strpos($resultMsg, 'success') !== false || strpos($resultMsg, '记录成功') !== false) {
                $success = true;
            }
            
            if ($success) {
                echo "  [成功] $resultMsg\n";
            } else {
                echo "  [失败] $resultMsg\n";
            }
        }
        
        // 更新任务执行状态
        $stmt = $db->prepare("
            UPDATE auto_tasks 
            SET last_execute = NOW(), last_result = ?
            WHERE id = ?
        ");
        $stmt->execute([$resultMsg, $task['id']]);
        
        // 记录执行日志
        $stmt = $db->prepare("
            INSERT INTO auto_task_log (task_id, user_id, account, steps, success, result)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $task['id'],
            $task['user_id'],
            $task['account'],
            $task['steps'],
            $success ? 1 : 0,
            $resultMsg
        ]);
        
        // 避免请求过快
        usleep(500000); // 0.5秒
    }
    
    $endTime = microtime(true);
    $duration = round($endTime - $startTime, 2);
    echo "\n[" . date('Y-m-d H:i:s') . "] 任务执行完成，耗时 {$duration} 秒\n";
    
} catch (Exception $e) {
    echo "[错误] " . $e->getMessage() . "\n";
    exit(1);
}
?>
