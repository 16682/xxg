<?php
/**
 * 每日签到接口
 */

require_once 'config.php';

$data = getPostData();
$user_id = $data['user_id'] ?? 0;

if (empty($user_id)) {
    apiResponse(400, '缺少必要参数');
}

try {
    $db = getDBConnection();
    
    // 获取用户信息并检查状态
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    checkUserStatus($user);
    
    // 检查今天是否已签到
    $today = date('Y-m-d');
    $stmt = $db->prepare("SELECT * FROM sign_log WHERE user_id = ? AND sign_date = ?");
    $stmt->execute([$user_id, $today]);
    
    if ($stmt->fetch()) {
        apiResponse(400, '今日已签到');
    }
    
    // 获取签到积分配置
    $stmt = $db->query("SELECT config_value FROM system_config WHERE config_key = 'sign_points'");
    $sign_points = (int)$stmt->fetch()['config_value'];
    
    // 计算连续签到天数
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    $stmt = $db->prepare("SELECT continuous_days FROM sign_log WHERE user_id = ? AND sign_date = ?");
    $stmt->execute([$user_id, $yesterday]);
    $yesterday_sign = $stmt->fetch();
    $continuous_days = $yesterday_sign ? $yesterday_sign['continuous_days'] + 1 : 1;
    
    // 记录签到
    $stmt = $db->prepare("INSERT INTO sign_log (user_id, sign_date, continuous_days, points) VALUES (?, ?, ?, ?)");
    $stmt->execute([$user_id, $today, $continuous_days, $sign_points]);
    
    // 更新用户积分
    $stmt = $db->prepare("UPDATE users SET points = points + ?, total_points = total_points + ? WHERE id = ?");
    $stmt->execute([$sign_points, $sign_points, $user_id]);
    
    // 获取更新后的积分
    $stmt = $db->prepare("SELECT points FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $new_points = $stmt->fetch()['points'];
    
    // 记录积分日志
    $stmt = $db->prepare("INSERT INTO points_log (user_id, type, points, balance, description) VALUES (?, 'sign', ?, ?, ?)");
    $stmt->execute([$user_id, $sign_points, $new_points, "每日签到，连续{$continuous_days}天"]);
    
    apiResponse(200, '签到成功', [
        'points_earned' => $sign_points,
        'sign_days' => $continuous_days,
        'new_balance' => (int)$new_points
    ]);
    
} catch (Exception $e) {
    apiResponse(500, '服务器错误: ' . $e->getMessage());
}
?>
