<?php
/**
 * 修改步数接口
 */

require_once 'config.php';

$data = getPostData();
$user_id = $data['user_id'] ?? 0;
$account = $data['account'] ?? '';
$password = $data['password'] ?? '';
$steps = $data['steps'] ?? 0;

if (empty($user_id) || empty($account) || empty($password) || empty($steps)) {
    apiResponse(400, '缺少必要参数');
}

try {
    $db = getDBConnection();
    
    // 获取用户信息
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    checkUserStatus($user);
    
    // 检查VIP状态
    $is_vip = $user['is_vip'] && strtotime($user['vip_expire_date']) > time();
    
    // VIP用户不消耗积分，普通用户消耗积分
    $cost_points = 0;
    if (!$is_vip) {
        $config_key = 'modify_cost_normal';
        $stmt = $db->prepare("SELECT config_value FROM system_config WHERE config_key = ?");
        $stmt->execute([$config_key]);
        $cost_points = (int)$stmt->fetch()['config_value'];
        
        // 检查积分是否足够
        if ($user['points'] < $cost_points) {
            apiResponse(400, '积分不足', ['need' => $cost_points, 'have' => (int)$user['points']]);
        }
    }
    
    // 获取API配置
    $stmt = $db->query("SELECT config_key, config_value FROM system_config WHERE config_key IN ('step_api_url', 'step_api_key')");
    $configs = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    $api_url = $configs['step_api_url'] ?? 'https://api.5k4.cn/api/zeep';
    $api_key = $configs['step_api_key'] ?? '';
    
    if (empty($api_key)) {
        apiResponse(500, 'API密钥未配置，请联系管理员');
    }
    
    // 调用步数修改API
    $request_url = $api_url . '?key=' . urlencode($api_key) . 
                   '&account=' . urlencode($account) . 
                   '&password=' . urlencode($password) . 
                   '&steps=' . $steps;
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $request_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($http_code !== 200 || !$response) {
        apiResponse(500, 'API调用失败，请稍后重试');
    }
    
    $result = json_decode($response, true);
    $success = $result['success'] ?? false;
    
    // 扣除积分（VIP用户不扣除）
    if ($cost_points > 0) {
        $stmt = $db->prepare("UPDATE users SET points = points - ? WHERE id = ?");
        $stmt->execute([$cost_points, $user_id]);
        
        // 获取新余额
        $stmt = $db->prepare("SELECT points FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $new_balance = $stmt->fetch()['points'];
        
        // 记录积分日志
        $stmt = $db->prepare("INSERT INTO points_log (user_id, type, points, balance, description) VALUES (?, 'modify', ?, ?, ?)");
        $stmt->execute([$user_id, -$cost_points, $new_balance, "修改步数：{$steps}步"]);
    } else {
        // VIP用户不扣除积分
        $new_balance = $user['points'];
    }
    
    // 记录修改日志
    $stmt = $db->prepare("INSERT INTO modify_log (user_id, account, steps, points_cost, success, response, ip) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$user_id, $account, $steps, $cost_points, $success ? 1 : 0, $response, $_SERVER['REMOTE_ADDR'] ?? '']);
    
    if ($success) {
        apiResponse(200, '修改成功', [
            'cost_points' => $cost_points,
            'new_balance' => (int)$new_balance,
            'result' => $result
        ]);
    } else {
        apiResponse(400, $result['message'] ?? '修改失败', [
            'cost_points' => $cost_points,
            'new_balance' => (int)$new_balance
        ]);
    }
    
} catch (Exception $e) {
    apiResponse(500, '服务器错误: ' . $e->getMessage());
}
?>
