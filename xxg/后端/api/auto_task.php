<?php
/**
 * VIP自动任务管理接口
 */

require_once 'config.php';

// 简单加密函数
function encryptPassword($password) {
    $key = 'step_auto_task_key_2026';
    return base64_encode(openssl_encrypt($password, 'AES-128-ECB', $key, OPENSSL_RAW_DATA));
}

function decryptPassword($encrypted) {
    $key = 'step_auto_task_key_2026';
    return openssl_decrypt(base64_decode($encrypted), 'AES-128-ECB', $key, OPENSSL_RAW_DATA);
}

try {
    $db = getDBConnection();
    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? $_POST['action'] ?? '';
    
    // 获取用户ID - 支持多种方式
    $userId = 0;
    if (isset($_POST['user_id']) && $_POST['user_id']) {
        $userId = intval($_POST['user_id']);
    } elseif (isset($_GET['user_id']) && $_GET['user_id']) {
        $userId = intval($_GET['user_id']);
    } else {
        // 尝试从 php://input 获取
        $input = file_get_contents('php://input');
        if ($input) {
            // 尝试解析为 JSON
            $jsonData = json_decode($input, true);
            if ($jsonData && isset($jsonData['user_id'])) {
                $userId = intval($jsonData['user_id']);
            } else {
                // 尝试解析为 URL 编码
                parse_str($input, $postData);
                if (isset($postData['user_id'])) {
                    $userId = intval($postData['user_id']);
                }
            }
        }
    }
    
    if (!$userId) {
        apiResponse(400, '缺少用户ID');
    }
    
    // 检查用户状态
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        apiResponse(404, '用户不存在');
    }
    
    checkUserStatus($user);
    
    // 检查是否是VIP用户
    $isVip = $user['is_vip'] && strtotime($user['vip_expire_date']) > time();
    
    if (!$isVip) {
        apiResponse(403, '此功能仅限VIP用户使用');
    }
    
    switch ($action) {
        case 'list':
            // 获取用户的自动任务列表
            $stmt = $db->prepare("
                SELECT id, account, steps, execute_time, status, last_execute, last_result, created_at
                FROM auto_tasks 
                WHERE user_id = ? 
                ORDER BY created_at DESC
            ");
            $stmt->execute([$userId]);
            $tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // 格式化数据
            foreach ($tasks as &$task) {
                $task['execute_time'] = substr($task['execute_time'], 0, 5); // HH:MM格式
                $task['status'] = (int)$task['status'];
                $task['steps'] = (int)$task['steps'];
            }
            
            apiResponse(200, '获取成功', $tasks);
            break;
            
        case 'add':
            // 添加自动任务
            // 获取POST数据 - 支持多种格式
            $postData = $_POST;
            if (empty($postData) || !isset($postData['account'])) {
                $input = file_get_contents('php://input');
                if ($input) {
                    $jsonData = json_decode($input, true);
                    if ($jsonData) {
                        $postData = $jsonData;
                    } else {
                        parse_str($input, $postData);
                    }
                }
            }
            
            $account = $postData['account'] ?? '';
            $password = $postData['password'] ?? '';
            $steps = intval($postData['steps'] ?? 10000);
            $executeTime = $postData['execute_time'] ?? '08:00';
            
            if (empty($account) || empty($password)) {
                apiResponse(400, '账号和密码不能为空');
            }
            
            if ($steps < 1000 || $steps > 100000) {
                apiResponse(400, '步数范围应在1000-100000之间');
            }
            
            // 验证时间格式
            if (!preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/', $executeTime)) {
                apiResponse(400, '时间格式不正确');
            }
            
            // 检查是否已存在相同账号
            $stmt = $db->prepare("SELECT id FROM auto_tasks WHERE user_id = ? AND account = ?");
            $stmt->execute([$userId, $account]);
            if ($stmt->fetch()) {
                apiResponse(400, '该账号已存在，请勿重复添加');
            }
            
            // 限制每个用户最多添加5个任务
            $stmt = $db->prepare("SELECT COUNT(*) FROM auto_tasks WHERE user_id = ?");
            $stmt->execute([$userId]);
            if ($stmt->fetchColumn() >= 5) {
                apiResponse(400, '最多只能添加5个自动任务');
            }
            
            // 加密密码
            $encryptedPassword = encryptPassword($password);
            
            // 插入任务
            $stmt = $db->prepare("
                INSERT INTO auto_tasks (user_id, account, password, steps, execute_time, status)
                VALUES (?, ?, ?, ?, ?, 1)
            ");
            $stmt->execute([$userId, $account, $encryptedPassword, $steps, $executeTime . ':00']);
            
            $taskId = $db->lastInsertId();
            
            apiResponse(200, '添加成功', [
                'task_id' => $taskId
            ]);
            break;
            
        case 'update':
            // 更新自动任务
            // 获取POST数据
            $postData = $_POST;
            if (empty($postData) || !isset($postData['task_id'])) {
                $input = file_get_contents('php://input');
                if ($input) {
                    $jsonData = json_decode($input, true);
                    if ($jsonData) {
                        $postData = $jsonData;
                    } else {
                        parse_str($input, $postData);
                    }
                }
            }
            
            $taskId = intval($postData['task_id'] ?? 0);
            $steps = intval($postData['steps'] ?? 10000);
            $executeTime = $postData['execute_time'] ?? '08:00';
            $status = intval($postData['status'] ?? 1);
            
            if (!$taskId) {
                apiResponse(400, '缺少任务ID');
            }
            
            // 验证任务属于该用户
            $stmt = $db->prepare("SELECT id FROM auto_tasks WHERE id = ? AND user_id = ?");
            $stmt->execute([$taskId, $userId]);
            if (!$stmt->fetch()) {
                apiResponse(404, '任务不存在');
            }
            
            if ($steps < 1000 || $steps > 100000) {
                apiResponse(400, '步数范围应在1000-100000之间');
            }
            
            // 验证时间格式
            if (!preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/', $executeTime)) {
                apiResponse(400, '时间格式不正确');
            }
            
            // 更新任务
            $sql = "UPDATE auto_tasks SET steps = ?, execute_time = ?, status = ? WHERE id = ? AND user_id = ?";
            $params = [$steps, $executeTime . ':00', $status, $taskId, $userId];
            
            // 如果提供了新密码，也更新密码
            if (!empty($postData['password'])) {
                $encryptedPassword = encryptPassword($postData['password']);
                $sql = "UPDATE auto_tasks SET steps = ?, execute_time = ?, status = ?, password = ? WHERE id = ? AND user_id = ?";
                $params = [$steps, $executeTime . ':00', $status, $encryptedPassword, $taskId, $userId];
            }
            
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            
            apiResponse(200, '更新成功');
            break;
            
        case 'delete':
            // 删除自动任务
            // 获取POST数据
            $postData = $_POST;
            if (empty($postData) || !isset($postData['task_id'])) {
                $input = file_get_contents('php://input');
                if ($input) {
                    $jsonData = json_decode($input, true);
                    if ($jsonData) {
                        $postData = $jsonData;
                    } else {
                        parse_str($input, $postData);
                    }
                }
            }
            
            $taskId = intval($postData['task_id'] ?? 0);
            
            if (!$taskId) {
                apiResponse(400, '缺少任务ID');
            }
            
            // 验证任务属于该用户
            $stmt = $db->prepare("SELECT id FROM auto_tasks WHERE id = ? AND user_id = ?");
            $stmt->execute([$taskId, $userId]);
            if (!$stmt->fetch()) {
                apiResponse(404, '任务不存在');
            }
            
            // 删除任务
            $stmt = $db->prepare("DELETE FROM auto_tasks WHERE id = ? AND user_id = ?");
            $stmt->execute([$taskId, $userId]);
            
            apiResponse(200, '删除成功');
            break;
            
        case 'logs':
            // 获取执行日志
            $taskId = intval($_GET['task_id'] ?? 0);
            $limit = intval($_GET['limit'] ?? 10);
            
            $sql = "SELECT * FROM auto_task_log WHERE user_id = ?";
            $params = [$userId];
            
            if ($taskId) {
                $sql .= " AND task_id = ?";
                $params[] = $taskId;
            }
            
            $sql .= " ORDER BY executed_at DESC LIMIT ?";
            $params[] = min($limit, 50);
            
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            apiResponse(200, '获取成功', $logs);
            break;
            
        default:
            apiResponse(400, '未知操作');
    }
    
} catch (Exception $e) {
    apiResponse(500, '服务器错误: ' . $e->getMessage());
}
?>
